<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = ['models/MedicalRecord.php', 'models/DirectorPolicy.php', 'controllers/MedicalController.php', 'views/medical/index.php', 'tests/medical-clearance-fixture.php', 'database/schema.sql', 'database/migrations/013_cardiograma_profesional.sql', 'tests/fixtures/medical-schema.sql'];
$bytes = 0;
foreach ($files as $f) {
    if (!is_file("$root/$f")) throw new RuntimeException("Missing: $f");
    $bytes += filesize("$root/$f"); echo "MANIFEST $f " . filesize("$root/$f") . " bytes\n";
}
$free = disk_free_space(sys_get_temp_dir());
if ($free === false || $free < $bytes + 10485760) throw new RuntimeException('Insufficient scratch space');
echo "MANIFEST total=$bytes scratch_free=$free reserve=10485760\n";
$tmp = sys_get_temp_dir() . '/sgiel-cardio-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
$server = null; $pipes = []; $checks = 0; $cookies = []; $port = 0;

function check(bool $cond, string $lbl): void {
    global $checks;
    if (!$cond) throw new RuntimeException("FAIL: $lbl");
    $checks++; echo "PASS $lbl\n";
}
function removeFixture(string $dir): void {
    if (!is_dir($dir)) return;
    foreach (scandir($dir) as $i) { if ($i !== '.' && $i !== '..') is_dir("$dir/$i") ? removeFixture("$dir/$i") : @unlink("$dir/$i"); }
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
function loginAs(string $username): void {
    global $cookies; $cookies = [];
    [$status, $body] = request('GET', '/login?user=' . urlencode($username));
    if ($status !== 200 || !str_starts_with($body, 'OK ')) throw new RuntimeException("Login $username failed");
}
function extractCsrf(string $html): string {
    if (preg_match('/name="csrf"\s+value="([a-f0-9]+)"/i', $html, $m)) return $m[1];
    return 'no-form-csrf';
}
register_shutdown_function(function () use (&$server, $tmp) {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    removeFixture($tmp);
});

try {
    foreach (['models', 'controllers', 'views/medical', 'config', 'tests/fixtures'] as $d) mkdir("$tmp/$d", 0700, true);
    foreach (['models/MedicalRecord.php', 'models/DirectorPolicy.php', 'controllers/MedicalController.php', 'views/medical/index.php', 'models/InfantMatriculation.php', 'models/InfantBirthDate.php', 'models/Dni.php'] as $f) copy("$root/$f", "$tmp/$f");
    copy("$root/tests/medical-clearance-fixture.php", "$tmp/router.php");
    copy("$root/tests/fixtures/medical-schema.sql", "$tmp/tests/fixtures/medical-schema.sql");
    $bootstrap = file_get_contents("$root/config/bootstrap.php");
    file_put_contents("$tmp/config/helpers.php", "<?php\n" . substr($bootstrap, (int)strpos($bootstrap, 'function escape(')));

    $db = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec(file_get_contents("$tmp/tests/fixtures/medical-schema.sql"));
    $db->exec('
        CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT, nombre TEXT, apellido TEXT, parentesco TEXT, telefono_whatsapp TEXT, domicilio_barrio TEXT);
        CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY AUTOINCREMENT, nombre_espacio TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER);
        CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, ciclo_lectivo INTEGER, fecha_alta TEXT, estado_matricula TEXT, id_espacio INTEGER);
        CREATE TABLE alerta_sistema (id_alerta INTEGER PRIMARY KEY AUTOINCREMENT, tipo_alerta TEXT, leida INTEGER DEFAULT 0, mensaje TEXT);
        CREATE TABLE infante (id_infante INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT DEFAULT "2022-01-01", escuela_contra_turno TEXT, estado_expediente TEXT DEFAULT "Activo", id_tutor INTEGER);
        CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, grupo_sanguineo TEXT DEFAULT "O", factor_rh TEXT DEFAULT "+", peso_kg REAL DEFAULT 0, talla_cm REAL DEFAULT 0, derivacion_caps23 INTEGER DEFAULT 0, seguimiento_escuela45 TEXT, ultima_actualizacion DATE);
        CREATE TABLE vacuna_infante (id_vacuna INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, nombre_vacuna TEXT, dosis TEXT, estado_vacunacion TEXT DEFAULT "Aplicada", fecha_aplicacion DATE, lote TEXT, centro_salud_efector TEXT, id_alerta_pendiente INTEGER);
        CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, profesional_firmante TEXT, matricula_profesional TEXT, fecha_emision DATE, fecha_vencimiento DATE, observaciones TEXT);
        CREATE TABLE estudio_cardiograma (
            id_cardiograma INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER NOT NULL, fecha_estudio DATE NOT NULL,
            cardiologo_firmante TEXT, matricula_profesional TEXT, resultado_diagnostico TEXT NOT NULL CHECK (resultado_diagnostico IN ("Normal", "Requiere Seguimiento", "Patologia Detectada")),
            indicaciones_cuidado TEXT, CHECK (resultado_diagnostico = "Normal" OR (indicaciones_cuidado IS NOT NULL AND length(trim(indicaciones_cuidado)) > 0))
        );
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP);
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY AUTOINCREMENT, id_rol INTEGER, username TEXT, password_hash TEXT, activo INTEGER DEFAULT 1);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER DEFAULT 1, nombre TEXT, apellido TEXT, dni TEXT);
        INSERT INTO usuario VALUES (1,1,"directora","h",1), (2,1,"inactiva","h",1), (3,1,"admin","h",1), (4,2,"auxiliar","h",1);
        INSERT INTO personal_voluntario VALUES (10,1,"Directora",1,"A","D","201"), (11,2,"Directora",0,"I","D","202"), (12,4,"Auxiliar de Sala",1,"B","A","203");
        INSERT INTO infante (id_infante, dni, nombre, apellido) VALUES (1,"551","Mateo","González"), (2,"662","Lucía","Pérez");
        INSERT INTO ficha_medica (id_ficha, id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm) VALUES (1,1,"O","+",14.5,95.0), (2,2,"A","+",15.0,98.0);
    ');
    $db = null;

    copy("$tmp/fixture.sqlite", "$tmp/auditfail.sqlite");
    $dbFail = new PDO("sqlite:$tmp/auditfail.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $dbFail->exec("CREATE TRIGGER rej_cardio_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Registrar Estudio Cardiograma' BEGIN SELECT RAISE(ABORT, 'fixture audit failure trigger'); END;");
    $dbFail = null;

    $schemaSql = (string)file_get_contents("$root/database/schema.sql");
    check(str_contains($schemaSql, '`cardiologo_firmante` varchar(100) DEFAULT NULL') && str_contains($schemaSql, '`matricula_profesional` varchar(40) DEFAULT NULL'), 'schema.sql declares cardiologo_firmante and matricula_profesional in estudio_cardiograma');
    $migSql = (string)file_get_contents("$root/database/migrations/013_cardiograma_profesional.sql");
    check(str_contains($migSql, 'ADD COLUMN `cardiologo_firmante`') && str_contains($migSql, 'ADD COLUMN `matricula_profesional`'), 'migration 013 prepared with ADD COLUMN for both fields');
    check(str_contains($migSql, 'INFORMATION_SCHEMA.COLUMNS') && str_contains($migSql, "COLUMN_NAME = 'cardiologo_firmante'") && str_contains($migSql, "COLUMN_NAME = 'matricula_profesional'"), 'migration 013 guards existing columns via INFORMATION_SCHEMA.COLUMNS');
    check(str_contains($migSql, 'PREPARE stmt') && str_contains($migSql, 'DEALLOCATE PREPARE') && str_contains($migSql, 'TABLE_SCHEMA = DATABASE()'), 'migration 013 uses dynamic SQL PREPARE for idempotent execution');

    require_once "$tmp/models/MedicalRecord.php";
    check(defined('MedicalRecord::RESULTADOS_CARDIO') && MedicalRecord::RESULTADOS_CARDIO === ['Normal', 'Requiere Seguimiento', 'Patologia Detectada'], 'MedicalRecord::RESULTADOS_CARDIO constant matches 3 canon enums');

    $dbDirect = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $modelDirect = new MedicalRecord($dbDirect);

    $threwDomainCare = false;
    try { $modelDirect->addCardio(1, '2025-03-01', 'Dr. Favaloro', 'MP-1234', 'Requiere Seguimiento', '', 1, 1); }
    catch (InvalidArgumentException) { $threwDomainCare = true; } catch (Throwable) {}
    check($threwDomainCare, 'addCardio throws InvalidArgumentException when non-Normal result lacks care indications');

    $threwPatologico = false;
    try { $modelDirect->addCardio(1, '2025-03-01', 'Dr. Favaloro', 'MP-1234', 'Patologico', 'Monitoreo', 1, 1); }
    catch (InvalidArgumentException) { $threwPatologico = true; } catch (Throwable) {}
    check($threwPatologico, 'addCardio rejects legacy Patologico enum with InvalidArgumentException');

    $threwActorDenied = false;
    try { $modelDirect->addCardio(1, '2025-03-01', 'Dr. Favaloro', 'MP-1234', 'Normal', '', 4, 1); }
    catch (DomainException) { $threwActorDenied = true; } catch (Throwable) {}
    check($threwActorDenied, 'addCardio denies non-director actor (auxiliar) with DomainException');

    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    $addr = stream_socket_get_name($socket, false); fclose($socket);
    $port = (int)substr(strrchr($addr, ':'), 1);
    $server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", "$tmp/router.php"], [0 => ['pipe', 'r'], 1 => ['file', "$tmp/server.out", 'a'], 2 => ['file', "$tmp/server.err", 'a']], $pipes, $tmp);
    for ($i = 0; $i < 50; $i++) { if ($s = @fsockopen('127.0.0.1', $port, $e, $m, 0.05)) { fclose($s); break; } usleep(20000); }

    loginAs('directora');
    check(isset($cookies['SGIELSESSID']), 'login as directora successful');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check($status === 200 && str_contains($html, 'name="component_type" value="cardio"'), 'directora view renders cardio form');
    check(str_contains($html, 'value="Normal"') && str_contains($html, 'value="Requiere Seguimiento"') && str_contains($html, 'value="Patologia Detectada"'), 'view options contain all 3 canon diagnostic enums');
    $csrf = extractCsrf($html);

    $baseCardio = [
        'csrf' => $csrf, 'id_ficha' => 1, 'id_infante' => 1, 'component_type' => 'cardio',
        'fecha_estudio' => '2025-03-10', 'cardiologo_firmante' => 'Dr. René Favaloro <cardio>',
        'matricula_profesional' => 'MP-1010', 'resultado_diagnostico' => 'Normal', 'indicaciones_cuidado' => '',
    ];

    [$st] = request('POST', '/infantes/medica/componente', $baseCardio);
    check($st === 303, 'directora POST valid Normal cardio redirects 303');
    [, $html] = request('GET', '/infantes/medica?id=1');
    check(str_contains($html, 'Dr. René Favaloro &lt;cardio&gt;') && str_contains($html, 'badge-green'), 'cert 1 rendered with escaped fields and badge-green');
    $csrf = extractCsrf($html);

    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseCardio, ['csrf' => $csrf, 'fecha_estudio' => '2025-03-11', 'resultado_diagnostico' => 'Requiere Seguimiento', 'indicaciones_cuidado' => 'Control semestral de soplo funcional <precaucion>']));
    check($st === 303, 'directora POST Requiere Seguimiento with indications redirects 303');
    [, $html] = request('GET', '/infantes/medica?id=1');
    check(str_contains($html, 'Requiere Seguimiento') && str_contains($html, '&lt;precaucion&gt;') && str_contains($html, 'badge-red'), 'cert 2 rendered with badge-red and indications');
    $csrf = extractCsrf($html);

    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseCardio, ['csrf' => $csrf, 'fecha_estudio' => '2025-03-12', 'resultado_diagnostico' => 'Patologia Detectada', 'indicaciones_cuidado' => 'Restriccion de esfuerzos fisicos intensos']));
    check($st === 303, 'directora POST Patologia Detectada redirects 303');

    $dbSnap = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $full = (new MedicalRecord($dbSnap))->getFullRecord(1);
    check(count($full['cardio']) === 3, 'public getFullRecord confirms exactly 3 cardio records preserved');

    $auditRows = $dbSnap->query("SELECT detalle_cambio FROM log_auditoria WHERE tabla_afectada = 'estudio_cardiograma' ORDER BY id_log ASC")->fetchAll(PDO::FETCH_ASSOC);
    check(count($auditRows) === 3, 'exactly 3 cardio audit log entries generated');
    $auditCareClean = true;
    foreach ($auditRows as $ar) {
        if (str_contains($ar['detalle_cambio'], 'soplo') || str_contains($ar['detalle_cambio'], 'Restriccion')) $auditCareClean = false;
    }
    check($auditCareClean, 'audit entries strictly omit sensitive clinical care indications text');
    $dbSnap = null;

    loginAs('auxiliar');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check($status === 200 && !str_contains($html, 'name="component_type" value="cardio"'), 'auxiliar views historical cardios but form is omitted');
    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseCardio, ['csrf' => extractCsrf($html)]));
    check($st === 403, 'auxiliar POST cardio denied 403');

    loginAs('admin');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check(($status === 403 || ($status === 200 && !str_contains($html, 'name="component_type" value="cardio"'))), 'generic superadmin view omits cardio form');
    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseCardio, ['csrf' => extractCsrf($html)]));
    check($st === 403, 'generic superadmin POST cardio denied 403 by DirectorPolicy');

    loginAs('inactiva');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseCardio, ['csrf' => extractCsrf($html)]));
    check($st === 403, 'inactive directora POST cardio denied 403');

    loginAs('directora'); [, $html] = request('GET', '/infantes/medica?id=1'); $csrf = extractCsrf($html);
    [$st, $body] = request('POST', '/infantes/medica/componente', 'csrf=' . urlencode($csrf) . '&id_ficha=1&id_infante=1&component_type=cardio&cardiologo_firmante[]=Dr+Bad&matricula_profesional=MP-1&fecha_estudio=2025-01-01&resultado_diagnostico=Normal');
    check($st === 400 && $body === 'Datos de estudio cardiológico inválidos.', 'array parameter rejected with 400');

    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseCardio, ['csrf' => 'bad-csrf-token']));
    check($st === 403, 'invalid CSRF rejected with 403');

    $valCases = [
        [['resultado_diagnostico' => 'Requiere Seguimiento', 'indicaciones_cuidado' => ''], 409, 'Requiere Seguimiento blank care text 409'], [['resultado_diagnostico' => 'Patologia Detectada', 'indicaciones_cuidado' => '   '], 409, 'Patologia Detectada whitespace care text 409'],
        [['resultado_diagnostico' => 'Patologico', 'indicaciones_cuidado' => 'Indicaciones validas'], 409, 'legacy Patologico enum rejected 409'], [['resultado_diagnostico' => 'Desconocido', 'indicaciones_cuidado' => 'Indicaciones'], 409, 'unknown diagnostic enum rejected 409'],
        [['cardiologo_firmante' => ''], 409, 'empty cardiologo 409'], [['matricula_profesional' => ''], 409, 'empty matricula 409'],
        [['fecha_estudio' => '2025-02-29'], 409, 'invalid leap date 409'], [['fecha_estudio' => '0999-12-31'], 409, 'out of range year 409'],
        [['cardiologo_firmante' => str_repeat('Dr. Extenso ', 15)], 409, 'cardiologo length > 100 409'], [['matricula_profesional' => str_repeat('MP-', 15)], 409, 'matricula length > 40 409'],
        [['resultado_diagnostico' => 'Patologia Detectada', 'indicaciones_cuidado' => str_repeat('Extensa ', 45)], 409, 'indicaciones length > 255 409'],
        [['id_ficha' => 2, 'id_infante' => 1], 409, 'mismatch ficha and infante 409'],
    ];
    foreach ($valCases as [$p, $expSt, $lbl]) {
        [$st] = request('POST', '/infantes/medica/componente', array_merge($baseCardio, ['csrf' => $csrf], $p));
        check($st === $expSt, $lbl);
    }

    [$st, $body] = request('POST', '/auditfail/infantes/medica/componente', array_merge($baseCardio, ['csrf' => $csrf]));
    check($st === 500 && !str_contains($body, 'SQL') && !str_contains($body, 'trigger'), 'audit failure returns generic 500 without internal DB disclosure');

    $dbFailVerify = new PDO("sqlite:$tmp/auditfail.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $countCardio = (int)$dbFailVerify->query('SELECT COUNT(*) FROM estudio_cardiograma')->fetchColumn();
    $dbFailVerify = null;
    check($countCardio === 0, 'atomic rollback ensures no cardio row remains after audit failure');

    $dbModelTest = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $mRec = new MedicalRecord($dbModelTest);
    $resDirect = $mRec->addCardio(1, '2025-04-01', 'Dr. Legacy Direct', 'MP-777', 'Normal', '', 1);
    check($resDirect > 0, 'legacy 7-argument addCardio call succeeds for active Directora');

    echo "ALL $checks CHECKS PASSED\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); $server = null; }
    removeFixture($tmp);
}
