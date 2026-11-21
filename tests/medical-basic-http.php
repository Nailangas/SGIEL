<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = [
    'models/MedicalRecord.php', 'models/DirectorPolicy.php',
    'controllers/MedicalController.php', 'views/medical/index.php',
    'tests/medical-clearance-fixture.php', 'tests/fixtures/medical-schema.sql',
];

$bytes = 0;
foreach ($files as $f) {
    if (!is_file("$root/$f")) throw new RuntimeException("Missing: $f");
    $bytes += filesize("$root/$f");
    echo "MANIFEST $f " . filesize("$root/$f") . " bytes\n";
}
$free = disk_free_space(__DIR__);
if ($free === false || $free < $bytes + 10485760) throw new RuntimeException('Insufficient scratch space');
echo "MANIFEST total=$bytes scratch_free=$free reserve=10485760\n";

$tmp = __DIR__ . '/.medical-basic-http-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
$server = null; $pipes = []; $checks = 0; $cookies = []; $port = 0;

function check(bool $cond, string $lbl): void {
    global $checks;
    if (!$cond) throw new RuntimeException("FAIL: $lbl");
    $checks++;
    echo "PASS $lbl\n";
}

function removeFixture(string $dir): void {
    if (!is_dir($dir)) return;
    foreach (scandir($dir) as $item) {
        if ($item === '.' || $item === '..') continue;
        $p = "$dir/$item";
        is_dir($p) ? removeFixture($p) : @unlink($p);
    }
    @rmdir($dir);
}

function request(string $method, string $path, array|string|null $data = null, array $headers = []): array {
    global $port, $cookies;
    $ch = curl_init("http://127.0.0.1:$port$path");
    $reqHeaders = $headers;
    if ($cookies) $reqHeaders[] = 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($cookies), $cookies));
    $respHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => $reqHeaders,
        CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$respHeaders): int {
            $t = trim($line); if ($t !== '') $respHeaders[] = $t; return strlen($line);
        },
    ]);
    if ($method === 'POST') curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($data) ? http_build_query($data) : (string)$data);
    $body = curl_exec($ch);
    if ($body === false) { $e = curl_error($ch); throw new RuntimeException("HTTP: $e"); }
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    foreach ($respHeaders as $h) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) {
            if ($m[2] === '' || $m[2] === 'deleted') unset($cookies[$m[1]]); else $cookies[$m[1]] = $m[2];
        }
    }
    return [$status, $body, $respHeaders];
}

$sessionCsrf = '';
function loginAs(string $username): void {
    global $cookies, $sessionCsrf; $cookies = [];
    [$status, $body, $headers] = request('GET', '/login?user=' . urlencode($username));
    if ($status !== 200 || !str_starts_with($body, 'OK ')) throw new RuntimeException("Login $username failed");
    foreach ($headers as $h) {
        if (preg_match('/^X-CSRF-Token:\s*([a-f0-9]+)/i', $h, $m)) $sessionCsrf = $m[1];
    }
}

function extractCsrf(string $html): string {
    global $sessionCsrf;
    if (preg_match('/name="csrf"\s+value="([a-f0-9]+)"/i', $html, $m)) return $m[1];
    if ($sessionCsrf !== '') return $sessionCsrf;
    throw new RuntimeException('CSRF missing');
}

register_shutdown_function(function () use (&$server, $tmp) {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    removeFixture($tmp);
});

try {
    foreach (['models', 'controllers', 'views/medical', 'config', 'tests/fixtures'] as $d) mkdir("$tmp/$d", 0700, true);
    copy("$root/models/MedicalRecord.php", "$tmp/models/MedicalRecord.php");
    copy("$root/models/DirectorPolicy.php", "$tmp/models/DirectorPolicy.php");
    copy("$root/controllers/MedicalController.php", "$tmp/controllers/MedicalController.php");
    copy("$root/views/medical/index.php", "$tmp/views/medical/index.php");
    copy("$root/tests/medical-clearance-fixture.php", "$tmp/router.php");
    copy("$root/tests/fixtures/medical-schema.sql", "$tmp/tests/fixtures/medical-schema.sql");

    $bootstrap = file_get_contents("$root/config/bootstrap.php");
    $offset = strpos($bootstrap, 'function escape(');
    file_put_contents("$tmp/config/helpers.php", "<?php\n" . substr($bootstrap, (int)$offset));

    $db = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec(file_get_contents("$tmp/tests/fixtures/medical-schema.sql"));
    $db->exec('
        CREATE TABLE infante (id_infante INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT, nombre TEXT, apellido TEXT);
        CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, grupo_sanguineo TEXT DEFAULT "O", factor_rh TEXT DEFAULT "+", peso_kg REAL DEFAULT 0, talla_cm REAL DEFAULT 0, derivacion_caps23 INTEGER DEFAULT 0, seguimiento_escuela45 TEXT, ultima_actualizacion DATE);
        CREATE TABLE vacuna_infante (id_vacuna INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, nombre_vacuna TEXT, dosis TEXT, estado_vacunacion TEXT DEFAULT "Aplicada", fecha_aplicacion DATE);
        CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, profesional_firmante TEXT, matricula_profesional TEXT, fecha_emision DATE, fecha_vencimiento DATE, observaciones TEXT);
        CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, fecha_estudio DATE, cardiologo_firmante TEXT, matricula_profesional TEXT, resultado_diagnostico TEXT DEFAULT "Normal", indicaciones_cuidado TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP);
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY AUTOINCREMENT, id_rol INTEGER, username TEXT, password_hash TEXT, activo INTEGER DEFAULT 1);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER DEFAULT 1, nombre TEXT, apellido TEXT, dni TEXT);

        INSERT INTO usuario VALUES (1,1,"directora","h",1), (2,1,"inactiva","h",1), (3,1,"admin","h",1), (4,2,"auxiliar","h",1);
        INSERT INTO personal_voluntario VALUES (10,1,"Directora",1,"A","D","201"), (11,2,"Directora",0,"I","D","202"), (12,4,"Auxiliar de Sala",1,"B","A","203");
        INSERT INTO infante VALUES (1,"551","Mateo","González"), (2,"662","Lucía","Pérez");
        INSERT INTO ficha_medica (id_ficha, id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm) VALUES (1,1,"O","+",14.5,95.0), (2,2,"A","+",15.0,98.0);
    ');
    $db = null;

    copy("$tmp/fixture.sqlite", "$tmp/auditfail.sqlite");
    $dbFail = new PDO("sqlite:$tmp/auditfail.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $dbFail->exec("CREATE TRIGGER rej_apto_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Actualizar Ficha Basica' BEGIN SELECT RAISE(ABORT, 'fixture audit failure trigger'); END;");
    $dbFail = null;

    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    $addr = stream_socket_get_name($socket, false); fclose($socket);
    $port = (int)substr(strrchr($addr, ':'), 1);

    $server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", "$tmp/router.php"], [0 => ['pipe', 'r'], 1 => ['file', "$tmp/server.out", 'a'], 2 => ['file', "$tmp/server.err", 'a']], $pipes, $tmp);
    for ($i = 0; $i < 50; $i++) {
        $s = @fsockopen('127.0.0.1', $port, $e, $m, 0.05);
        if ($s) { fclose($s); break; }
        usleep(20000);
    }

    require_once "$tmp/models/MedicalRecord.php";
    function snapshotBasic(string $database): array {
        $pdo = new PDO('sqlite:' . $database, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        return [(new MedicalRecord($pdo))->getFullRecord(1), (int)$pdo->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()];
    }
    loginAs('directora');
    [, $html] = request('GET', '/infantes/medica?id=1');
    $csrf = extractCsrf($html);
    $payload = ['csrf'=>$csrf, 'id_infante'=>1, 'grupo_sanguineo'=>'A', 'factor_rh'=>'+', 'peso_kg'=>'15.25', 'talla_cm'=>'97'];
    $before = snapshotBasic("$tmp/fixture.sqlite");
    [$status, $body] = request('POST', '/infantes/medica/basica', $payload);
    $after = snapshotBasic("$tmp/fixture.sqlite");
    check($status === 303 && $body === '' && $after[0]['ficha']['id_ficha'] === $before[0]['ficha']['id_ficha'] && (float)$after[0]['ficha']['peso_kg'] === 15.25 && $after[1] === $before[1]+1, 'valid update redirects and preserves identity with one audit');
    $cases = [
        [['csrf'=>'bad'],403,'Solicitud inválida.','CSRF'],
        [['peso_kg'=>'no'],400,'Peso y talla deben ser números positivos.','nonnumeric weight'],
        [['peso_kg'=>['14']],400,'Datos clínicos básicos inválidos.','array weight'],
        [['id_infante'=>999],400,'Infante inexistente.','missing infant'],
    ];
    foreach ($cases as [$changes,$expected,$text,$label]) {
        $before = snapshotBasic("$tmp/fixture.sqlite");
        [$status,$body] = request('POST','/infantes/medica/basica',array_replace($payload,$changes));
        check($status === $expected && $body === $text && snapshotBasic("$tmp/fixture.sqlite") === $before, "$label exact rejection and unchanged clinical/audit snapshot");
    }
    foreach (['admin','inactiva','auxiliar'] as $actor) {
        loginAs($actor);
        [, $html] = request('GET','/infantes/medica?id=1');
        $before = snapshotBasic("$tmp/fixture.sqlite");
        [$status,$body] = request('POST','/infantes/medica/basica',array_replace($payload,['csrf'=>extractCsrf($html)]));
        $expected = $actor === 'auxiliar' ? 'Acceso denegado.' : 'Acceso denegado: solo la Directora activa puede actualizar la ficha médica.';
        check($status === 403 && $body === $expected && snapshotBasic("$tmp/fixture.sqlite") === $before, "$actor denied without clinical/audit effects");
    }
    loginAs('directora');
    [, $html] = request('GET','/infantes/medica?id=1');
    $payload['csrf'] = extractCsrf($html);
    $before = snapshotBasic("$tmp/auditfail.sqlite");
    [$status,$body] = request('POST','/auditfail/infantes/medica/basica',$payload);
    check($status === 500 && $body === 'No se pudo actualizar la ficha médica.' && snapshotBasic("$tmp/auditfail.sqlite") === $before, 'audit failure returns exact generic error and rolls back clinical/audit state');
    $pdo = new PDO("sqlite:$tmp/fixture.sqlite");
    $pdo->exec('INSERT INTO infante VALUES (3,"773","Test","Creation")');
    $auditBefore = (int)$pdo->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
    [$status,$body] = request('POST','/infantes/medica/basica',array_replace($payload,['id_infante'=>3]));
    $created = (new MedicalRecord($pdo))->getFullRecord(3);
    check($status === 303 && $body === '' && $created['ficha']['id_infante'] === 3 && (float)$created['ficha']['peso_kg'] === 15.25 && (int)$pdo->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() === $auditBefore+1, 'valid creation redirects and writes one clinical record and audit');
    $pdo = null;

    echo "ALL $checks CHECKS PASSED\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); $server = null; }
    removeFixture($tmp);
}
