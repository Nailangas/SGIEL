<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = ['models/MedicalRecord.php', 'models/DirectorPolicy.php', 'controllers/MedicalController.php', 'views/medical/index.php', 'tests/medical-clearance-fixture.php', 'tests/fixtures/medical-schema.sql', 'database/schema.sql', 'models/InfantAttendance.php'];
$bytes = 0;
foreach ($files as $f) {
    if (!is_file("$root/$f")) throw new RuntimeException("Missing: $f");
    $bytes += filesize("$root/$f"); echo "MANIFEST $f " . filesize("$root/$f") . " bytes\n";
}
$free = disk_free_space(sys_get_temp_dir());
if ($free === false || $free < $bytes + 10485760) throw new RuntimeException('Insufficient scratch space');
echo "MANIFEST total=$bytes scratch_free=$free reserve=10485760\n";
$tmp = sys_get_temp_dir() . '/sgiel-allergy-' . bin2hex(random_bytes(6));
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
    foreach (['models', 'controllers', 'views/medical', 'config', 'tests/fixtures', 'database'] as $d) mkdir("$tmp/$d", 0700, true);
    foreach (['models/MedicalRecord.php', 'models/DirectorPolicy.php', 'models/AdminAccessPolicy.php', 'controllers/MedicalController.php', 'views/medical/index.php', 'models/InfantAttendance.php', 'models/InfantMatriculation.php', 'models/InfantBirthDate.php', 'models/Dni.php'] as $f) copy("$root/$f", "$tmp/$f");
    copy("$root/database/schema.sql", "$tmp/database/schema.sql");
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
        CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER NOT NULL, fecha_estudio DATE NOT NULL, cardiologo_firmante TEXT, matricula_profesional TEXT, resultado_diagnostico TEXT NOT NULL, indicaciones_cuidado TEXT);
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
    $dbFail->exec("CREATE TRIGGER rej_alergia_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Registrar Alergia Alimentaria' BEGIN SELECT RAISE(ABORT, 'fixture audit failure trigger'); END;");
    $dbFail = null;

    require_once "$tmp/models/MedicalRecord.php";

    $dbDirect = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $modelDirect = new MedicalRecord($dbDirect);

    $threwActorDenied = false;
    try { $modelDirect->addAllergy(1, 'Maní', 'Dieta sin maní', 'Severa', 4, 1); }
    catch (DomainException) { $threwActorDenied = true; } catch (Throwable) {}
    check($threwActorDenied, 'addAllergy denies unauthorized actor (auxiliar) with DomainException');

    check(defined('MedicalRecord::NIVELES_ALERGIA') && MedicalRecord::NIVELES_ALERGIA === ['Leve', 'Moderada', 'Severa', 'Severa Anafilaxia'], 'MedicalRecord::NIVELES_ALERGIA matches 4 canon severities');

    $threwNegativeActor = false;
    try { $modelDirect->addAllergy(1, 'Maní', 'Dieta sin maní', 'Severa', -1, 1); }
    catch (InvalidArgumentException) { $threwNegativeActor = true; } catch (Throwable) {}
    check($threwNegativeActor, 'addAllergy rejects negative actor id with InvalidArgumentException');

    $modelDirect->addAllergy(1, 'Lactosa', 'Dieta sin lactosa', 'Severa Anafilaxia', 1, 1);
    $rowAna = $dbDirect->query("SELECT * FROM alergia_infante WHERE alergeno = 'Lactosa'")->fetch(PDO::FETCH_ASSOC);
    check($rowAna && $rowAna['severidad'] === 'Severa Anafilaxia', 'addAllergy persists Severa Anafilaxia enum value without coercion');

    $threwUnknown = false;
    try { $modelDirect->addAllergy(1, 'Maní', 'Dieta sin maní', 'Extrema', 1, 1); }
    catch (InvalidArgumentException) { $threwUnknown = true; } catch (Throwable) {}
    check($threwUnknown, 'addAllergy rejects unknown severity Extrema with InvalidArgumentException');

    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    $addr = stream_socket_get_name($socket, false); fclose($socket);
    $port = (int)substr(strrchr($addr, ':'), 1);
    $server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", "$tmp/router.php"], [0 => ['pipe', 'r'], 1 => ['file', "$tmp/server.out", 'a'], 2 => ['file', "$tmp/server.err", 'a']], $pipes, $tmp);
    for ($i = 0; $i < 50; $i++) { if ($s = @fsockopen('127.0.0.1', $port, $e, $m, 0.05)) { fclose($s); break; } usleep(20000); }

    loginAs('directora');
    check(isset($cookies['SGIELSESSID']), 'login as directora successful');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check($status === 200 && str_contains($html, 'name="component_type" value="alergia"'), 'directora view renders allergy form');
    check(str_contains($html, 'value="Leve"') && str_contains($html, 'value="Moderada"') && str_contains($html, 'value="Severa"') && str_contains($html, 'value="Severa Anafilaxia"'), 'view options contain all 4 severity enums');
    $csrf = extractCsrf($html);

    $baseAllergy = [
        'csrf' => $csrf, 'id_ficha' => 1, 'id_infante' => 1, 'component_type' => 'alergia',
        'alergeno_prohibido' => 'Gluten / TACC <trigo>', 'dieta_sustituta' => 'Menu libre de gluten y harinas', 'nivel_gravedad' => 'Moderada',
    ];

    [$st] = request('POST', '/infantes/medica/componente', $baseAllergy);
    check($st === 303, 'directora POST valid Moderada allergy redirects 303');
    [, $html] = request('GET', '/infantes/medica?id=1');
    check(str_contains($html, 'Gluten / TACC &lt;trigo&gt;') && str_contains($html, 'Severidad: Moderada'), 'allergy 1 rendered with escaped fields and severity');
    $csrf = extractCsrf($html);

    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseAllergy, ['csrf' => $csrf, 'alergeno_prohibido' => 'APLV (Proteina de Leche)', 'dieta_sustituta' => 'Formula hidrolizada y libre de lacteos', 'nivel_gravedad' => 'Severa']));
    check($st === 303, 'directora POST Severa allergy redirects 303');
    $csrf = extractCsrf((string)request('GET', '/infantes/medica?id=1')[1]);

    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseAllergy, ['csrf' => $csrf, 'alergeno_prohibido' => 'Lactosa Pediátrica', 'dieta_sustituta' => 'Leche maternizada de soja', 'nivel_gravedad' => 'Severa Anafilaxia']));
    check($st === 303, 'directora POST Severa Anafilaxia allergy redirects 303');
    $csrf = extractCsrf((string)request('GET', '/infantes/medica?id=1')[1]);

    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseAllergy, ['csrf' => $csrf, 'alergeno_prohibido' => 'Frutilla', 'dieta_sustituta' => 'Evitar postres con frutilla fresca', 'nivel_gravedad' => 'Leve']));
    check($st === 303, 'directora POST Leve allergy redirects 303');

    $dbSnap = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $full = (new MedicalRecord($dbSnap))->getFullRecord(1);
    check(count($full['alergias']) === 5, 'public getFullRecord confirms all 5 allergy records preserved');
    check(isset($full['alergias'][0]['alergeno_prohibido']) && isset($full['alergias'][0]['alergeno']) && isset($full['alergias'][0]['activa']), 'getFullRecord provides both public aliases and canonical keys including activa');

    $auditRows = $dbSnap->query("SELECT detalle_cambio FROM log_auditoria WHERE tabla_afectada = 'alergia_infante' ORDER BY id_log ASC")->fetchAll(PDO::FETCH_ASSOC);
    check(count($auditRows) === 5, 'exactly 5 allergy audit log entries generated');
    $auditFoodClean = true;
    foreach ($auditRows as $ar) {
        if (str_contains($ar['detalle_cambio'], 'Gluten') || str_contains($ar['detalle_cambio'], 'APLV') || str_contains($ar['detalle_cambio'], 'Frutilla') || str_contains($ar['detalle_cambio'], 'lacteos')) {
            $auditFoodClean = false;
        }
    }
    check($auditFoodClean, 'audit entries strictly omit sensitive clinical allergen and diet text');
    $dbSnap = null;

    [, $html] = request('GET', '/infantes/medica?id=1');
    $csrf = extractCsrf($html);
    $beforeAllergies = (int)$dbDirect->query('SELECT COUNT(*) FROM alergia_infante')->fetchColumn();
    $beforeAudit = (int)$dbDirect->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
    [$st, $body, $headers] = request('POST', '/infantes/medica/componente', array_merge($baseAllergy, ['csrf' => $csrf, 'alergeno_prohibido' => 'Fixture JSON']), ['Accept: application/json']);
    check($st === 200 && count(array_filter($headers, fn($h) => stripos($h, 'Content-Type: application/json') === 0)) === 1 && !array_filter($headers, fn($h) => stripos($h, 'Location:') === 0) && json_decode($body, true) === ['redirect' => '/infantes/medica?id=1'], 'JSON success is direct 200 with server redirect and no Location');
    [$st, $html] = request('GET', '/infantes/medica?id=1');
    check($st === 200 && str_contains($html, 'Alergia alimentaria registrada y sincronizada con comedor.'), 'first visible GET renders success flash');
    [$st, $html] = request('GET', '/infantes/medica?id=1');
    check($st === 200 && !str_contains($html, 'Alergia alimentaria registrada y sincronizada con comedor.'), 'next GET does not repeat flash');
    check((int)$dbDirect->query('SELECT COUNT(*) FROM alergia_infante')->fetchColumn() === $beforeAllergies + 1 && (int)$dbDirect->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() === $beforeAudit + 1, 'JSON success saves one allergy and one audit');

    loginAs('auxiliar');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check($status === 200 && str_contains($html, 'Gluten / TACC &lt;trigo&gt;') && !str_contains($html, 'name="component_type" value="alergia"'), 'auxiliar views historical allergies but form is omitted');
    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseAllergy, ['csrf' => extractCsrf($html)]));
    check($st === 403, 'auxiliar POST allergy denied 403');

    loginAs('admin');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check(($status === 403 || ($status === 200 && !str_contains($html, 'name="component_type" value="alergia"'))), 'generic superadmin view omits allergy form');
    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseAllergy, ['csrf' => extractCsrf($html)]));
    check($st === 403, 'generic superadmin POST allergy denied 403 by DirectorPolicy');

    loginAs('inactiva');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseAllergy, ['csrf' => extractCsrf($html)]));
    check($st === 403, 'inactive directora POST allergy denied 403');

    loginAs('directora'); [, $html] = request('GET', '/infantes/medica?id=1'); $csrf = extractCsrf($html);
    [$st, $body] = request('POST', '/infantes/medica/componente', 'csrf=' . urlencode($csrf) . '&id_ficha=1&id_infante=1&component_type=alergia&alergeno_prohibido[]=Mani&dieta_sustituta=Sin+mani&nivel_gravedad=Moderada');
    check($st === 400 && $body === 'Datos de alergia alimentaria inválidos.', 'array parameter rejected with 400');

    [$st] = request('POST', '/infantes/medica/componente', array_merge($baseAllergy, ['csrf' => 'bad-csrf-token']));
    check($st === 403, 'invalid CSRF rejected with 403');

    $valCases = [
        [['alergeno_prohibido' => ''], 409, 'empty alergeno 409'],
        [['dieta_sustituta' => ''], 409, 'empty dieta sustituta 409'],
        [['nivel_gravedad' => 'Extrema'], 409, 'Extrema unknown severity enum rejected 409'],
        [['nivel_gravedad' => 'Desconocido'], 409, 'unknown severity enum rejected 409'],
        [['alergeno_prohibido' => str_repeat('Alergeno Largo ', 10)], 409, 'alergeno length > 100 409'],
        [['dieta_sustituta' => str_repeat('Dieta Sustituta Extensa ', 20)], 409, 'dieta length > 255 409'],
        [['id_ficha' => 2, 'id_infante' => 1], 409, 'mismatch ficha and infante 409'],
    ];
    foreach ($valCases as [$p, $expSt, $lbl]) {
        [$st] = request('POST', '/infantes/medica/componente', array_merge($baseAllergy, ['csrf' => $csrf], $p));
        check($st === $expSt, $lbl);
    }

    [$st, $body] = request('POST', '/auditfail/infantes/medica/componente', array_merge($baseAllergy, ['csrf' => $csrf]));
    check($st === 500 && !str_contains($body, 'SQL') && !str_contains($body, 'trigger'), 'audit failure returns generic 500 without internal DB disclosure');

    $dbFailVerify = new PDO("sqlite:$tmp/auditfail.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $countAllergy = (int)$dbFailVerify->query('SELECT COUNT(*) FROM alergia_infante')->fetchColumn();
    $dbFailVerify = null;
    check($countAllergy === 0, 'atomic rollback ensures no allergy row remains after audit failure');

    $dbModelTest = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $mRec = new MedicalRecord($dbModelTest);
    $mRec->addAllergy(1, 'Pescado', 'Sin pescados ni mariscos', 'Leve', 1);
    $countFinal = (int)$dbModelTest->query("SELECT COUNT(*) FROM alergia_infante WHERE alergeno = 'Pescado'")->fetchColumn();
    check($countFinal === 1, 'legacy 5-argument addAllergy call succeeds for active Directora');

    $dbModelTest->exec("UPDATE alergia_infante SET activa = 0 WHERE alergeno = 'Pescado'");
    $activeCount = (int)$dbModelTest->query("SELECT COUNT(*) FROM alergia_infante WHERE activa = 1")->fetchColumn();
    $inactiveCount = (int)$dbModelTest->query("SELECT COUNT(*) FROM alergia_infante WHERE activa = 0")->fetchColumn();
    check($activeCount >= 1 && $inactiveCount === 1, 'activa column supports logical deactivation and filtering');

    $dbNo014 = new PDO("sqlite::memory:", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $dbNo014->exec("CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT); INSERT INTO infante VALUES (1, '1', 'A', 'B');");
    $dbNo014->exec("CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY, id_infante INTEGER); INSERT INTO ficha_medica VALUES (1, 1);");
    $dbNo014->exec("CREATE TABLE vacuna_infante (id_vacuna INTEGER PRIMARY KEY, id_ficha INTEGER);");
    $dbNo014->exec("CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY, id_ficha INTEGER);");
    $dbNo014->exec("CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY, id_ficha INTEGER);");
    $dbNo014->exec("CREATE TABLE alergia_infante (id_alergia INTEGER PRIMARY KEY, id_ficha INTEGER, alergeno TEXT, severidad TEXT, menu_sustituto_indicado TEXT);");
    $threwNo014 = false;
    try { (new MedicalRecord($dbNo014))->getFullRecord(1); } catch (PDOException) { $threwNo014 = true; }
    check($threwNo014, 'getFullRecord fails closed when migration 014 activa column is missing');

    echo "ALL $checks CHECKS PASSED\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); $server = null; }
    removeFixture($tmp);
}
