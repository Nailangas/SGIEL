<?php
declare(strict_types=1);

// CLI-only, disposable Apache subdirectory test; never connects to live MySQL.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$slug = 'sgiel-e2e-' . bin2hex(random_bytes(8));
$webRoot = realpath(getenv('SGIEL_TEST_WEB_ROOT') ?: dirname($root));
if ($webRoot === false || !is_writable($webRoot)) {
    fwrite(STDERR, "Setup: SGIEL_TEST_WEB_ROOT must be the writable Apache document root; zero tests run.\n");
    exit(1);
}
$fixturePath = $webRoot . '/' . $slug;
$baseUrl = 'http://127.0.0.1/' . $slug;
$pdo = null;
$checks = 0;
$cookies = [];
$failed = false;

function apacheCheck(bool $condition, string $message): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $message);
    $checks++;
    echo 'PASS: ' . $message . PHP_EOL;
}
function apacheRequest(string $method, string $path, array $data = []): array {
    global $baseUrl, $cookies;
    $curl = curl_init($baseUrl . $path);
    $headers = [];
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5,
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROXY => '',
        CURLOPT_COOKIE => http_build_query($cookies, '', '; '),
        CURLOPT_HEADERFUNCTION => function ($handle, string $line) use (&$headers): int {
            global $cookies;
            $headers[] = trim($line);
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $line, $match)) {
                $cookies[$match[1]] = $match[2];
            }
            return strlen($line);
        },
    ]);
    if ($method === 'POST') curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
    $body = curl_exec($curl);
    if ($body === false) throw new RuntimeException('Apache HTTP request failed: ' . curl_error($curl));
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $body, implode("\n", $headers)];
}
function apacheToken(string $body): string {
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $body, $match)) {
        throw new RuntimeException('CSRF token missing');
    }
    return $match[1];
}
function apacheCopy(string $source, string $target): void {
    if (is_dir($source)) {
        mkdir($target, 0700);
        foreach (scandir($source) as $name) {
            if (in_array($name, ['.', '..', 'local.php', '.env'], true)) continue;
            apacheCopy($source . '/' . $name, $target . '/' . $name);
        }
    } elseif (!copy($source, $target)) {
        throw new RuntimeException('Fixture copy failed');
    }
}
try {
    foreach (['curl', 'pdo_sqlite'] as $extension) {
        if (!extension_loaded($extension)) throw new RuntimeException('Setup: missing ' . $extension . '; zero tests run.');
    }
    if (!mkdir($fixturePath, 0700)) throw new RuntimeException('Setup: fixture directory unavailable; zero tests run.');
    // Restrict the copy before placing any executable application or database in it.
    if (file_put_contents($fixturePath . '/.htaccess', "Require local\n" . file_get_contents($root . '/.htaccess')) === false) {
        throw new RuntimeException('Setup: fixture access restriction failed; zero tests run.');
    }
    foreach (['index.php', 'config', 'controllers', 'models', 'middleware', 'views', 'public', 'services'] as $name) {
        apacheCopy($root . '/' . $name, $fixturePath . '/' . $name);
    }
    mkdir($fixturePath . '/vendor', 0700);
    file_put_contents($fixturePath . '/vendor/autoload.php', '<?php require ' . var_export($root . '/vendor/autoload.php', true) . ';');
    file_put_contents($fixturePath . '/config/Database.php', '<?php class Database { public static function getConexion(): PDO { static $pdo; return $pdo ??= new PDO("sqlite:" . dirname(__DIR__) . "/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }}');
    $pdo = new PDO('sqlite:' . $fixturePath . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE TABLE rol(id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, username TEXT, password_hash TEXT, activo INTEGER); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP)');
    $pdo->exec(file_get_contents($root . '/database/migrations/001_system_settings.sql'));
    $personnelSql = file_get_contents(__DIR__ . '/personnel-fixture.sql');
    $personnelSql = str_replace(
        'CREATE TABLE alergia_infante(id_alergia INTEGER PRIMARY KEY,id_ficha INTEGER,alergeno_prohibido TEXT,dieta_sustituta TEXT,nivel_gravedad TEXT,activa INTEGER DEFAULT 1);',
        file_get_contents(__DIR__ . '/fixtures/medical-schema.sql'),
        $personnelSql
    );
    $personnelSql = str_replace(
        'CREATE TABLE vacuna_infante(id_vacuna INTEGER PRIMARY KEY,id_ficha INTEGER,nombre_vacuna TEXT,dosis TEXT,estado_vacunacion TEXT,fecha_aplicacion TEXT);',
        file_get_contents(__DIR__ . '/fixtures/vaccine-schema.sql'),
        $personnelSql
    );
    $pdo->exec($personnelSql);
    $pdo->exec("ALTER TABLE espacio_formativo ADD COLUMN turno TEXT NOT NULL DEFAULT 'Manana'");
    $pdo->exec("ALTER TABLE espacio_formativo ADD COLUMN activo INTEGER NOT NULL DEFAULT 1");
    $pdo->exec("UPDATE personal_voluntario SET id_usuario=1,funcion_operativa='Directora',activo=1 WHERE id_voluntario=2");
    $pdo->exec("INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala')");
    $password = bin2hex(random_bytes(20));
    $insert = $pdo->prepare('INSERT INTO usuario VALUES(?,?,?,?,1)');
    $insert->execute([1, 1, 'director', password_hash($password, PASSWORD_DEFAULT)]);
    $insert->execute([2, 2, 'auxiliar', password_hash($password, PASSWORD_DEFAULT)]);
    $insert = null;
    [$status, $body, $headers] = apacheRequest('GET', '/login');
    if ($status !== 200) throw new RuntimeException('Setup: Apache fixture login HTTP ' . $status . '; check SGIEL_TEST_WEB_ROOT matches the served document root; zero tests run.');
    apacheCheck(str_contains(strtolower($headers), 'path=/' . $slug . '/') && str_contains(strtolower($headers), 'httponly'), 'Apache subdirectory login and scoped HttpOnly cookie');
    apacheCheck(apacheRequest('GET', '/fixture.sqlite')[0] === 404 && apacheRequest('GET', '/config/Database.php')[0] === 403, 'fixture database and configuration are not downloadable');
    apacheCheck(apacheRequest('GET', '/vendor/autoload.php')[0] === 403 && apacheRequest('GET', '/composer.json')[0] === 403 && apacheRequest('GET', '/composer.lock')[0] === 403 && apacheRequest('GET', '/phpstan.neon')[0] === 403, 'dependency files are HTTP blocked');
    apacheCheck(apacheRequest('GET', '/')[0] === 303, 'guest dashboard redirects');
    $sessionBefore = $cookies['SGIELSESSID'] ?? '';
    [$status, , $headers] = apacheRequest('POST', '/login', ['username' => 'director', 'password' => $password, 'csrf' => apacheToken($body)]);
    apacheCheck($status === 303 && str_contains($headers, 'Location: /' . $slug . '/') && ($cookies['SGIELSESSID'] ?? '') !== $sessionBefore, 'director login rotates session and redirects within mount');
    [$status, $body] = apacheRequest('GET', '/');
    apacheCheck($status === 200 && str_contains($body, 'director'), 'authenticated dashboard renders');
    apacheCheck(apacheRequest('GET', '/admin')[0] === 200, 'director reaches admin');
    [$auditStatus, $auditBody] = apacheRequest('GET', '/auditoria');
    apacheCheck($auditStatus === 200 && str_contains($auditBody, 'Total: 1') && str_contains($auditBody, '/' . $slug . '/auditoria'), 'director views mounted read-only audit history');
    [$settingsStatus, $settingsBody] = apacheRequest('GET', '/configuracion');
    apacheCheck($settingsStatus === 200 && str_contains($settingsBody, 'value="72"') && str_contains($settingsBody, '/' . $slug . '/configuracion'), 'director reads mounted system settings');
    [$personnelStatus, $personnelBody] = apacheRequest('GET', '/personal');
    apacheCheck($personnelStatus === 200 && str_contains($personnelBody, 'Ana') && !str_contains($personnelBody, '9876'), 'director reads personnel without PIN');
    [$csvStatus,$csvBody,$csvHeaders] = apacheRequest('GET', '/personal/exportar');
    apacheCheck($csvStatus === 200 && str_contains($csvHeaders,'text/csv') && str_contains($csvBody,'Ana') && !str_contains($csvBody,'9876'), 'director downloads mounted CSV without PIN');
    apacheCheck(apacheRequest('GET', '/personal/alta')[0] === 200 && apacheRequest('POST', '/personal/alta', ['csrf'=>'bad'])[0] === 403, 'mounted registration form and CSRF guard');
    apacheCheck(apacheRequest('GET', '/logout')[0] === 405, 'GET cannot log out');
    $activeCookies = $cookies;
    [$status, , $headers] = apacheRequest('POST', '/logout', ['csrf' => apacheToken($body)]);
    apacheCheck($status === 303 && str_contains($headers, 'Location: /' . $slug . '/login') && apacheRequest('GET', '/')[0] === 303, 'POST logout revokes session and redirects within mount');
    $cookies = $activeCookies;
    apacheCheck(apacheRequest('GET', '/')[0] === 303, 'logged-out session cannot be replayed');
    [$status, $body] = apacheRequest('GET', '/login');
    apacheCheck(apacheRequest('POST', '/login', ['username' => 'auxiliar', 'password' => $password, 'csrf' => apacheToken($body)])[0] === 303, 'pedagogical user logs in');
    apacheCheck(apacheRequest('GET', '/')[0] === 200 && apacheRequest('GET', '/admin')[0] === 403 && apacheRequest('GET', '/auditoria')[0] === 403 && apacheRequest('GET', '/configuracion')[0] === 403 && apacheRequest('GET', '/personal')[0] === 403 && apacheRequest('GET', '/personal/exportar')[0] === 403 && apacheRequest('GET', '/personal/alta')[0] === 403 && apacheRequest('POST', '/personal/alta')[0] === 403, 'pedagogical user denied admin audit settings and personnel');
    [$status, $body] = apacheRequest('GET', '/');
    apacheCheck(apacheRequest('POST', '/logout', ['csrf' => apacheToken($body)])[0] === 303 && apacheRequest('GET', '/')[0] === 303, 'pedagogical logout revokes session');
    apacheCheck((int) $pdo->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() === 4, 'two logins and two logouts produce exactly four audit records');
    echo "OK: $checks Apache checks; live MySQL untouched.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL . "Completed checks: $checks\n");
    $failed = true;
} finally {
    $pdo = null;
    if (is_dir($fixturePath)) {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fixturePath, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        rmdir($fixturePath);
    }
}
exit($failed ? 1 : 0);
