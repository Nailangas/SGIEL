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
$free = disk_free_space(sys_get_temp_dir());
if ($free === false || $free < $bytes + 10485760) throw new RuntimeException('Insufficient scratch space');
echo "MANIFEST total=$bytes scratch_free=$free reserve=10485760\n";

$tmp = sys_get_temp_dir() . '/sgiel-med-' . bin2hex(random_bytes(6));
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
    $offset = strpos($bootstrap, 'function escape(');
    file_put_contents("$tmp/config/helpers.php", "<?php\n" . substr($bootstrap, (int)$offset));

    $db = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec(file_get_contents("$tmp/tests/fixtures/medical-schema.sql"));
    $db->exec('
        CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT, nombre TEXT, apellido TEXT, parentesco TEXT, telefono_whatsapp TEXT, domicilio_barrio TEXT);
        CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY AUTOINCREMENT, nombre_espacio TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER);
        CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, ciclo_lectivo INTEGER, fecha_alta TEXT, estado_matricula TEXT, id_espacio INTEGER);
        CREATE TABLE alerta_sistema (id_alerta INTEGER PRIMARY KEY AUTOINCREMENT, tipo_alerta TEXT, leida INTEGER DEFAULT 0, mensaje TEXT);
        CREATE TABLE infante (id_infante INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT DEFAULT "2020-01-01", escuela_contra_turno TEXT, estado_expediente TEXT DEFAULT "Activo", id_tutor INTEGER);
        CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, grupo_sanguineo TEXT DEFAULT "O", factor_rh TEXT DEFAULT "+", peso_kg REAL DEFAULT 0, talla_cm REAL DEFAULT 0, derivacion_caps23 INTEGER DEFAULT 0, seguimiento_escuela45 TEXT, ultima_actualizacion DATE);
        CREATE TABLE vacuna_infante (id_vacuna INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, nombre_vacuna TEXT, dosis TEXT, estado_vacunacion TEXT DEFAULT "Aplicada", fecha_aplicacion DATE, lote TEXT, centro_salud_efector TEXT, id_alerta_pendiente INTEGER);
        CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, profesional_firmante TEXT, matricula_profesional TEXT, fecha_emision DATE, fecha_vencimiento DATE, observaciones TEXT);
        CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, fecha_estudio DATE, cardiologo_firmante TEXT, matricula_profesional TEXT, resultado_diagnostico TEXT DEFAULT "Normal", indicaciones_cuidado TEXT);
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
    $dbFail->exec("CREATE TRIGGER rej_apto_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Registrar Apto Fisico' BEGIN SELECT RAISE(ABORT, 'fixture audit failure trigger'); END;");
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
    check(method_exists(MedicalRecord::class, 'addApto'), 'model addApto method exists');
    check(method_exists(MedicalRecord::class, 'canRegisterApto'), 'model canRegisterApto method exists');

    loginAs('directora');
    check(isset($cookies['SGIELSESSID']), 'login as directora successful');

    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check($status === 200 && str_contains($html, 'name="component_type" value="apto"'), 'directora view renders apto form');
    $csrf = extractCsrf($html);

    $basePayload = [
        'csrf' => $csrf, 'id_ficha' => 1, 'id_infante' => 1, 'component_type' => 'apto',
        'profesional_firmante' => 'Dra. Juana Manso <pediatra>', 'matricula_profesional' => 'MP-7788',
        'fecha_emision' => '2025-03-01', 'fecha_vencimiento' => '2026-03-01',
        'observaciones' => 'Apto para actividades recreativas <sin restriccion>',
    ];
    [$st] = request('POST', '/infantes/medica/componente', $basePayload);
    check($st === 303, 'directora POST valid apto returns 303 redirect');

    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check($status === 200 && str_contains($html, 'Dra. Juana Manso &lt;pediatra&gt;') && str_contains($html, '&lt;sin restriccion&gt;'), 'cert 1 rendered with escaped fields and observations');
    $csrf = extractCsrf($html);

    [$st] = request('POST', '/infantes/medica/componente', array_merge($basePayload, [
        'csrf' => $csrf, 'profesional_firmante' => 'Dr. Ramón Carrillo', 'matricula_profesional' => 'MP-9900',
        'fecha_emision' => '2026-03-02', 'fecha_vencimiento' => '2027-03-02', 'observaciones' => 'Renovación anual',
    ]));
    check($st === 303, 'directora POST second apto returns 303');

    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check($status === 200 && str_contains($html, 'Dra. Juana Manso') && str_contains($html, 'Dr. Ramón Carrillo'), 'historical certs preserved via append without overwriting previous');

    $dirCsrf = extractCsrf($html);
    // Role denials: auxiliar, admin, inactiva
    loginAs('auxiliar');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check($status === 403 || !str_contains($html, 'name="component_type" value="apto"'), 'auxiliar denied full medical record or apto form omitted');
    [$st] = request('POST', '/infantes/medica/componente', array_merge($basePayload, ['csrf' => $dirCsrf]));
    check($st === 403, 'auxiliar POST apto denied with 403');

    loginAs('admin');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    check(($status === 403 || ($status === 200 && !str_contains($html, 'name="component_type" value="apto"'))), 'generic superadmin view omits apto form');
    [$st] = request('POST', '/infantes/medica/componente', array_merge($basePayload, ['csrf' => $dirCsrf]));
    check($st === 403, 'generic superadmin POST apto denied with 403 by model DirectorPolicy');

    loginAs('inactiva');
    [$status, $html] = request('GET', '/infantes/medica?id=1');
    [$st] = request('POST', '/infantes/medica/componente', array_merge($basePayload, ['csrf' => $dirCsrf]));
    check($st === 403, 'inactive directora POST apto denied with 403');

    // Check 14: Confirmed bug fix - array component_type[]=apto rejected with 400 exact text
    loginAs('directora');
    [, $html] = request('GET', '/infantes/medica?id=1');
    $csrf = extractCsrf($html);
    [$st, $body] = request('POST', '/infantes/medica/componente', 'csrf=' . urlencode($csrf) . '&id_ficha=1&id_infante=1&component_type[]=apto&profesional_firmante=Dr+Test&matricula_profesional=MP-1&fecha_emision=2025-01-01&fecha_vencimiento=2026-01-01');
    check($st === 400 && $body === 'Datos de apto físico inválidos.', 'nonscalar component_type[]=apto rejected with 400');

    // CSRF check
    [$st] = request('POST', '/infantes/medica/componente', array_merge($basePayload, ['csrf' => 'invalid-token-12345']));
    check($st === 403, 'invalid CSRF rejected with 403');

    // Data-driven validation cases: [payload, expectedStatus, label]
    $valCases = [
        [['fecha_emision' => '2026-01-10', 'fecha_vencimiento' => '2025-01-10'], 409, 'inverted dates rejected with 409'],
        [['fecha_emision' => '2025-02-29', 'fecha_vencimiento' => '2026-02-28'], 409, 'invalid leap year date rejected with 409'],
        [['fecha_emision' => '0999-01-01', 'fecha_vencimiento' => '1000-01-01'], 409, 'out-of-range year rejected with 409'],
        ['csrf=' . urlencode($csrf) . '&id_ficha=1&id_infante=1&component_type=apto&profesional_firmante[]=bad&matricula_profesional=M&fecha_emision=2025-01-01&fecha_vencimiento=2026-01-01', 400, 'malformed array POST rejected with 400'],
        [['profesional_firmante' => str_repeat('Dra. Nombre Extenso ', 10)], 409, 'exceeded profesional_firmante length rejected with 409'],
        [['id_ficha' => 2, 'id_infante' => 1], 409, 'infante and ficha mismatch rejected with 409'],
    ];
    foreach ($valCases as [$p, $expSt, $lbl]) {
        $pData = is_string($p) ? $p : array_merge($basePayload, ['csrf' => $csrf], $p);
        [$st] = request('POST', '/infantes/medica/componente', $pData);
        check($st === $expSt, $lbl);
    }

    // Atomic rollback on audit failure
    [$st, $body] = request('POST', '/auditfail/infantes/medica/componente', array_merge($basePayload, ['csrf' => $csrf]));
    check($st === 500 && !str_contains($body, 'SQL') && !str_contains($body, 'trigger'), 'audit failure returns generic 500 without internal DB disclosure');

    $dbFailVerify = new PDO("sqlite:$tmp/auditfail.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $countAptos = (int)$dbFailVerify->query('SELECT COUNT(*) FROM apto_fisico')->fetchColumn();
    $dbFailVerify = null;
    check($countAptos === 0, 'atomic rollback ensures no apto_fisico row remains after audit failure');

    // Existing baseline components preserved
    [$st] = request('POST', '/infantes/medica/basica', ['csrf' => $csrf, 'id_infante' => 1, 'grupo_sanguineo' => 'A', 'factor_rh' => '+', 'peso_kg' => 15.2, 'talla_cm' => 96.5]);
    check($st === 303, 'existing saveBasic preserved with 303');

    [$st] = request('POST', '/infantes/medica/componente', ['csrf' => $csrf, 'id_ficha' => 1, 'id_infante' => 1, 'component_type' => 'vacuna', 'nombre_vacuna' => 'Sabin', 'dosis' => '2da', 'estado_vacunacion' => 'Aplicada', 'fecha_aplicacion' => '2025-01-15']);
    check($st === 303, 'existing vacuna component preserved with 303');

    [$st] = request('POST', '/infantes/medica/componente', ['csrf' => $csrf, 'id_ficha' => 1, 'id_infante' => 1, 'component_type' => 'alergia', 'alergeno_prohibido' => 'Maní', 'dieta_sustituta' => 'Sin frutos secos', 'nivel_gravedad' => 'Severa']);
    check($st === 303, 'existing alergia component preserved with 303');

    [$st] = request('POST', '/infantes/medica/componente', ['csrf' => $csrf, 'id_ficha' => 1, 'id_infante' => 1, 'component_type' => 'cardio', 'fecha_estudio' => '2025-02-01', 'cardiologo_firmante' => 'Dr. Cardio', 'matricula_profesional' => 'MP-8888', 'resultado_diagnostico' => 'Normal', 'indicaciones_cuidado' => '']);
    check($st === 303, 'existing cardio component preserved with 303');

    $dbFix = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $full = (new MedicalRecord($dbFix))->getFullRecord(1);
    $dbFix = null;
    check(count($full['aptos']) === 2 && count($full['vacunas']) === 1 && count($full['alergias']) === 1 && count($full['cardio']) === 1 && (float)$full['ficha']['peso_kg'] === 15.2, 'public full record snapshot confirms state across all components');

    echo "ALL $checks CHECKS PASSED\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); $server = null; }
    removeFixture($tmp);
}
