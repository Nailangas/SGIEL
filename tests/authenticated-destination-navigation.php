<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/config/bootstrap.php';
$routes = require $root . '/config/routes.php';

$checks = 0;
function check(bool $cond, string $label): void
{
    global $checks;
    if (!$cond) {
        throw new RuntimeException("FAIL: $label");
    }
    $checks++;
    echo "PASS: $label\n";
}

define('BASE_PATH', '');

// 1. Pure validation tests
check(validateProtectedGetDestination('/asistencia', $routes) === '/asistencia', 'accepts /asistencia');
check(validateProtectedGetDestination('/asistencia?fecha=2026-12-09&turno=Ma%C3%B1ana', $routes) === '/asistencia?fecha=2026-12-09&turno=Ma%C3%B1ana', 'preserves query string on valid protected GET route');
check(validateProtectedGetDestination('/infantes/medica/12', $routes) === '/infantes/medica/12', 'accepts dynamic medical route');
check(validateProtectedGetDestination('/infantes/legajo?id=5', $routes) === '/infantes/legajo?id=5', 'accepts /infantes/legajo?id=5');
check(validateProtectedGetDestination('/', $routes) === '/', 'accepts root protected route');

check(validateProtectedGetDestination('//evil.example/asistencia', $routes) === null, 'rejects protocol-relative //');
check(validateProtectedGetDestination('https://evil.example/asistencia', $routes) === null, 'rejects absolute URL');
check(validateProtectedGetDestination('/\\evil.example', $routes) === null, 'rejects backslash');
check(validateProtectedGetDestination("/asistencia\r\nX-Test: 1", $routes) === null, 'rejects CR/LF injection');
check(validateProtectedGetDestination('/../asistencia', $routes) === null, 'rejects dot-segment traversal');
check(validateProtectedGetDestination('/login', $routes) === null, 'rejects public /login route');
check(validateProtectedGetDestination('/fichaje', $routes) === null, 'rejects public /fichaje route');
check(validateProtectedGetDestination('/asistencia/guardar', $routes) === null, 'rejects POST-only route');
check(validateProtectedGetDestination('/cambiar-contrasena', $routes) === null, 'rejects /cambiar-contrasena');
check(validateProtectedGetDestination('/ruta-inexistente', $routes) === null, 'rejects unknown route');
check(validateProtectedGetDestination('/asistencia#frag', $routes) === null, 'rejects fragment');
check(validateProtectedGetDestination('', $routes) === null, 'rejects empty string');

// 2. End-to-end HTTP login + deep link + authorization preservation
$tmp = sys_get_temp_dir() . '/sgiel-deeplink-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
$server = null;

register_shutdown_function(static function () use (&$server, $tmp): void {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if (is_dir($tmp)) {
        foreach (scandir($tmp) ?: [] as $f) {
            if ($f !== '.' && $f !== '..') {
                @unlink("$tmp/$f");
            }
        }
        @rmdir($tmp);
    }
});

$db = new PDO("sqlite:$tmp/test.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('
    CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
    CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, username TEXT, password_hash TEXT, activo INTEGER DEFAULT 1, debe_cambiar_password INTEGER DEFAULT 0);
    CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP);
');
$hash = password_hash('SecretPass123!', PASSWORD_BCRYPT);
$stmt = $db->prepare('INSERT INTO rol VALUES (1, "SuperAdmin"), (2, "Personal Pedagogico")');
$stmt->execute();
$ins = $db->prepare('INSERT INTO usuario VALUES (?, ?, ?, ?, 1, ?)');
$ins->execute([1, 1, 'directora', $hash, 0]);
$ins->execute([2, 2, 'auxiliar', $hash, 0]);
$ins->execute([3, 2, 'auxiliar_force', $hash, 1]);
$db = null;

$routerCode = <<<'PHP'
<?php
declare(strict_types=1);
define('BASE_PATH', '');
$root = getenv('SGIEL_ROOT');
require_once $root . '/config/bootstrap.php';
require_once $root . '/models/Usuario.php';
require_once $root . '/models/LogAuditoria.php';
require_once $root . '/middleware/AuthMiddleware.php';
require_once $root . '/controllers/AuthController.php';

$routes = require $root . '/config/routes.php';
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
session_name('SGIELSESSID');
session_start();

$db = new PDO('sqlite:' . getenv('SGIEL_SQLITE'), null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$users = new Usuario($db);
$auth = new AuthController($users, new LogAuditoria($db));
$mw = new AuthMiddleware($users);

[$action, $roles] = $routes[$path][$method];
if ($action === 'loginForm') {
    $rawNext = $_GET['next'] ?? $_SESSION['auth_intended_destination'] ?? '';
    $next = is_string($rawNext) ? (validateProtectedGetDestination($rawNext, $routes) ?? '') : '';
    renderView('auth/login', ['error' => '', 'next' => $next]);
    exit;
}
if ($action === 'login') {
    $auth->login();
    exit;
}
if ($roles && !isset($_SESSION['user_id'])) {
    $intended = ($method === 'GET') ? validateProtectedGetDestination((string)($_SERVER['REQUEST_URI'] ?? ''), $routes) : null;
    if ($intended !== null) {
        $_SESSION['auth_intended_destination'] = $intended;
        redirectTo('/login?next=' . rawurlencode($intended));
    }
    redirectTo('/login');
}
$user = $roles ? $mw->requireUser($roles, in_array($action, ['changePassword', 'changePasswordSave', 'logout'], true)) : null;
if ($action === 'changePassword' || $action === 'changePasswordSave') {
    $auth->changePassword($user, $method === 'POST');
    exit;
}
if ($action === 'logout') {
    $auth->logout($user);
    exit;
}
echo 'OK:' . $path . ':' . ($user['username'] ?? 'anon') . ':' . ($_SERVER['QUERY_STRING'] ?? '');
PHP;
file_put_contents("$tmp/router.php", $routerCode);

$port = 60300 + random_int(1, 900);
putenv('SGIEL_ROOT=' . $root);
putenv('SGIEL_SQLITE=' . "$tmp/test.sqlite");
$cmd = [PHP_BINARY, '-S', "127.0.0.1:$port", "$tmp/router.php"];
$server = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
$ready = false;
for ($i = 0; $i < 30; $i++) {
    $sock = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
    if ($sock !== false) {
        fclose($sock);
        $ready = true;
        break;
    }
    usleep(100000);
}
if (!$ready) {
    throw new RuntimeException("Test server failed to start on 127.0.0.1:$port");
}

$cookies = [];
$http = static function (string $method, string $path, ?array $post = null) use ($port, &$cookies): array {
    $ch = curl_init("http://127.0.0.1:$port$path");
    $headers = [];
    if ($cookies) {
        $headers[] = 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($cookies), $cookies));
    }
    $respHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_HEADERFUNCTION => static function ($c, string $line) use (&$respHeaders): int {
            $t = trim($line);
            if ($t !== '') {
                $respHeaders[] = $t;
            }
            return strlen($line);
        },
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post ?? []));
    }
    $body = curl_exec($ch);
    if ($body === false) {
        throw new RuntimeException('HTTP failed: ' . curl_error($ch));
    }
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $location = '';
    foreach ($respHeaders as $h) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) {
            if ($m[2] === '' || $m[2] === 'deleted') {
                unset($cookies[$m[1]]);
            } else {
                $cookies[$m[1]] = $m[2];
            }
        } elseif (preg_match('/^Location:\s*(.+)$/i', $h, $m)) {
            $location = trim($m[1]);
        }
    }
    return [$status, $location, $body];
};

// Case A: Guest hits protected GET route -> redirected to /login?next=... -> login -> redirected back to exact route
[$st, $loc] = $http('GET', '/asistencia?fecha=2026-12-09&turno=Manana');
check($st === 303 && $loc === '/login?next=%2Fasistencia%3Ffecha%3D2026-12-09%26turno%3DManana', 'guest redirected to login with validated next');

[$st, , $html] = $http('GET', $loc);
check($st === 200 && str_contains($html, 'name="next" value="/asistencia?fecha=2026-12-09&amp;turno=Manana"'), 'login form embeds escaped next hidden input');
preg_match('/name="csrf"\s+value="([a-f0-9]+)"/', $html, $cm);
$csrf = $cm[1] ?? '';

// Wrong password preserves next
[$st, , $badHtml] = $http('POST', '/login', ['csrf' => $csrf, 'username' => 'auxiliar', 'password' => 'WrongPass!', 'next' => '/asistencia?fecha=2026-12-09&turno=Manana']);
check($st === 422 && str_contains($badHtml, 'name="next" value="/asistencia?fecha=2026-12-09&amp;turno=Manana"'), 'failed login preserves next hidden input');

// Valid login redirects to intended destination
[$st, $loc] = $http('POST', '/login', ['csrf' => $csrf, 'username' => 'auxiliar', 'password' => 'SecretPass123!', 'next' => '/asistencia?fecha=2026-12-09&turno=Manana']);
check($st === 303 && $loc === '/asistencia?fecha=2026-12-09&turno=Manana', 'successful login redirects to intended destination');

[$st, , $destBody] = $http('GET', $loc);
check($st === 200 && $destBody === 'OK:/asistencia:auxiliar:fecha=2026-12-09&turno=Manana', 'destination loads with authenticated user and query string');

// Case B: Deep link does NOT grant permission (auxiliar accessing SuperAdmin-only /salas -> 403)
$cookies = [];
[$st, $loc] = $http('GET', '/salas');
check($st === 303 && $loc === '/login?next=%2Fsalas', 'guest hitting /salas redirected to login');
[, , $html] = $http('GET', $loc);
preg_match('/name="csrf"\s+value="([a-f0-9]+)"/', $html, $cm);
[$st, $loc] = $http('POST', '/login', ['csrf' => $cm[1], 'username' => 'auxiliar', 'password' => 'SecretPass123!', 'next' => '/salas']);
check($st === 303 && $loc === '/salas', 'login redirects to /salas');
[$st] = $http('GET', '/salas');
check($st === 403, 'AuthMiddleware still enforces 403 when user lacks role for deep-linked route');

// Case C: Tampered external next falls back to /
$cookies = [];
[, , $html] = $http('GET', '/login?next=https://evil.example/phish');
check(!str_contains($html, 'evil.example'), 'external next stripped from login form');
preg_match('/name="csrf"\s+value="([a-f0-9]+)"/', $html, $cm);
[$st, $loc] = $http('POST', '/login', ['csrf' => $cm[1], 'username' => 'directora', 'password' => 'SecretPass123!', 'next' => 'https://evil.example/phish']);
check($st === 303 && $loc === '/', 'tampered external next falls back to /');

// Case D: Forced password change preserves intended destination
$cookies = [];
[$st, $loc] = $http('GET', '/asistencia');
[, , $html] = $http('GET', $loc);
preg_match('/name="csrf"\s+value="([a-f0-9]+)"/', $html, $cm);
[$st, $loc] = $http('POST', '/login', ['csrf' => $cm[1], 'username' => 'auxiliar_force', 'password' => 'SecretPass123!', 'next' => '/asistencia']);
check($st === 303 && $loc === '/cambiar-contrasena', 'forced password change intercepts before destination');
[, , $cpHtml] = $http('GET', '/cambiar-contrasena');
preg_match('/name="csrf"\s+value="([a-f0-9]+)"/', $cpHtml, $cm2);
[$st, $loc] = $http('POST', '/cambiar-contrasena', ['csrf' => $cm2[1] ?? '', 'actual' => 'SecretPass123!', 'nueva' => 'NewSecretPass456!', 'confirmar' => 'NewSecretPass456!']);
check($st === 303 && $loc === '/asistencia', 'after password change redirects to preserved destination');

echo "ALL $checks CHECKS PASSED\n";
