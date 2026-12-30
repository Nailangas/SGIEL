<?php
declare(strict_types=1);

// Static routing contract only; this does not exercise HTTP bootstrap.
$routes = require dirname(__DIR__) . '/config/routes.php';
$expected = [
    'payment_records' => 'GET',
    'payment_register' => 'POST',
    'payment_cancel' => 'POST',
];
$failures = [];
foreach ($expected as $action => $method) {
    $matches = [];
    foreach ($routes as $path => $methods) {
        foreach ($methods as $verb => $route) {
            if (($route[0] ?? null) === $action) $matches[] = [$path, $verb, $route[1] ?? null];
        }
    }
    if (count($matches) !== 1 || $matches[0][1] !== $method || $matches[0][2] !== ['SuperAdmin']) {
        $failures[] = "$action must have exactly one $method route restricted to SuperAdmin";
    }
}
$paths = ['/liquidacion/pagos' => ['GET' => 'payment_records'], '/liquidacion/pagos/registrar' => ['POST' => 'payment_register'], '/liquidacion/pagos/anular' => ['POST' => 'payment_cancel']];
foreach ($paths as $path => $methods) foreach ($methods as $method => $action) {
    if (($routes[$path][$method] ?? null) !== [$action, ['SuperAdmin']] || count($routes[$path] ?? []) !== 1) $failures[] = "incorrect path or method for $action";
}
$index = file_get_contents(dirname(__DIR__) . '/index.php');
if (!str_contains($index, 'LiquidationPaymentController')) $failures[] = 'front controller must dispatch LiquidationPaymentController';
// Isolated SQLite and source-slice fixture: no front-controller bootstrap or HTTP server.
require dirname(__DIR__) . '/models/Usuario.php';
require dirname(__DIR__) . '/models/DirectorPolicy.php';
require dirname(__DIR__) . '/middleware/RolePreview.php';
require dirname(__DIR__) . '/controllers/LiquidationPaymentController.php';
define('BASE_PATH', '/sgiel&x');
function currentUser(): ?array { return $GLOBALS['fixture_user']; }
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'valid'; }
function csrfToken(): string { return 'valid'; }
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function format_date_ar(string $value): string { return $value; }
function format_datetime_ar(string $value): string { return $value; }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, password_hash TEXT); CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER); CREATE TABLE log_auditoria (id INTEGER PRIMARY KEY AUTOINCREMENT, accion TEXT); CREATE TABLE liquidation_payment (id INTEGER PRIMARY KEY AUTOINCREMENT); INSERT INTO rol VALUES (1,'Directora'),(2,'SuperAdmin'); INSERT INTO usuario VALUES (1,1,'hash'),(2,2,'hash'); INSERT INTO personal_voluntario VALUES (1,2,'Directora',1); INSERT INTO log_auditoria (accion) VALUES ('before'); INSERT INTO liquidation_payment DEFAULT VALUES");
$users = new Usuario($db);
$directora = $users->byId(1); $admin = $users->byId(2);
$_SESSION = ['user_id' => 2, 'role_preview' => ['id' => 2, 'binding' => hash('sha256', 'hash')]];
$previewUser = (new RolePreview(new DirectorPolicy($db)))->effectiveUser($admin);
if (($directora['role'] ?? null) !== 'SuperAdmin' || ($directora['nombre_rol'] ?? null) !== 'Directora' || ($admin['nombre_rol'] ?? null) !== 'SuperAdmin' || ($previewUser['role'] ?? null) !== 'Personal Pedagogico') $failures[] = 'actual Usuario mapping or RolePreview effective role';
$snapshot = static function () use ($db): array { $all = []; foreach (['rol','usuario','personal_voluntario','log_auditoria','liquidation_payment','sqlite_sequence'] as $table) $all[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); return $all; };
foreach (['anonymous' => null, 'directora' => $directora, 'preview' => $previewUser, 'missing' => ['id_usuario'=>2,'role'=>'SuperAdmin'], 'admin' => $admin] as $label => $candidate) {
    foreach (['view' => 'GET', 'register' => 'POST', 'cancel' => 'POST'] as $action => $method) {
        $GLOBALS['fixture_user'] = $candidate; $_SESSION = $candidate === null ? [] : ['user_id' => (int)$candidate['id_usuario']];
        $_SERVER['REQUEST_METHOD'] = $method; $_POST = ['csrf'=>'valid', 'role'=>'SuperAdmin']; $_GET = ['id'=>'1'];
        $calls = 0; $before = $snapshot(); http_response_code(200); ob_start();
        (new LiquidationPaymentController(static function () use ($db, &$calls): PDO { $calls++; return $db; }))->$action();
        $body = ob_get_clean(); $allowed = in_array($label, ['admin', 'directora'], true);
        if (http_response_code() !== ($allowed ? 503 : 403) || $body !== ($allowed ? 'Esquema de pagos no disponible.' : 'Acceso denegado.') || $calls !== ($allowed ? 1 : 0) || $snapshot() !== $before) $failures[] = "actual user $label $action guard or state";
    }
}
// Method and CSRF denials also leave every fixture table and counter untouched before PDO.
foreach (['view' => 'GET', 'register' => 'POST', 'cancel' => 'POST'] as $action => $method) {
    foreach (['method', ...($method === 'POST' ? ['csrf'] : [])] as $kind) {
        $GLOBALS['fixture_user'] = $admin; $_SESSION = ['user_id'=>2];
        $_SERVER['REQUEST_METHOD'] = $kind === 'method' ? ($method === 'GET' ? 'POST' : 'GET') : $method;
        $_POST = ['csrf'=>'invalid', 'role'=>'SuperAdmin']; $calls = 0; $before = $snapshot(); http_response_code(200); ob_start();
        (new LiquidationPaymentController(static function () use ($db, &$calls): PDO { $calls++; return $db; }))->$action();
        $body = ob_get_clean();
        if (http_response_code() !== ($kind === 'method' ? 405 : 403) || $body !== ($kind === 'method' ? 'Método no permitido.' : 'Solicitud inválida.') || $calls !== 0 || $snapshot() !== $before) $failures[] = "$kind $action guard or state";
    }
}
// Exercise real HTTP requests over php -S against routes.php and LiquidationPaymentController (no eval).
$httpDir = sys_get_temp_dir() . '/sgiel-pay-http-' . bin2hex(random_bytes(6));
mkdir($httpDir, 0700, true);
$httpDbPath = $httpDir . '/http.sqlite';
$httpDb = new PDO('sqlite:' . $httpDbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$httpDb->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, password_hash TEXT); CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER); CREATE TABLE log_auditoria (id INTEGER PRIMARY KEY AUTOINCREMENT, accion TEXT); CREATE TABLE liquidation_payment (id INTEGER PRIMARY KEY AUTOINCREMENT); INSERT INTO rol VALUES (1,'Directora'),(2,'SuperAdmin'); INSERT INTO usuario VALUES (1,1,'hash'),(2,2,'hash'); INSERT INTO personal_voluntario VALUES (1,2,'Directora',1); INSERT INTO log_auditoria (accion) VALUES ('before'); INSERT INTO liquidation_payment DEFAULT VALUES");
$httpSnapshot = static function () use ($httpDb): array { $all = []; foreach (['rol','usuario','personal_voluntario','log_auditoria','liquidation_payment','sqlite_sequence'] as $t) $all[$t] = $httpDb->query('SELECT * FROM ' . $t . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); return $all; };
$httpBefore = $httpSnapshot();
$routerPath = $httpDir . '/router.php';
$rootDir = dirname(__DIR__);
file_put_contents($routerPath, "<?php\n"
    . "require_once " . var_export($rootDir . '/models/Usuario.php', true) . ";\n"
    . "require_once " . var_export($rootDir . '/models/DirectorPolicy.php', true) . ";\n"
    . "require_once " . var_export($rootDir . '/middleware/RolePreview.php', true) . ";\n"
    . "require_once " . var_export($rootDir . '/controllers/LiquidationPaymentController.php', true) . ";\n"
    . "\$routes = require " . var_export($rootDir . '/config/routes.php', true) . ";\n"
    . "\$db = new PDO('sqlite:' . " . var_export($httpDbPath, true) . ", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);\n"
    . "\$actor = \$_SERVER['HTTP_X_ACTOR'] ?? 'anon';\n"
    . "\$_SESSION = [];\n"
    . "\$GLOBALS['fixture_user'] = null;\n"
    . "if (\$actor === 'admin' || \$actor === 'preview') { \$_SESSION = ['user_id' => 2]; \$GLOBALS['fixture_user'] = (new Usuario(\$db))->byId(2); }\n"
    . "elseif (\$actor === 'directora') { \$_SESSION = ['user_id' => 1]; \$GLOBALS['fixture_user'] = (new Usuario(\$db))->byId(1); }\n"
    . "if (\$actor === 'preview') { \$_SESSION['role_preview'] = ['id' => 2, 'binding' => hash('sha256', 'hash')]; \$GLOBALS['fixture_user'] = (new RolePreview(new DirectorPolicy(\$db)))->effectiveUser(\$GLOBALS['fixture_user']); }\n"
    . "function currentUser(): ?array { return \$GLOBALS['fixture_user']; }\n"
    . "function validCsrf(): bool { return (\$_POST['csrf'] ?? '') === 'valid'; }\n"
    . "\$path = parse_url(\$_SERVER['REQUEST_URI'], PHP_URL_PATH);\n"
    . "\$method = \$_SERVER['REQUEST_METHOD'];\n"
    . "\$route = \$routes[\$path][\$method] ?? null;\n"
    . "if (!\$route) { http_response_code(404); exit; }\n"
    . "\$ctrl = new LiquidationPaymentController(static fn(): PDO => \$db);\n"
    . "match (\$route[0]) { 'payment_records' => \$ctrl->view(), 'payment_register' => \$ctrl->register(), 'payment_cancel' => \$ctrl->cancel(), default => http_response_code(404) };\n");
$sock = stream_socket_server('tcp://127.0.0.1:0'); $addr = stream_socket_get_name($sock, false); fclose($sock);
$port = (int)substr(strrchr($addr, ':'), 1);
$proc = proc_open([PHP_BINARY, '-d', 'xdebug.mode=off', '-S', "127.0.0.1:$port", $routerPath], [0=>['pipe','r'],1=>['file',"$httpDir/out",'w'],2=>['file',"$httpDir/err",'w']], $pipes, $rootDir);
try {
    $ready = false; for ($i=0; $i<40; $i++) { if ($s = @fsockopen('127.0.0.1', $port, $e, $m, 0.1)) { fclose($s); $ready = true; break; } usleep(50000); }
    if (!$ready) { $failures[] = 'HTTP router server did not start'; }
    else {
        $httpReq = static function (string $method, string $uri, string $actor) use ($port): array {
            $body = $method === 'POST' ? http_build_query(['csrf' => 'valid']) : '';
            $ctx = stream_context_create(['http' => ['method' => $method, 'ignore_errors' => true, 'timeout' => 3,
                'header' => "X-Actor: $actor\r\n" . ($method === 'POST' ? "Content-Type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($body) . "\r\n" : ''),
                'content' => $body]]);
            $res = @file_get_contents("http://127.0.0.1:$port$uri", false, $ctx);
            $hdrs = $http_response_header ?? [];
            preg_match('~HTTP/\S+ (\d+)~', $hdrs[0] ?? '', $m);
            return [(int)($m[1] ?? 0), (string)$res];
        };
        foreach ([
            ['GET', '/liquidacion/pagos?id=1', 'admin', 503, 'Esquema de pagos no disponible.'],
            ['GET', '/liquidacion/pagos?id=1', 'directora', 503, 'Esquema de pagos no disponible.'],
            ['POST', '/liquidacion/pagos/registrar', 'admin', 503, 'Esquema de pagos no disponible.'],
            ['POST', '/liquidacion/pagos/anular', 'admin', 503, 'Esquema de pagos no disponible.'],
            ['POST', '/liquidacion/pagos/registrar', 'preview', 403, 'Acceso denegado.'],
        ] as [$m, $u, $a, $expCode, $expBody]) {
            [$code, $resp] = $httpReq($m, $u, $a);
            if ($code !== $expCode || $resp !== $expBody || $httpSnapshot() !== $httpBefore) {
                $failures[] = "HTTP $m $u as $a expected $expCode got $code ($resp)";
            }
        }
    }
} finally {
    foreach ($pipes as $p) if (is_resource($p)) fclose($p);
    if (is_resource($proc)) { proc_terminate($proc); proc_close($proc); }
    $httpDb = null;
    usleep(100000);
    foreach (['router.php', 'http.sqlite', 'out', 'err'] as $f) if (is_file("$httpDir/$f")) @unlink("$httpDir/$f");
    if (is_dir($httpDir)) @rmdir($httpDir);
}
// Render actual history view with synthetic inputs; BASE_PATH mirrors index.php's prefix.
$volunteers = []; $selectedId = null; $dateFrom = '2030-01-01'; $dateTo = '2030-01-07'; $preview = null; $error = ''; $success = '';
$recentLiquidations = [['id_liquidacion'=>'42', 'apellido'=>'A', 'nombre'=>'B', 'dni'=>'1', 'fecha_desde'=>$dateFrom, 'fecha_hasta'=>$dateTo, 'total_horas_liquidadas'=>1, 'monto_total'=>5, 'fecha_emision'=>'2030-01-01']];
foreach (['admin'=>$admin, 'directora'=>$directora, 'preview'=>$previewUser] as $label => $candidate) {
    $GLOBALS['fixture_user'] = $candidate; ob_start(); require dirname(__DIR__) . '/views/liquidation/index.php'; $html = ob_get_clean();
    $has = str_contains($html, 'href="/sgiel&amp;x/liquidacion/pagos?id=42"');
    if ($has !== in_array($label, ['admin', 'directora'], true)) $failures[] = "history link visibility or prefixed URL $label";
}
if ($failures) {
    foreach ($failures as $failure) fwrite(STDERR, "FAIL: $failure\n");
    exit(1);
}
echo "PASS static routes, extracted dispatch arms, actual Usuario/RolePreview SQLite guard and rendered history link; no HTTP bootstrap.\n";
