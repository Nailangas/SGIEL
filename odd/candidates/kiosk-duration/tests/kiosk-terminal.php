<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/models/ParametroSistema.php';
$files = ['tests/kiosk-fixture.php', 'tests/kiosk-fixture.sql', 'config/bootstrap.php',
    'models/Usuario.php', 'models/LogAuditoria.php', 'models/DirectorPolicy.php', 'models/ParametroSistema.php',
    'models/KioskAttendance.php', 'models/KioskTerminal.php', 'middleware/AuthMiddleware.php',
    'controllers/AuthController.php', 'controllers/KioskController.php', 'controllers/JornadaController.php',
    'views/auth/login.php', 'views/kiosk/index.php', 'views/kiosk/terminal.php', 'views/jornadas/inconclusas.php'];
$bytes = 0;
foreach ($files as $file) {
    if (!is_file($root . '/' . $file)) throw new RuntimeException('Missing dependency: ' . $file);
    $size = filesize($root . '/' . $file);
    $bytes += $size;
    echo "MANIFEST $file $size bytes\n";
}
$free = disk_free_space(sys_get_temp_dir());
if ($free === false || $free < $bytes + 10485760) throw new RuntimeException('Insufficient scratch capacity');
echo "MANIFEST total=$bytes scratch_free=$free reserve=10485760\n";
$tmp = sys_get_temp_dir() . '/sgiel-kiosk-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700);
$server = null; $pipes = []; $checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $checks++; echo "PASS $label\n";
}
function removeFixture(string $dir): void {
    foreach (scandir($dir) as $name) {
        if ($name === '.' || $name === '..') continue;
        $path = $dir . '/' . $name;
        if (is_dir($path)) removeFixture($path); else unlink($path);
    }
    rmdir($dir);
}
function request(string $method, string $path, array $data = [], array $headers = []): array {
    global $port, $cookies;
    $ch = curl_init("http://127.0.0.1:$port$path");
    $cookie = []; foreach ($cookies as $key => $value) $cookie[] = "$key=$value";
    $responseHeaders = [];
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_POSTFIELDS => $method === 'POST' ? http_build_query($data) : null,
        CURLOPT_HTTPHEADER => array_merge(['Cookie: ' . implode('; ', $cookie)], $headers),
        CURLOPT_TIMEOUT => 3, CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$responseHeaders): int {
            $responseHeaders[] = trim($line); return strlen($line);
        }]);
    $body = curl_exec($ch);
    if ($body === false) throw new RuntimeException('HTTP: ' . curl_error($ch));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    foreach ($responseHeaders as $header) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $header, $m)) {
            if ($m[2] === '' || $m[2] === 'deleted') unset($cookies[$m[1]]); else $cookies[$m[1]] = $m[2];
        }
    }
    return [$status, $body, $responseHeaders];
}
function login(string $username): void {
    global $cookies;
    $cookies = [];
    $page = request('GET', '/login');
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $page[1], $m)) throw new RuntimeException('Login CSRF missing');
    check(request('POST', '/login', ['csrf' => $m[1], 'username' => $username, 'password' => 'fixture-password'])[0] === 303, 'login ' . $username);
}
try {
    foreach ($files as $file) {
        if (str_starts_with($file, 'tests/') || $file === 'config/bootstrap.php') continue;
        $dest = $tmp . '/' . $file;
        if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0700, true);
        if (!copy($root . '/' . $file, $dest)) throw new RuntimeException('Copy failed: ' . $file);
    }
    copy($root . '/tests/kiosk-fixture.php', $tmp . '/router.php');
    $bootstrap = file_get_contents($root . '/config/bootstrap.php');
    $offset = strpos($bootstrap, 'function escape(');
    if ($offset === false) throw new RuntimeException('Production helpers missing');
    mkdir($tmp . '/config', 0700, true);
    file_put_contents($tmp . '/config/helpers.php', "<?php\n" . substr($bootstrap, $offset));
    $db = new PDO('sqlite:' . $tmp . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec(file_get_contents($root . '/tests/kiosk-fixture.sql'));
    $hash = password_hash('fixture-password', PASSWORD_DEFAULT);
    $insert = $db->prepare('INSERT INTO usuario VALUES (?, ?, ?, ?, 1)');
    foreach ([[1,1,'directora'],[2,1,'inactiva'],[3,2,'admin'],[4,3,'auxiliar']] as $user) $insert->execute([...$user, $hash]);
    $pin = password_hash('4826', PASSWORD_DEFAULT);
    $db->prepare("INSERT INTO personal_voluntario VALUES (10,4,'Auxiliar de Sala',1,'Prueba','Voluntaria','100010',?)")->execute([$pin]);
    $seed = $db->prepare('INSERT INTO dispositivo_fichaje (id_usuario,token_hash,vence_en,revocado_en) VALUES (1,?,?,?)');
    $seed->execute([hash('sha256', str_repeat('a', 64)), time()-60, null]);
    $seed->execute([hash('sha256', str_repeat('b', 64)), time()+3600, time()]);
    $seed->execute([hash('sha256', str_repeat('c', 64)), time()+3600, null]);
    $seed = null; $insert = null; $db = null;
    foreach (['two' => 2, 'fortyfive' => 45] as $name => $days) {
        copy($tmp . '/fixture.sqlite', $tmp . '/' . $name . '.sqlite');
        $configuredDb = new PDO('sqlite:' . $tmp . '/' . $name . '.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $configuredDb->exec('UPDATE parametro_sistema SET kiosco_token_dias=' . $days . ' WHERE id=1');
        $configuredDb = null;
    }
    copy($tmp . '/fixture.sqlite', $tmp . '/missing.sqlite');
    copy($tmp . '/fixture.sqlite', $tmp . '/auditfail.sqlite');
    $missing = new PDO('sqlite:' . $tmp . '/missing.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $missing->exec('DROP TABLE dispositivo_fichaje');
    $missing = null;
    $failure = new PDO('sqlite:' . $tmp . '/auditfail.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $failure->exec("CREATE TRIGGER reject_terminal_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Habilitar Terminal' BEGIN SELECT RAISE(ABORT, 'fixture audit failure'); END");
    $failure = null;
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException($error);
    $address = stream_socket_get_name($socket, false); fclose($socket);
    $port = (int) substr(strrchr($address, ':'), 1);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, $tmp . '/router.php'],
        [0 => ['pipe','r'], 1 => ['file', $tmp . '/server.out','a'], 2 => ['file', $tmp . '/server.err','a']], $pipes, $tmp);
    if (!is_resource($server)) throw new RuntimeException('Server failed');
    $ready = false;
    for ($i = 0; $i < 50; $i++) { $s = @fsockopen('127.0.0.1', $port, $e, $m, 0.05); if ($s) { fclose($s); $ready = true; break; } usleep(20000); }
    if (!$ready) throw new RuntimeException('Server not ready');
    $cookies = [];
    foreach (['missing' => null, 'malformed' => 'bad', 'unknown' => str_repeat('d',64), 'expired' => str_repeat('a',64), 'revoked' => str_repeat('b',64)] as $name => $token) {
        $cookies = $token === null ? [] : ['SGIEL_KIOSK' => $token];
        foreach (['GET','POST'] as $method) {
            [$status, $body] = request($method, '/fichaje', ['dni'=>'100010','pin'=>'4826']);
            check($status === 403 && $body === 'Terminal no habilitada.', "$name $method denied");
        }
    }
    $cookies = ['SGIEL_KIOSK' => str_repeat('c',64)];
    foreach (['GET', 'POST'] as $method) {
        $result = request($method, '/missing/fichaje', ['dni'=>'100010','pin'=>'4826']);
        check($result[0] === 503 && $result[1] === 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.', 'missing table ' . $method . ' fails closed without SQL disclosure');
    }
    check(request('GET', '/fichaje', [], ['Host: attacker.example', 'X-Forwarded-Proto: https'])[0] === 403, 'spoofed host and forwarded HTTPS denied');
    check(request('GET', '/tls/fichaje', [], ['Host: institution.example'])[0] === 200, 'controlled HTTPS server variable allows non-loopback host');
    $cookies = [];
    check(request('GET', '/terminal')[0] === 303, 'guest denied');
    foreach (['admin','inactiva','auxiliar'] as $name) {
        login($name);
        check(request('GET', '/terminal')[0] === 403, "$name denied enrollment");
        check(request('POST', '/terminal', ['csrf'=>'bad'])[0] === 403, "$name denied enrollment POST");
    }
    login('directora');
    $page = request('GET', '/terminal');
    check($page[0] === 200 && preg_match('/name="csrf" value="([a-f0-9]+)"/', $page[1], $csrf) === 1, 'active director enrollment');
    check(request('POST', '/terminal', ['csrf'=>'bad'])[0] === 403, 'invalid CSRF denied');
    foreach (['two' => 2, 'fortyfive' => 45] as $name => $days) {
        $before = time();
        $configured = request('POST', '/' . $name . '/terminal', ['csrf'=>$csrf[1]]);
        preg_match('/expires=([^;]+)/i', implode("\n", $configured[2]), $expiry);
        check($configured[0] === 303 && isset($expiry[1]) && abs(strtotime($expiry[1]) - ($before + $days * 86400)) <= 2, "configured $days-day cookie expiry");
        if ($days === 2) {
            $oldToken = $cookies['SGIEL_KIOSK'];
            check(request('GET', '/two/fichaje')[0] === 200, 'two-day token initially valid');
            $settingsDb = new PDO('sqlite:' . $tmp . '/two.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $settings = new ParametroSistema($settingsDb);
            $input = ['vacante_horas'=>'72', 'disponibilidad_horas'=>'12', 'manana_inicio'=>'', 'manana_fin'=>'', 'tarde_inicio'=>'', 'tarde_fin'=>'', 'faltas_limite'=>'', 'tarifa_hora'=>'', 'kiosco_token_dias'=>'45'];
            check($settings->save(ParametroSistema::validate($input), (int) $settings->current()['version'], 1), 'settings save to 45 days');
            $settings = null; $settingsDb = null;
            check(request('GET', '/two/fichaje')[0] === 200, 'old token remains valid immediately after save');
            $future = ['X-Fixture-Time: ' . ($before + 3 * 86400)];
            check(request('GET', '/two/fichaje', [], $future)[0] === 403, 'old token expires at original duration after save');
            login('directora');
            $page = request('GET', '/terminal');
            if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $page[1], $csrf)) throw new RuntimeException('Enrollment CSRF missing');
            check(request('POST', '/two/terminal', ['csrf'=>$csrf[1]])[0] === 303, 'new token enrolled after save');
            check(($cookies['SGIEL_KIOSK'] ?? '') !== $oldToken && request('GET', '/two/fichaje', [], $future)[0] === 200, 'new token remains valid after three days');
        }
        unset($cookies['SGIEL_KIOSK']);
        login('directora');
        $page = request('GET', '/terminal');
        if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $page[1], $csrf)) throw new RuntimeException('Enrollment CSRF missing');
    }
    $failed = request('POST', '/auditfail/terminal', ['csrf'=>$csrf[1]]);
    check($failed[0] === 503 && $failed[1] === 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.'
        && !isset($cookies['SGIEL_KIOSK']) && !preg_grep('/^Set-Cookie:\s*SGIEL_KIOSK=/i', $failed[2]), 'audit failure rejects enrollment without cookie or SQL disclosure');
    $result = request('POST', '/tls/terminal', ['csrf'=>$csrf[1]], ['Host: institution.example']);
    check($result[0] === 303 && preg_grep('/^Set-Cookie:\s*SGIEL_KIOSK=.*;\s*secure(?:;|$)/i', $result[2]) !== [], 'controlled HTTPS enrollment cookie is Secure');
    unset($cookies['SGIEL_KIOSK']);
    login('directora');
    $page = request('GET', '/terminal');
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $page[1], $csrf)) throw new RuntimeException('Enrollment CSRF missing');
    $before = time();
    $result = request('POST', '/terminal', ['csrf'=>$csrf[1]]);
    preg_match('/expires=([^;]+)/i', implode("\n", $result[2]), $defaultExpiry);
    check(isset($defaultExpiry[1]) && abs(strtotime($defaultExpiry[1]) - ($before + 30 * 86400)) <= 2, 'default 30-day cookie expiry');
    $token = $cookies['SGIEL_KIOSK'] ?? '';
    $headers = implode("\n", $result[2]);
    check($result[0] === 303 && strlen($token) === 64, 'enable succeeds');
    check(str_contains($headers, 'HttpOnly') && str_contains($headers, 'SameSite=Strict') && str_contains($headers, 'expires='), 'persistent cookie attributes');
    check(!str_contains($result[1], $token) && !preg_match('/^Location:.*' . preg_quote($token, '/') . '/mi', $headers), 'token absent from response body and location');
    check(request('GET', '/terminal')[0] === 303 && request('GET', '/fichaje')[0] === 200, 'logout and persistent terminal');
    check(request('POST', '/fichaje', ['dni'=>'100010','pin'=>'0000'])[0] === 409, 'wrong PIN rejected');
    check(request('POST', '/fichaje', ['dni'=>'100010','pin'=>'4826'])[0] === 303, 'valid PIN records entry');
    check(str_contains(request('GET', '/fichaje')[1], 'Entrada registrada'), 'entry confirmation visible');
    echo "CHECKS $checks\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($server); }
    if (is_dir($tmp)) removeFixture($tmp);
}
