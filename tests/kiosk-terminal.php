<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = ['tests/kiosk-fixture.php', 'tests/kiosk-fixture.sql', 'config/bootstrap.php',
    'models/Usuario.php', 'models/LogAuditoria.php', 'models/DirectorPolicy.php', 'models/AdminAccessPolicy.php', 'models/ParametroSistema.php',
    'models/Dni.php', 'models/KioskAttendance.php', 'models/KioskTerminal.php', 'middleware/AuthMiddleware.php',
    'controllers/AuthController.php', 'controllers/KioskController.php', 'controllers/JornadaController.php',
    'views/layout/particles.php', 'views/auth/login.php', 'views/kiosk/index.php', 'views/kiosk/terminal.php', 'views/jornadas/inconclusas.php'];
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
    $db->exec(str_replace('id_jornada INTEGER PRIMARY KEY', 'id_jornada INTEGER PRIMARY KEY AUTOINCREMENT',
        file_get_contents($root . '/tests/kiosk-fixture.sql')));
    $hash = password_hash('fixture-password', PASSWORD_DEFAULT);
    $insert = $db->prepare('INSERT INTO usuario VALUES (?, ?, ?, ?, ?)');
    foreach ([[1,1,'directora',1],[2,1,'inactiva',0],[3,4,'admin',1],[4,3,'auxiliar',1]] as [$id, $role, $name, $active]) $insert->execute([$id, $role, $name, $hash, $active]);
    $pin = password_hash('4826', PASSWORD_DEFAULT);
    $db->prepare("INSERT INTO personal_voluntario VALUES (10,4,'Auxiliar de Sala',1,'Prueba','Voluntaria','00100010',?)")->execute([$pin]);
    $seed = $db->prepare('INSERT INTO dispositivo_fichaje (id_usuario,token_hash,vence_en,revocado_en) VALUES (1,?,?,?)');
    $seed->execute([hash('sha256', str_repeat('a', 64)), time()-60, null]);
    $seed->execute([hash('sha256', str_repeat('b', 64)), time()+3600, time()]);
    $seed->execute([hash('sha256', str_repeat('c', 64)), time()+3600, null]);
    $seed = null; $insert = null; $db = null;
    foreach (['closed'=>'Cerrada', 'regularized'=>'Regularizada', 'annulled'=>'Regularizada',
        'open'=>'Abierta', 'inconclusive'=>'Inconclusa', 'midnight'=>'Abierta',
        'nextday'=>'Cerrada', 'equal'=>'Abierta'] as $scenario => $state) {
        copy($tmp . '/fixture.sqlite', $tmp . '/' . $scenario . '.sqlite');
        $fixture = new PDO('sqlite:' . $tmp . '/' . $scenario . '.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $finished = in_array($scenario, ['closed','regularized','nextday'], true);
        $fixture->prepare('INSERT INTO jornada VALUES (1,10,?,?,?,?,?)')->execute([
            '2026-11-16', '08:00:00', $finished ? '12:00:00' : null, $state,
            $finished ? 4 : ($scenario === 'annulled' ? 0 : null)]);
        $fixture = null;
    }
    copy($tmp . '/fixture.sqlite', $tmp . '/two.sqlite');
    $two = new PDO('sqlite:' . $tmp . '/two.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $two->exec('UPDATE parametro_sistema SET kiosco_token_dias=2 WHERE id=1');
    $two = null;
    copy($tmp . '/fixture.sqlite', $tmp . '/fortyfive.sqlite');
    $fortyfive = new PDO('sqlite:' . $tmp . '/fortyfive.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $fortyfive->exec('UPDATE parametro_sistema SET kiosco_token_dias=45 WHERE id=1');
    $fortyfive = null;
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
            [$status, $body] = request($method, '/fichaje', ['dni'=>'00100010','pin'=>'4826']);
            check($status === 403 && $body === 'Terminal no habilitada.', "$name $method denied");
        }
    }
    $cookies = ['SGIEL_KIOSK' => str_repeat('c',64)];
    foreach (['GET', 'POST'] as $method) {
        $result = request($method, '/missing/fichaje', ['dni'=>'00100010','pin'=>'4826']);
        check($result[0] === 503 && $result[1] === 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.', 'missing table ' . $method . ' fails closed without SQL disclosure');
    }
    check(request('GET', '/fichaje', [], ['Host: attacker.example', 'X-Forwarded-Proto: https'])[0] === 403, 'spoofed host and forwarded HTTPS denied');
    check(request('GET', '/tls/fichaje', [], ['Host: institution.example'])[0] === 200, 'controlled HTTPS server variable allows non-loopback host');
    $cookies = [];
    check(request('GET', '/terminal')[0] === 303, 'guest denied');
    foreach (['admin','inactiva'] as $name) {
        $cookies = [];
        $page = request('GET', '/login');
        if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $page[1], $loginCsrf)) throw new RuntimeException('Login CSRF missing');
        $before = request('GET', '/snapshot');
        $result = request('POST', '/login', ['csrf'=>$loginCsrf[1], 'username'=>$name, 'password'=>'fixture-password']);
        $after = request('GET', '/snapshot');
        check($result[0] === 422 && str_contains($result[1], 'Credenciales inválidas.') && $before[1] === $after[1], "$name login rejected without state changes");
        foreach (['GET','POST'] as $method) {
            request('POST', '/fixture-session', ['actor'=>$name]);
            $before = request('GET', '/snapshot');
            $result = request($method, '/terminal', ['csrf'=>'bad']);
            $after = request('GET', '/snapshot');
            check($result[0] === 303 && $result[1] === '' && in_array('Location: /login', $result[2], true) && $before[1] === $after[1], "$name $method session denied without state changes");
        }
    }
    login('auxiliar');
    check(request('GET', '/terminal')[0] === 403, 'auxiliar denied enrollment');
    check(request('POST', '/terminal', ['csrf'=>'bad'])[0] === 403, 'auxiliar denied enrollment POST');
    login('directora');
    $page = request('GET', '/terminal');
    check($page[0] === 200 && preg_match('/name="csrf" value="([a-f0-9]+)"/', $page[1], $csrf) === 1, 'active director enrollment');
    check(request('POST', '/terminal', ['csrf'=>'bad'])[0] === 403, 'invalid CSRF denied');
    $before = time();
    $configured = request('POST', '/two/terminal', ['csrf'=>$csrf[1]]);
    $configuredHeaders = implode("\n", $configured[2]);
    preg_match('/expires=([^;]+)/i', $configuredHeaders, $expiry);
    check($configured[0] === 303 && isset($expiry[1]) && abs(strtotime($expiry[1]) - ($before + 2 * 86400)) <= 2, 'configured two-day cookie expiry');
    unset($cookies['SGIEL_KIOSK']);
    login('directora');
    $page = request('GET', '/terminal');
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $page[1], $csrf)) throw new RuntimeException('Enrollment CSRF missing');
    $before = time();
    $configured = request('POST', '/fortyfive/terminal', ['csrf'=>$csrf[1]]);
    preg_match('/expires=([^;]+)/i', implode("\n", $configured[2]), $expiry45);
    check($configured[0] === 303 && isset($expiry45[1]) && abs(strtotime($expiry45[1]) - ($before + 45 * 86400)) <= 2, 'configured 45-day cookie expiry');
    unset($cookies['SGIEL_KIOSK']);
    login('directora');
    $page = request('GET', '/terminal');
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $page[1], $csrf)) throw new RuntimeException('Enrollment CSRF missing');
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
    check(request('POST', '/fichaje', ['dni'=>'00100010','pin'=>'0000'])[0] === 409, 'wrong PIN rejected');
    check(request('POST', '/fichaje', ['dni'=>'00100010','pin'=>'4826'])[0] === 303, 'valid PIN records entry');
    check(str_contains(request('GET', '/fichaje')[1], 'Entrada registrada'), 'entry confirmation visible');
    // Public controller requests and a fixture-only full-state observation endpoint.
    $cookies = ['SGIEL_KIOSK' => str_repeat('c',64)];
    $punch = ['dni'=>'00100010','pin'=>'4826'];
    foreach (['closed','regularized','annulled','inconclusive','equal'] as $scenario) {
        $before = request('GET', "/$scenario/snapshot");
        $response = request('POST', "/$scenario/fichaje", $punch);
        $message = match ($scenario) {
            'inconclusive' => 'La jornada de hoy presenta un estado que requiere revisión directiva.',
            'equal' => 'La hora de salida debe ser posterior a la hora de entrada.',
            default => 'Su jornada ya está cerrada.',
        };
        $after = request('GET', "/$scenario/snapshot");
        check($before[0] === 200 && $after[0] === 200 && $response[0] === 409
            && $response[1] === $message && $after[1] === $before[1],
            "$scenario HTTP409 exact message and all rows/audit/counters unchanged (observed HTTP{$response[0]})");
    }
    foreach (['open','midnight','nextday'] as $scenario) {
        $before = json_decode(request('GET', "/$scenario/snapshot")[1], true, 512, JSON_THROW_ON_ERROR);
        $response = request('POST', "/$scenario/fichaje", $punch);
        $after = json_decode(request('GET', "/$scenario/snapshot")[1], true, 512, JSON_THROW_ON_ERROR);
        $expected = $before;
        if ($scenario === 'open') {
            $expected['jornada'][0]['hora_salida'] = '12:30:00';
            $expected['jornada'][0]['estado_jornada'] = 'Cerrada';
            $expected['jornada'][0]['horas_trabajadas'] = 4.5;
            $expectedAuditAction = 'Fichaje Salida';
            $expectedRecordId = 1;
            $expectedDetail = json_encode([
                'id_voluntario' => 10,
                'colaborador' => 'Voluntaria, Prueba',
                'fecha' => '2026-11-16',
                'hora_entrada' => '08:00:00',
                'hora_salida' => '12:30:00',
                'horas_trabajadas' => 4.5,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } else {
            $expected['sqlite_sequence'][0]['seq'] = 2;
            $expected['jornada'][] = ['fixture_rowid'=>2, 'id_jornada'=>2, 'id_voluntario'=>10,
                'fecha'=>'2026-11-17', 'hora_entrada'=>$scenario === 'midnight' ? '00:00:00' : '08:00:00',
                'hora_salida'=>null, 'estado_jornada'=>'Abierta', 'horas_trabajadas'=>null];
            $expectedAuditAction = 'Fichaje Entrada';
            $expectedRecordId = 2;
            $expectedDetail = json_encode([
                'id_voluntario' => 10,
                'colaborador' => 'Voluntaria, Prueba',
                'fecha' => '2026-11-17',
                'hora_entrada' => $scenario === 'midnight' ? '00:00:00' : '08:00:00',
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        $lastLog = $after['log_auditoria'][count($after['log_auditoria']) - 1] ?? null;
        check(is_array($lastLog) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string)($lastLog['fecha_hora'] ?? '')) === 1,
            "$scenario audit row has valid timestamp");
        $expected['log_auditoria'][] = [
            'fixture_rowid' => count($before['log_auditoria']) + 1,
            'id_log' => count($before['log_auditoria']) + 1,
            'id_usuario' => 4,
            'accion' => $expectedAuditAction,
            'tabla_afectada' => 'jornada',
            'id_registro_afectado' => $expectedRecordId,
            'detalle_cambio' => $expectedDetail,
            'ip_origen' => '127.0.0.1',
            'fecha_hora' => $lastLog['fecha_hora'],
        ];
        check($response[0] === 303 && $response[1] === '' && $after === $expected,
            "$scenario preserves exact successful transition, audit, and unrelated full state");
    }
    echo "CHECKS $checks\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($server); }
    if (is_dir($tmp)) removeFixture($tmp);
}
