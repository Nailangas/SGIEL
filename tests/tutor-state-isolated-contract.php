<?php
declare(strict_types=1);

$root = dirname(__DIR__);
if (getenv('TUTOR_STATE_CHILD') === '1') {
    define('BASE_PATH', '');
    require $root . '/vendor/autoload.php';
    foreach (['WhatsAppContact', 'TutorRegistry', 'TutorEditing', 'DirectorPolicy'] as $name) require $root . '/models/' . $name . '.php';
    require $root . '/controllers/TutorEditingController.php';
    $source = file_get_contents($root . '/config/bootstrap.php');
    $start = strpos($source, 'function escape(');
    $end = strpos($source, 'function renderPdf(');
    if ($start === false || $end === false || $end <= $start) throw new RuntimeException('Helper boundaries unavailable');
    eval(substr($source, $start, $end - $start));
    $_SESSION = ['csrf' => 'synthetic-token'];
    $db = new PDO('sqlite:' . getenv('TUTOR_STATE_DB'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    (new TutorEditingController(new TutorEditing($db), new DirectorPolicy($db)))->handle(['id_usuario' => 1], $_SERVER['REQUEST_METHOD'] === 'POST');
    exit;
}

$dir = sys_get_temp_dir() . '/sgiel-tutor-state-' . bin2hex(random_bytes(8));
if (!mkdir($dir, 0700)) throw new RuntimeException('Cannot create synthetic fixture');
echo "FIXTURE $dir\n";
$log = '';
$checks = 0;
$failures = 0;
function check(bool $ok, string $label): void {
    global $checks, $failures, $log;
    $checks++; if (!$ok) $failures++;
    $line = ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
    echo $line; $log .= $line;
}
function snapshot(PDO $db): array {
    $result = [];
    foreach (['personal_voluntario', 'tutor_responsable', 'log_auditoria', 'sqlite_sequence'] as $table) {
        $result[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $result;
}
function request(string $method, string $query = '', array $data = []): array {
    global $dir, $root, $cgi;
    $body = http_build_query($data);
    $env = ['TUTOR_STATE_CHILD' => '1', 'TUTOR_STATE_DB' => $dir . '/fixture.sqlite', 'REDIRECT_STATUS' => '1',
        'GATEWAY_INTERFACE' => 'CGI/1.1', 'SCRIPT_FILENAME' => __FILE__, 'SCRIPT_NAME' => '/isolated.php',
        'REQUEST_METHOD' => $method, 'QUERY_STRING' => $query, 'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
        'CONTENT_LENGTH' => (string)strlen($body), 'SERVER_PROTOCOL' => 'HTTP/1.1', 'REMOTE_ADDR' => '127.0.0.1',
        'SystemRoot' => (string)getenv('SystemRoot')];
    $p = proc_open([$cgi, '-d', 'display_errors=stderr', '-d', 'log_errors=0'], [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes, $root, $env);
    if (!is_resource($p)) throw new RuntimeException('Cannot start CGI');
    try {
        fwrite($pipes[0], $body); fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    } finally {
        foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
        $exit = proc_close($p);
    }
    static $n = 0; $n++;
    file_put_contents($dir . '/request-' . $n . '.log', "exit=$exit\nstderr:\n$err\nstdout:\n$out");
    if (!preg_match('/\r?\n\r?\n/', $out, $m, PREG_OFFSET_CAPTURE)) throw new RuntimeException('CGI headers missing; see request log');
    $headers = substr($out, 0, $m[0][1]);
    $response = substr($out, $m[0][1] + strlen($m[0][0]));
    $status = preg_match('/^Status: (\d+)/mi', $headers, $s) ? (int)$s[1] : 200;
    $location = preg_match('/^Location: ([^\r\n]+)/mi', $headers, $s) ? $s[1] : '';
    return [$exit, $err, $status, $location, $response];
}
try {
    $cgi = null;
    foreach (array_merge([dirname(PHP_BINARY)], explode(PATH_SEPARATOR, (string)getenv('PATH'))) as $part) {
        $candidate = rtrim(trim($part, " \t\n\r\0\x0B\""), '/\\') . DIRECTORY_SEPARATOR . 'php-cgi' . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
        if (is_file($candidate) && is_executable($candidate)) { $cgi = realpath($candidate); break; }
    }
    if (!$cgi) throw new RuntimeException('php-cgi unavailable');
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
        INSERT INTO personal_voluntario VALUES(1,1,'Directora',1);
        CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT);
        INSERT INTO tutor_responsable VALUES(1,'07654321','Tutor','Sintetico','Madre','+5491134567890','Centro'),(2,'08765432','Otro','Tutor','Padre','+5491134567891','Norte');
        CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);");
    $initial = snapshot($db);
    $response = request('GET', 'id=1');
    check($response[0] === 0 && $response[1] === '' && $response[2] === 200 && $response[3] === '' && str_contains($response[4], 'Modificar tutor responsable') && str_contains($response[4], 'value="Tutor"') && str_contains($response[4], 'value="synthetic-token"') && snapshot($db) === $initial, 'GET edit prefilled, CSRF and read-only');
    foreach (['missing' => '', 'empty' => 'id=', 'invalid' => 'id=abc', 'not found' => 'id=999'] as $label => $query) {
        $before = snapshot($db);
        $expected = $label === 'not found' ? [404, 'Tutor no encontrado.'] : [400, 'Identificador inválido.'];
        check(request('GET', $query) === [0, '', $expected[0], '', $expected[1]] && snapshot($db) === $before, 'GET ' . $label . ' exact response and fixture/counters unchanged');
    }
    $valid = ['csrf'=>'synthetic-token','id'=>'1','dni'=>'09876543','nombre'=>'Editado','apellido'=>'Sintetico','parentesco'=>'Madre','telefono_whatsapp'=>'+5491134567890','domicilio_barrio'=>'Centro'];
    check(request('POST', '', $valid) === [0, '', 303, '/tutores/alta?dni=09876543', ''], 'POST success exact redirect and empty body');
    $after = snapshot($db);
    $expected = $initial;
    $expected['tutor_responsable'][0]['dni'] = '09876543';
    $expected['tutor_responsable'][0]['nombre'] = 'Editado';
    $audit = $after['log_auditoria'][0] ?? [];
    $detail = isset($audit['detalle_cambio']) ? json_decode($audit['detalle_cambio'], true) : null;
    check(count($after['log_auditoria']) === 1 && ($audit['accion'] ?? '') === 'Modificar Tutor' && ($audit['id_usuario'] ?? null) === 1 && ($audit['id_registro_afectado'] ?? null) === 1 && $detail === ['dni'=>['before'=>'07654321','after'=>'09876543'],'nombre'=>['before'=>'Tutor','after'=>'Editado']], 'success audit exact changed values and actor');
    $expected['log_auditoria'] = $after['log_auditoria'];
    $expected['sqlite_sequence'] = $after['sqlite_sequence'];
    check($after === $expected && count($after['sqlite_sequence']) === 2 && $after['sqlite_sequence'][1]['name'] === 'log_auditoria' && $after['sqlite_sequence'][1]['seq'] === 1, 'success preserves other fixture rows and adds one audit counter');
    $readback = request('GET', 'id=1');
    check($readback[0] === 0 && $readback[1] === '' && $readback[2] === 200 && $readback[3] === '' && str_contains($readback[4], 'value="Editado"') && str_contains($readback[4], 'value="09876543"') && snapshot($db) === $after, 'GET shows persisted edit without writes');
    $cases = [
        'blank name' => ['nombre'=>''], 'duplicate DNI' => ['dni'=>'08765432'], 'invalid phone' => ['telefono_whatsapp'=>'invalid'],
    ];
    foreach ($cases as $label => $override) {
        $before = snapshot($db);
        check(request('POST', '', array_replace($valid, $override)) === [0, '', 422, '', 'Datos inválidos o DNI ya registrado. Revisá los campos.'] && snapshot($db) === $before, 'POST ' . $label . ' exact 422 and fixture/counters unchanged');
    }
    $before = snapshot($db);
    check(request('POST', '', array_replace($valid, ['csrf'=>'wrong'])) === [0, '', 403, '', 'Solicitud inválida.'] && snapshot($db) === $before, 'POST invalid CSRF exact 403 and fixture/counters unchanged');
} catch (Throwable $e) {
    check(false, get_class($e) . ': ' . $e->getMessage());
}
$summary = "CHECKS $checks FAILURES $failures\n";
echo $summary;
file_put_contents($dir . '/summary.log', "FIXTURE $dir\n" . $log . $summary);
exit($failures ? 1 : 0);
