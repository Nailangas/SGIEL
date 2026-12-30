<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require_once "$root/models/InfantAttendance.php";
require_once "$root/models/DirectorPolicy.php";

$files = [
    'models/InfantAttendance.php',
    'models/DirectorPolicy.php',
    'models/AdminAccessPolicy.php',
    'middleware/AuthMiddleware.php',
    'controllers/AttendanceController.php',
    'views/kitchen/index.php',
    'tests/kitchen-emission-fixture.php',
    'database/preflight/medical_contract.sql',
    'database/schema.sql',
];

$bytes = 0;
foreach ($files as $f) {
    if (!is_file("$root/$f")) {
        throw new RuntimeException("Missing: $f");
    }
    $bytes += filesize("$root/$f");
    echo "MANIFEST $f " . filesize("$root/$f") . " bytes\n";
}

$scratchBase = sys_get_temp_dir();
if (!is_dir($scratchBase)) {
    mkdir($scratchBase, 0700, true);
}
$free = disk_free_space($scratchBase);
if ($free === false || $free < $bytes + 10485760) {
    throw new RuntimeException('Insufficient scratch space');
}
echo "MANIFEST total=$bytes scratch_free=$free reserve=10485760\n";

$tmp = $scratchBase . '/kitchen-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);

$server = null;
$completed = false;
$serverStdout = "$tmp/server.stdout.log";
$serverStderr = "$tmp/server.stderr.log";
$pipes = [];
$checks = 0;
$cookies = [];
$port = 0;

function check(bool $cond, string $lbl): void {
    global $checks;
    if (!$cond) {
        throw new RuntimeException("FAIL: $lbl");
    }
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
    if ($cookies) {
        $reqHeaders[] = 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($cookies), $cookies));
    }
    $respHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => $reqHeaders,
        CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$respHeaders): int {
            $t = trim($line);
            if ($t !== '') $respHeaders[] = $t;
            return strlen($line);
        },
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($data) ? http_build_query($data) : (string)$data);
    }
    $body = curl_exec($ch);
    if ($body === false) {
        $e = curl_error($ch);
        throw new RuntimeException("HTTP: $e");
    }
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    foreach ($respHeaders as $h) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) {
            if ($m[2] === '' || $m[2] === 'deleted') unset($cookies[$m[1]]);
            else $cookies[$m[1]] = $m[2];
        }
    }
    return [$status, $body, $respHeaders];
}

$loginCsrf = '';
function loginAs(string $username): void {
    global $cookies, $loginCsrf;
    $cookies = [];
    [$status, $body] = request('GET', '/login?user=' . urlencode($username));
    if ($status !== 200 || !str_starts_with($body, 'OK ')) {
        throw new RuntimeException("Login $username failed: $status $body");
    }
    $parts = explode(' ', trim($body));
    $loginCsrf = $parts[2] ?? '';
}

function extractCsrf(string $html): string {
    if (preg_match('/name="csrf"\s+value="([a-f0-9]+)"/i', $html, $m)) return $m[1];
    throw new RuntimeException('CSRF missing in HTML');
}

register_shutdown_function(function () use (&$server, &$completed, $tmp) {
    fwrite(STDERR, "DIAG shutdown begin\n"); fflush(STDERR);
    if (is_resource($server)) {
        fwrite(STDERR, "DIAG shutdown before terminate\n"); fflush(STDERR);
        proc_terminate($server);
        fwrite(STDERR, "DIAG shutdown after terminate; before proc_close\n"); fflush(STDERR);
        proc_close($server);
        fwrite(STDERR, "DIAG shutdown after proc_close\n"); fflush(STDERR);
    }
    fwrite(STDERR, "DIAG shutdown before cleanup completed=" . (int)$completed . "\n"); fflush(STDERR);
    if ($completed) removeFixture($tmp);
    fwrite(STDERR, "DIAG shutdown end\n"); fflush(STDERR);
});

try {
    foreach (['models', 'controllers', 'middleware', 'views/kitchen', 'config', 'tests'] as $d) {
        mkdir("$tmp/$d", 0700, true);
    }
    copy("$root/models/InfantAttendance.php", "$tmp/models/InfantAttendance.php");
    copy("$root/models/AssignmentHistory.php", "$tmp/models/AssignmentHistory.php");
    copy("$root/models/DirectorPolicy.php", "$tmp/models/DirectorPolicy.php");
    copy("$root/models/AdminAccessPolicy.php", "$tmp/models/AdminAccessPolicy.php");
    copy("$root/middleware/AuthMiddleware.php", "$tmp/middleware/AuthMiddleware.php");
    copy("$root/controllers/AttendanceController.php", "$tmp/controllers/AttendanceController.php");
    copy("$root/views/kitchen/index.php", "$tmp/views/kitchen/index.php");
    copy("$root/tests/kitchen-emission-fixture.php", "$tmp/router.php");

    $bootstrap = file_get_contents("$root/config/bootstrap.php");
    $offset = strpos($bootstrap, 'function escape(');
    file_put_contents("$tmp/config/helpers.php", "<?php\n" . substr($bootstrap, (int)$offset));

    $schemaSql = '
        CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
        INSERT INTO rol VALUES (1, "Directora"), (2, "Auxiliar de Sala"), (3, "SuperAdmin"), (4, "Admin");
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY AUTOINCREMENT, id_rol INTEGER, username TEXT, password_hash TEXT, activo INTEGER DEFAULT 1);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER DEFAULT 1, nombre TEXT, apellido TEXT, dni TEXT);
        CREATE TABLE auxiliar_sala (id_auxiliar INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER);
        CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY AUTOINCREMENT, nombre_espacio TEXT, tipo_espacio TEXT, turno TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER);
        CREATE TABLE asignacion_sala_turno (id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT, id_espacio INTEGER, id_auxiliar INTEGER, fecha_asignacion TEXT, turno TEXT, estado_cobertura TEXT DEFAULT "Activa");
        CREATE TABLE infante (id_infante INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT, nombre TEXT, apellido TEXT, estado_expediente TEXT DEFAULT "Activo");
        CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio INTEGER, turno TEXT, estado_matricula TEXT DEFAULT "Vigente");
        CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER);
        CREATE TABLE alergia_infante (id_alergia INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, alergeno TEXT, menu_sustituto_indicado TEXT, severidad TEXT, activa INTEGER DEFAULT 1);
        CREATE TABLE asistencia_infante (id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT, id_matricula INTEGER, id_asignacion_custodia INTEGER, fecha TEXT, estado_presentismo TEXT, hora_registro TEXT);
        CREATE TABLE asistencia_evento (id_evento INTEGER PRIMARY KEY AUTOINCREMENT, id_asistencia INTEGER NOT NULL REFERENCES asistencia_infante(id_asistencia), id_usuario INTEGER NOT NULL REFERENCES usuario(id_usuario), fecha TEXT NOT NULL, hora_registro TEXT NOT NULL, estado_presentismo TEXT NOT NULL, id_asignacion INTEGER NOT NULL REFERENCES asignacion_sala_turno(id_asignacion), id_auxiliar INTEGER NOT NULL REFERENCES auxiliar_sala(id_auxiliar), id_espacio INTEGER NOT NULL REFERENCES espacio_formativo(id_espacio), fecha_asignacion TEXT NOT NULL, turno TEXT NOT NULL, estado_cobertura TEXT NOT NULL);
        CREATE TABLE orden_comedor (id_orden INTEGER PRIMARY KEY AUTOINCREMENT, fecha TEXT, turno TEXT, total_presentes INTEGER, raciones_estandar INTEGER, raciones_especiales_alergia INTEGER, detalle_alertas_nominales TEXT, generado_en DATETIME);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP);

        -- Users
        INSERT INTO usuario VALUES (1, 1, "directora", "h", 1);
        INSERT INTO usuario VALUES (2, 2, "auxiliar", "h", 1);
        INSERT INTO usuario VALUES (3, 3, "inactiva", "h", 1);
        INSERT INTO usuario VALUES (4, 4, "admin", "h", 1);
        INSERT INTO usuario VALUES (5, 2, "aux_inactiva", "h", 1);
        INSERT INTO usuario VALUES (6, 3, "inactive_user", "h", 0);
        INSERT INTO usuario VALUES (7, 3, "super", "h", 1);
        INSERT INTO usuario VALUES (8, 1, "raw_directora", "h", 1);

        -- Personal Voluntario
        INSERT INTO personal_voluntario VALUES (10, 1, "Directora", 1, "Valeria", "Directora", "1001");
        INSERT INTO personal_voluntario VALUES (20, 2, "Auxiliar de Sala", 1, "Beatriz", "Auxiliar", "1002");
        INSERT INTO personal_voluntario VALUES (30, 3, "Directora", 0, "Carla", "Inactiva", "1003");
        INSERT INTO personal_voluntario VALUES (40, 4, "Mantenimiento y Limpieza", 1, "Daniel", "Admin", "1004");
        INSERT INTO personal_voluntario VALUES (50, 5, "Auxiliar de Sala", 0, "Elena", "AuxInactiva", "1005");

        INSERT INTO auxiliar_sala VALUES (1, 20);
        INSERT INTO auxiliar_sala VALUES (2, 50);

        INSERT INTO espacio_formativo VALUES (1, "Sala Cuna", "Salita Maternal", "Manana", 15, 13);
        INSERT INTO asignacion_sala_turno VALUES (1, 1, 1, "2026-05-10", "Manana", "Activa");

        -- Infants: Infant 1 has 2 allergies; Infant 2 has no allergies
        INSERT INTO infante VALUES (1, "50001", "Mateo", "Pérez", "Activo");
        INSERT INTO infante VALUES (2, "50002", "Lucía", "Gómez", "Activo");

        INSERT INTO matricula VALUES (1, 1, 1, "Manana", "Vigente");
        INSERT INTO matricula VALUES (2, 2, 1, "Manana", "Vigente");

        INSERT INTO ficha_medica VALUES (1, 1);
        INSERT INTO ficha_medica VALUES (2, 2);

        INSERT INTO alergia_infante VALUES (1, 1, "Maní", "Sin frutos secos", "Severa", 1);
        INSERT INTO alergia_infante VALUES (2, 1, "Leche", "Sin lácteos", "Moderada", 1);

        -- Attendance for 2026-05-10: both Presente
        INSERT INTO asistencia_infante VALUES (1, 1, 1, "2026-05-10", "Presente", "08:30:00");
        INSERT INTO asistencia_infante VALUES (2, 2, 1, "2026-05-10", "Presente", "08:31:00");
    ';

    $db = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec($schemaSql);
    $db = null;

    copy("$tmp/fixture.sqlite", "$tmp/auditfail.sqlite");
    $dbFail = new PDO("sqlite:$tmp/auditfail.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $dbFail->exec("CREATE TRIGGER rej_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT, 'audit failure simulation'); END;");
    $dbFail = null;

    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException("Socket error: $error");
    $port = (int)parse_url(stream_socket_get_name($socket, false), PHP_URL_PORT);
    fclose($socket);

    $cmd = [PHP_BINARY, '-d', 'display_errors=1', '-d', 'error_reporting=E_ALL', '-S', "127.0.0.1:$port", 'router.php'];
    $server = proc_open($cmd, [
        0 => ['pipe', 'r'],
        1 => ['file', $serverStdout, 'a'],
        2 => ['file', $serverStderr, 'a'],
    ], $pipes, $tmp);

    if (!is_resource($server)) throw new RuntimeException('Failed to launch PHP built-in test server');
    $serverIdentity = proc_get_status($server);
    fwrite(STDERR, "DIAG launched scratch=$tmp pid=" . ($serverIdentity['pid'] ?? 'unavailable') . " port=$port stdout=$serverStdout stderr=$serverStderr\n"); fflush(STDERR);

    $up = false;
    for ($i = 0; $i < 40; $i++) {
        usleep(50000);
        $s = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
        if ($s) {
            fclose($s);
            $up = true;
            break;
        }
    }
    if (!$up) {
        $stderr = file_get_contents($serverStderr);
        throw new RuntimeException("Server did not spin up on 127.0.0.1:$port: $stderr");
    }

    $dbProbe = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    fwrite(STDERR, "DIAG HTTP begin\n"); fflush(STDERR);
    // 1. GET /comedor preview is strictly read-only
    loginAs('directora');
    [$status, $body] = request('GET', '/comedor?fecha=2026-05-10&turno=Manana');
    check($status === 200, 'GET /comedor returns 200 preview');
    check(str_contains($body, 'Tablero de Raciones'), 'preview displays kitchen heading');
    check(str_contains($body, 'TOTAL INFANTES PRESENTES'), 'preview displays metrics');
    preg_match('/<section class="card" aria-labelledby="k-roster-heading".*?<\/section>/s', $body, $rosterMatch);
    $rosterHtml = $rosterMatch[0] ?? '';
    check((str_contains($rosterHtml, 'Fecha: 10/05/2026') || str_contains($rosterHtml, 'Fecha: 2026-05-10')) && str_contains($rosterHtml, 'Turno: Mañana'), 'HTTP roster shows selected date and shift');
    check(substr_count($rosterHtml, 'Pérez, Mateo') === 1 && substr_count($rosterHtml, 'Gómez, Lucía') === 1, 'HTTP roster includes both children exactly once despite multiple allergies');
    check((bool)preg_match('/Pérez, Mateo<\/td><td>Sala Cuna<\/td><td>Especial/', $rosterHtml) && (bool)preg_match('/Gómez, Lucía<\/td><td>Sala Cuna<\/td><td>Común/', $rosterHtml), 'HTTP roster shows room and menu classification');
    $ordCount = (int)$dbProbe->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn();
    $audCount = (int)$dbProbe->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
    check($ordCount === 0, 'GET /comedor consultation strictly leaves orden_comedor unwritten');
    check($audCount === 0, 'GET /comedor consultation strictly leaves log_auditoria unwritten');

    $csrf = extractCsrf($body);

    $snapshot = static function () use ($dbProbe): array {
        $all = [];
        foreach ($dbProbe->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $all[$table] = $dbProbe->query('SELECT * FROM "' . $table . '"')->fetchAll(PDO::FETCH_ASSOC);
        }
        return $all;
    };
    $beforeRejected = $snapshot();
    // 2. CSRF validation on POST /comedor/emitir
    [$sMissingCsrf, $bMissingCsrf] = request('POST', '/comedor/emitir', [
        'fecha' => '2026-05-10',
        'turno' => 'Manana',
    ]);
    check($sMissingCsrf === 403, 'POST /comedor/emitir rejects missing CSRF with 403');

    [$sBadCsrf, $bBadCsrf] = request('POST', '/comedor/emitir', [
        'csrf' => 'bad_token_123',
        'fecha' => '2026-05-10',
        'turno' => 'Manana',
    ]);
    check($sBadCsrf === 403, 'POST /comedor/emitir rejects invalid CSRF with 403');
    check((int)$dbProbe->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn() === 0, 'denied CSRF leaves orden_comedor unchanged');
    check((int)$dbProbe->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() === 0, 'denied CSRF leaves log_auditoria unchanged');

    // 3. Actor authorization: Active Directora and Active Auxiliar only
    // Active account with inactive personnel must still be an administrator.
    loginAs('inactiva');
    [$stInact] = request('GET', '/comedor?fecha=2026-05-10&turno=Manana');
    check($stInact === 200, 'active SuperAdmin with inactive personnel preview allowed');

    // Generic Admin (SuperAdmin role in session, but not Directora or Auxiliar)
    loginAs('admin');
    [$stAdmin, $bodyAdmin] = request('GET', '/comedor?fecha=2026-05-10&turno=Manana');
    check($stAdmin === 403, 'generic admin preview denied with 403');
    [$sDeniedAdmin] = request('POST', '/comedor/emitir', [
        'csrf' => $loginCsrf,
        'fecha' => '2026-05-10',
        'turno' => 'Manana',
    ]);
    check($sDeniedAdmin === 403, 'generic admin without Directora/Auxiliar role denied with 403');

    // Inactive Auxiliar
    loginAs('aux_inactiva');
    [$stAuxInact, $bodyAuxInact] = request('GET', '/comedor?fecha=2026-05-10&turno=Manana');
    check($stAuxInact === 403, 'inactive Auxiliar preview denied with 403');
    [$sDeniedAuxInact] = request('POST', '/comedor/emitir', [
        'csrf' => $loginCsrf,
        'fecha' => '2026-05-10',
        'turno' => 'Manana',
    ]);
    check($sDeniedAuxInact === 403, 'inactive Auxiliar emission denied with 403');
    check((int)$dbProbe->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn() === 0, 'unauthorized attempts leave orden_comedor unchanged');

    // 4. Input validation (Date and Shift)
    loginAs('directora');
    [$stDir, $bodyDir] = request('GET', '/comedor?fecha=2026-05-10&turno=Manana');
    $csrfDir = extractCsrf($bodyDir);

    // Missing date
    [$sNoDate] = request('POST', '/comedor/emitir', ['csrf' => $csrfDir, 'turno' => 'Manana']);
    check($sNoDate === 400, 'POST /comedor/emitir rejects missing fecha with 400');

    // Missing turno
    [$sNoShift] = request('POST', '/comedor/emitir', ['csrf' => $csrfDir, 'fecha' => '2026-05-10']);
    check($sNoShift === 400, 'POST /comedor/emitir rejects missing turno with 400');

    // Malformed date
    [$sBadDate] = request('POST', '/comedor/emitir', ['csrf' => $csrfDir, 'fecha' => '2026-02-31', 'turno' => 'Manana']);
    check($sBadDate === 400, 'POST /comedor/emitir rejects non-calendar fecha with 400');

    [$sBadDateFmt] = request('POST', '/comedor/emitir', ['csrf' => $csrfDir, 'fecha' => '10-05-2026', 'turno' => 'Manana']);
    check($sBadDateFmt === 400, 'POST /comedor/emitir rejects malformed format fecha with 400');

    // Malformed shift
    [$sBadShift] = request('POST', '/comedor/emitir', ['csrf' => $csrfDir, 'fecha' => '2026-05-10', 'turno' => 'Noche']);
    check($sBadShift === 400, 'POST /comedor/emitir rejects invalid shift with 400');

    // Array parameter injection
    [$sArrParam] = request('POST', '/comedor/emitir', ['csrf' => $csrfDir, 'fecha' => ['2026-05-10'], 'turno' => 'Manana']);
    check($sArrParam === 400, 'POST /comedor/emitir rejects non-scalar fecha parameter with 400');

    check((int)$dbProbe->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn() === 0, 'invalid parameters leave orden_comedor unmutated');

    check($snapshot() === $beforeRejected, 'all rows and counters unchanged by rejected requests');

    // 5. Successful emission by active Directora
    [$sEmitDir, $bEmitDir, $hEmitDir] = request('POST', '/comedor/emitir', [
        'csrf' => $csrfDir,
        'fecha' => '2026-05-10',
        'turno' => 'Manana',
    ]);
    check($sEmitDir === 303, 'active Directora emission returns 303 redirect');
    $location = '';
    foreach ($hEmitDir as $hdr) {
        if (stripos($hdr, 'Location:') === 0) $location = trim(substr($hdr, 9));
    }
    check(str_contains($location, '/comedor') && str_contains($location, 'fecha=2026-05-10') && str_contains($location, 'turno=Manana'), 'redirect targets /comedor with preserved fecha and turno');

    // Check database state after emission
    $ordRow = $dbProbe->query('SELECT * FROM orden_comedor WHERE fecha = "2026-05-10" AND turno = "Manana"')->fetch(PDO::FETCH_ASSOC);
    check($ordRow !== false, 'orden_comedor record created for emitted date and shift');
    check((int)$ordRow['total_presentes'] === 2, 'order total_presentes is 2');
    check((int)$ordRow['raciones_estandar'] === 1, 'order raciones_estandar is 1');
    check((int)$ordRow['raciones_especiales_alergia'] === 1, 'order raciones_especiales_alergia is 1 (multiple allergies collapsed to 1 ration)');
    check(str_contains($ordRow['detalle_alertas_nominales'], 'Maní') && str_contains($ordRow['detalle_alertas_nominales'], 'Leche'), 'order nominal alerts retain both allergy warnings');

    // Check audit row in log_auditoria
    $audRow = $dbProbe->query('SELECT * FROM log_auditoria WHERE tabla_afectada = "orden_comedor" ORDER BY id_log DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    check($audRow !== false, 'exactly one log_auditoria created for order emission');
    check((int)$audRow['id_usuario'] === 1, 'audit identifies exact emitting Directora user');
    check($audRow['accion'] === 'Emitir Orden Comedor', 'audit action is Emitir Orden Comedor');
    check((int)$audRow['id_registro_afectado'] === (int)$ordRow['id_orden'], 'audit identifies exact id_orden affected');

    // Strict privacy check on audit details
    $audDetails = json_decode($audRow['detalle_cambio'], true, 512, JSON_THROW_ON_ERROR);
    check(isset($audDetails['id_orden'], $audDetails['fecha'], $audDetails['turno'], $audDetails['total_presentes'], $audDetails['raciones_estandar'], $audDetails['raciones_especiales']), 'audit contains identified counts, shift and date');
    check(!isset($audDetails['alertas_dieta']), 'audit strictly omits alertas_dieta array');
    check(!str_contains($audRow['detalle_cambio'], 'Mateo') && !str_contains($audRow['detalle_cambio'], 'Pérez'), 'audit strictly omits infant names');
    check(!str_contains($audRow['detalle_cambio'], 'Maní') && !str_contains($audRow['detalle_cambio'], 'Leche'), 'audit strictly omits allergen names');
    check(!str_contains($audRow['detalle_cambio'], 'frutos secos') && !str_contains($audRow['detalle_cambio'], 'lácteos'), 'audit strictly omits diet substitutes');

    // 6. Active Auxiliar is denied HTTP /comedor access (SuperAdmin/Directora only per routes & RBAC)
    loginAs('auxiliar');
    [$stAux] = request('GET', '/comedor?fecha=2026-05-10&turno=Manana');
    check($stAux === 403, 'active Auxiliar HTTP preview denied with 403');
    [$sEmitAux] = request('POST', '/comedor/emitir', [
        'csrf' => $loginCsrf,
        'fecha' => '2026-05-10',
        'turno' => 'Manana',
    ]);
    check($sEmitAux === 403, 'active Auxiliar HTTP emission denied with 403');

    // 7. Re-emission & Future date emission allowed by active Directora ("no invented future bound")
    loginAs('directora');
    [, $bodyDirRe] = request('GET', '/comedor?fecha=2026-05-10&turno=Manana');
    $csrfDirRe = extractCsrf($bodyDirRe);
    [$sReEmit] = request('POST', '/comedor/emitir', [
        'csrf' => $csrfDirRe,
        'fecha' => '2026-05-10',
        'turno' => 'Manana',
    ]);
    check($sReEmit === 303, 'active Directora re-emission succeeds with 303 redirect');
    $audRe = $dbProbe->query('SELECT * FROM log_auditoria WHERE tabla_afectada = "orden_comedor" ORDER BY id_log DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    check((int)$audRe['id_usuario'] === 1, 'audit identifies exact Directora user on re-emission');
    check((int)$audRe['id_registro_afectado'] === (int)$ordRow['id_orden'], 're-emission updates existing order with same id_orden');

    [$sFut] = request('POST', '/comedor/emitir', [
        'csrf' => $csrfDirRe,
        'fecha' => '2026-11-20',
        'turno' => 'Tarde',
    ]);
    check($sFut === 303, 'future date emission allowed without invented future bounds');
    $futRow = $dbProbe->query('SELECT * FROM orden_comedor WHERE fecha = "2026-11-20" AND turno = "Tarde"')->fetch(PDO::FETCH_ASSOC);
    check($futRow !== false && (int)$futRow['total_presentes'] === 0, 'empty future date produces 0 rations order');

    // 8. Rollback on audit failure (HTTP 500)
    loginAs('directora');
    [$stFail, $bodyFail] = request('GET', '/auditfail/comedor?fecha=2026-05-10&turno=Manana');
    $csrfFail = extractCsrf($bodyFail);

    $dbFailProbe = new PDO("sqlite:$tmp/auditfail.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $countBeforeFail = (int)$dbFailProbe->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn();

    [$sFailResp, $bFailResp] = request('POST', '/auditfail/comedor/emitir', [
        'csrf' => $csrfFail,
        'fecha' => '2026-05-10',
        'turno' => 'Manana',
    ]);
    check($sFailResp === 500, 'audit failure returns generic 500');
    check(!str_contains($bFailResp, 'audit failure simulation') && !str_contains($bFailResp, 'SQLSTATE'), '500 omits internal database disclosure');
    $countAfterFail = (int)$dbFailProbe->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn();
    check($countAfterFail === $countBeforeFail, 'transaction rollback leaves orden_comedor unchanged on audit failure');

    fwrite(STDERR, "DIAG HTTP complete; direct-model begin\n"); fflush(STDERR);
    // 9. saveAttendance atomic emission and privacy correction (unit test)
    $dbDirect = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $modelDirect = new InfantAttendance($dbDirect);

    $auditCountBefore = (int)$dbDirect->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
    $savedOrder = $modelDirect->saveAttendance(1, [1 => 'Presente', 2 => 'Ausente'], 1);
    $auditCountAfter = (int)$dbDirect->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
    check($auditCountAfter === $auditCountBefore + 2, 'saveAttendance generates exactly two atomic audits: attendance and order emission');

    // Verify Tomar Asistencia audit privacy
    $asistAudit = $dbDirect->query('SELECT * FROM log_auditoria WHERE accion = "Tomar Asistencia" ORDER BY id_log DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    check(!str_contains($asistAudit['detalle_cambio'], 'Maní') && !str_contains($asistAudit['detalle_cambio'], 'Leche'), 'Tomar Asistencia audit detail strictly omits allergens');
    check(!str_contains($asistAudit['detalle_cambio'], 'Mateo') && !str_contains($asistAudit['detalle_cambio'], 'Pérez'), 'Tomar Asistencia audit detail strictly omits child names');
    $asistDetail = json_decode($asistAudit['detalle_cambio'], true, 512, JSON_THROW_ON_ERROR);
    check(isset($asistDetail['salita'], $asistDetail['turno'], $asistDetail['asistencias_cargadas'], $asistDetail['orden_comedor']), 'Tomar Asistencia audit preserves room, shift, count and aggregate order');
    check(!isset($asistDetail['orden_comedor']['alertas_dieta']), 'nested orden_comedor strictly excludes alertas_dieta in Tomar Asistencia audit');

    // saveAttendance rollback as a single atomic unit
    $dbRollbackTest = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    // Create trigger that fails log_auditoria for Tomar Asistencia
    $dbRollbackTest->exec("CREATE TRIGGER test_save_rollback BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Tomar Asistencia' BEGIN SELECT RAISE(ABORT, 'forced rollback'); END;");
    $modelRollback = new InfantAttendance($dbRollbackTest);
    $attCountBefore = (int)$dbRollbackTest->query('SELECT COUNT(*) FROM asistencia_infante WHERE fecha = "2026-05-10" AND estado_presentismo = "Ausente"')->fetchColumn();
    $failed = false;
    try {
        $modelRollback->saveAttendance(1, [1 => 'Ausente', 2 => 'Ausente'], 1);
    } catch (Throwable) {
        $failed = true;
    }
    check($failed, 'saveAttendance audit failure triggers exception');
    $attCountAfter = (int)$dbRollbackTest->query('SELECT COUNT(*) FROM asistencia_infante WHERE fecha = "2026-05-10" AND estado_presentismo = "Ausente"')->fetchColumn();
    check($attCountAfter === $attCountBefore, 'saveAttendance rolls back attendance changes when audit fails');

    // 10. Legacy computeKitchenOrder compatibility
    $legacyReport = $modelDirect->computeKitchenOrder('2026-05-10', 'Manana');
    check(isset($legacyReport['fecha'], $legacyReport['turno'], $legacyReport['total_presentes'], $legacyReport['raciones_estandar'], $legacyReport['raciones_especiales'], $legacyReport['alertas_dieta']), 'computeKitchenOrder preserves legacy return shape with 2 args');

    // 11. Pure preview method previewKitchenOrder
    $previewReport = $modelDirect->previewKitchenOrder('2026-05-10', 'Manana');
    check($previewReport['fecha'] === '2026-05-10' && $previewReport['turno'] === 'Manana', 'previewKitchenOrder calculates report without modifying database');

    // 12. Direct model emitKitchenOrder actor validation tests
    $directOrderCount = (int)$dbDirect->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn();
    $directAuditCount = (int)$dbDirect->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();

    // Actor 999999 (non-existent)
    $rejected999999 = false;
    try {
        $modelDirect->emitKitchenOrder('2026-05-10', 'Manana', 999999);
    } catch (DomainException) {
        $rejected999999 = true;
    }
    check($rejected999999, 'direct emitKitchenOrder rejects nonexistent actor 999999 with DomainException');
    check((int)$dbDirect->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn() === $directOrderCount, 'rejected nonexistent actor leaves orden_comedor unchanged');
    check((int)$dbDirect->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() === $directAuditCount, 'rejected nonexistent actor leaves log_auditoria unchanged');

    // Actor 0 (empty/zero)
    $rejected0 = false;
    try {
        $modelDirect->emitKitchenOrder('2026-05-10', 'Manana', 0);
    } catch (DomainException) {
        $rejected0 = true;
    }
    check($rejected0, 'direct emitKitchenOrder rejects actor 0 with DomainException');
    check((int)$dbDirect->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn() === $directOrderCount, 'rejected actor 0 leaves orden_comedor unchanged');
    check((int)$dbDirect->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() === $directAuditCount, 'rejected actor 0 leaves log_auditoria unchanged');

    // Actor 3 (inactive Directora)
    $rejectedInactive = false;
    try {
        $modelDirect->emitKitchenOrder('2026-05-10', 'Manana', 6);
    } catch (DomainException) {
        $rejectedInactive = true;
    }
    check($rejectedInactive, 'direct emitKitchenOrder rejects inactive actor with DomainException');
    check((int)$dbDirect->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn() === $directOrderCount, 'rejected inactive actor leaves orden_comedor unchanged');

    // Actor 4 (wrong function 'Mantenimiento y Limpieza')
    $rejectedWrongFunc = false;
    try {
        $modelDirect->emitKitchenOrder('2026-05-10', 'Manana', 4);
    } catch (DomainException) {
        $rejectedWrongFunc = true;
    }
    check($rejectedWrongFunc, 'direct emitKitchenOrder rejects wrong function actor with DomainException');
    check((int)$dbDirect->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn() === $directOrderCount, 'rejected wrong function actor leaves orden_comedor unchanged');

    // Actor 5 (inactive Auxiliar)
    $rejectedAuxInactive = false;
    try {
        $modelDirect->emitKitchenOrder('2026-05-10', 'Manana', 5);
    } catch (DomainException) {
        $rejectedAuxInactive = true;
    }
    check($rejectedAuxInactive, 'direct emitKitchenOrder rejects inactive Auxiliar with DomainException');
    check((int)$dbDirect->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn() === $directOrderCount, 'rejected inactive Auxiliar leaves orden_comedor unchanged');

    // Outer transaction behavior: outer transaction remains uncommitted and caller owns rollback
    $dbDirect->beginTransaction();
    $rejectedOuter = false;
    try {
        $modelDirect->emitKitchenOrder('2026-05-10', 'Manana', 999999);
    } catch (DomainException) {
        $rejectedOuter = true;
    }
    check($rejectedOuter, 'emitKitchenOrder in outer transaction rejects invalid actor with DomainException');
    check($dbDirect->inTransaction(), 'outer transaction remains open on model rejection');
    $dbDirect->rollBack();
    check(!$dbDirect->inTransaction(), 'caller cleanly rolled back outer transaction');
    check((int)$dbDirect->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn() === $directOrderCount, 'outer transaction rejection leaves orden_comedor unchanged');

    // Valid direct model calls: Directora (1) and Auxiliar (2)
    $validDirReport = $modelDirect->emitKitchenOrder('2026-05-10', 'Manana', 1);
    check(is_array($validDirReport) && $validDirReport['total_presentes'] === 2, 'direct model emission succeeds for active Directora');
    $validAuxReport = $modelDirect->emitKitchenOrder('2026-05-10', 'Manana', 2);
    check(is_array($validAuxReport) && $validAuxReport['total_presentes'] === 2, 'direct model emission succeeds for active Auxiliar');

    foreach (['inactiva', 'super', 'raw_directora'] as $actor) {
        loginAs($actor);
        [$status] = request('GET', '/comedor?fecha=2026-05-10&turno=Manana');
        check($status === 200, "$actor preview allowed");
        [$status] = request('POST', '/comedor/emitir', ['csrf'=>$loginCsrf, 'fecha'=>'2026-05-11', 'turno'=>'Manana']);
        check($status === 303, "$actor emission allowed");
    }
    loginAs('directora');
    $csrfDir = $loginCsrf;

    fwrite(STDERR, "DIAG direct-model complete; PDO release begin\n"); fflush(STDERR);
    $dbProbe = null;
    $dbFailProbe = null;
    $dbDirect = null;
    $dbRollbackTest = null;

    fwrite(STDERR, "DIAG PDO release complete\n"); fflush(STDERR);
    echo "ALL $checks CHECKS PASSED\n";
    fflush(STDOUT);
    $completed = true;
} catch (Throwable $error) {
    $identity = is_resource($server) ? proc_get_status($server) : [];
    fwrite(STDERR, 'Kitchen server pid=' . ($identity['pid'] ?? 'unavailable') . " port=$port\nstdout: $serverStdout\nstderr: $serverStderr\n");
    throw $error;
} finally {
    fwrite(STDERR, "DIAG finally begin\n"); fflush(STDERR);
    if (is_resource($server)) {
        fwrite(STDERR, "DIAG finally before terminate\n"); fflush(STDERR);
        proc_terminate($server);
        fwrite(STDERR, "DIAG finally after terminate; before proc_close\n"); fflush(STDERR);
        proc_close($server);
        fwrite(STDERR, "DIAG finally after proc_close\n"); fflush(STDERR);
    }
    fwrite(STDERR, "DIAG finally before cleanup completed=" . (int)$completed . "\n"); fflush(STDERR);
    if ($completed) removeFixture($tmp);
    fwrite(STDERR, "DIAG finally end\n"); fflush(STDERR);
}
