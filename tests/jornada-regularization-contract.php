<?php
declare(strict_types=1);

// CU15 isolated contract for explicit Regularizada/Anulada behavior and linked alerts.
// No live bootstrap, configuration, credentials or database.
// No bootstrap execution, configuration, credentials, live database or browser requests.
$root = dirname(__DIR__);
function fixturePathKey(string $path): string {
    return PHP_OS_FAMILY === 'Windows' ? strtolower(str_replace('\\', '/', $path)) : $path;
}
if (getenv('SGIEL_JORNADA_CHILD') === '1') {
    define('BASE_PATH', '');
    $dir = (string)getenv('SGIEL_JORNADA_DIR');
    $ownedRoot = (string)getenv('SGIEL_JORNADA_ROOT');
    $fixtureName = (string)getenv('SGIEL_JORNADA_NAME');
    $nonce = (string)getenv('SGIEL_JORNADA_NONCE');
    $canonicalRoot = $ownedRoot === '' ? false : realpath($ownedRoot);
    $canonicalDir = $dir === '' ? false : realpath($dir);
    if ($canonicalRoot === false || $canonicalDir === false || !is_dir($canonicalRoot) || !is_dir($canonicalDir)
        || preg_match('/^sgiel-jornada-[a-f0-9]{16}$/D', $fixtureName) !== 1
        || preg_match('/^[a-f0-9]{64}$/D', $nonce) !== 1
        || fixturePathKey($ownedRoot) !== fixturePathKey($canonicalRoot)
        || fixturePathKey($dir) !== fixturePathKey($canonicalDir)
        || fixturePathKey(dirname($canonicalDir)) !== fixturePathKey($canonicalRoot)
        || basename($canonicalDir) !== $fixtureName) throw new RuntimeException('Isolated fixture required.');
    $dir = $canonicalDir;
    $session = json_decode(file_get_contents($dir . '/session.json'), true, 512, JSON_THROW_ON_ERROR);
    $ownership = $session['_jornada_fixture'] ?? null;
    // Cooperative parent ownership, not a hostile same-user sandbox.
    if (!is_array($ownership) || ($ownership['root'] ?? null) !== fixturePathKey($canonicalRoot)
        || ($ownership['dir'] ?? null) !== fixturePathKey($canonicalDir) || ($ownership['name'] ?? null) !== $fixtureName
        || !is_string($ownership['nonce'] ?? null) || !hash_equals($nonce, $ownership['nonce'])) throw new RuntimeException('Fixture ownership mismatch.');
    require_once $root . '/vendor/autoload.php';
    require_once $root . '/models/Usuario.php';
    require_once $root . '/models/KioskAttendance.php';
    require_once $root . '/middleware/AuthMiddleware.php';
    require_once $root . '/controllers/JornadaController.php';
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    final class Database {
        public static function getConexion(): PDO { return $GLOBALS['db']; }
    }
    // Extract the REAL helpers only; never execute bootstrap includes/configuration.
    $source = file_get_contents($root . '/config/bootstrap.php');
    $start = strpos($source, 'function escape(');
    $end = strpos($source, 'function renderPdf(');
    if ($start === false || $end === false) throw new RuntimeException('Helper boundary missing.');
    eval(substr($source, $start, $end - $start));
    $_SESSION = $session;
    register_shutdown_function(static function () use ($dir): void {
        file_put_contents($dir . '/session.json', json_encode($_SESSION, JSON_THROW_ON_ERROR));
    });
    $routes = require $root . '/config/routes.php';
    [$action, $roles] = $routes[parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)][$_SERVER['REQUEST_METHOD']];
    $user = (new AuthMiddleware(new Usuario($db)))->requireUser($roles);
    $controller = new JornadaController(new KioskAttendance($db));
    try {
        if ($action === 'jornadasRegularize') $controller->regularize($user);
        elseif ($action === 'jornadasInconclusas') $controller->list($user);
        else throw new RuntimeException('Unsupported diagnostic action.');
    } catch (PDOException $error) {
        // Observe actual model rollback; this boundary MUST NOT perform rollback itself.
        file_put_contents($dir . '/exception.json', json_encode([
            'class' => get_class($error), 'message' => $error->getMessage(), 'in_transaction' => $db->inTransaction(),
        ], JSON_THROW_ON_ERROR));
        http_response_code(500);
        echo 'Diagnostic boundary: uncaught PDOException.';
    }
    exit;
}

$checks = $failures = 0;
function check(bool $ok, string $label): void {
    $GLOBALS['checks']++;
    if (!$ok) $GLOBALS['failures']++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
function snapshot(PDO $db): array {
    $state = [];
    foreach (['rol', 'usuario', 'personal_voluntario', 'jornada', 'alerta_sistema', 'log_auditoria', 'sqlite_sequence'] as $table) {
        $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
function sessionState(): array {
    return json_decode(file_get_contents($GLOBALS['dir'] . '/session.json'), true, 512, JSON_THROW_ON_ERROR);
}
function saveSession(array $session): void {
    file_put_contents($GLOBALS['dir'] . '/session.json', json_encode($session, JSON_THROW_ON_ERROR));
}
function request(string $method, string $uri, array $data = []): array {
    global $dir, $ownedRoot, $fixtureName, $nonce, $root;
    $cgiName = 'php-cgi' . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
    $cgi = null;
    foreach (array_merge([dirname(PHP_BINARY)], explode(PATH_SEPARATOR, (string)getenv('PATH'))) as $directory) {
        $directory = trim($directory, " \t\n\r\0\x0B\"");
        if ($directory === '') continue;
        $candidate = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $cgiName;
        if (is_file($candidate) && is_executable($candidate)) { $cgi = realpath($candidate); break; }
    }
    if ($cgi === null || $cgi === false) throw new RuntimeException('php-cgi unavailable.');
    $body = $method === 'POST' ? http_build_query($data) : '';
    $env = [
        'SGIEL_JORNADA_CHILD' => '1', 'SGIEL_JORNADA_DIR' => $dir,
        'SGIEL_JORNADA_ROOT' => $ownedRoot, 'SGIEL_JORNADA_NAME' => $fixtureName, 'SGIEL_JORNADA_NONCE' => $nonce,
        'REDIRECT_STATUS' => '1', 'GATEWAY_INTERFACE' => 'CGI/1.1',
        'SCRIPT_FILENAME' => __FILE__, 'SCRIPT_NAME' => '/jornada-regularization-contract.php',
        'REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri, 'QUERY_STRING' => '',
        'CONTENT_TYPE' => 'application/x-www-form-urlencoded', 'CONTENT_LENGTH' => (string)strlen($body),
        'SERVER_PROTOCOL' => 'HTTP/1.1', 'SERVER_NAME' => 'fixture.invalid', 'SERVER_PORT' => '80',
        'REMOTE_ADDR' => '127.0.0.1', 'SystemRoot' => (string)getenv('SystemRoot'),
    ];
    $process = proc_open([$cgi, '-d', 'display_errors=stderr', '-d', 'log_errors=0'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env);
    if (!is_resource($process)) throw new RuntimeException('CGI could not start.');
    fwrite($pipes[0], $body); fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exit = proc_close($process);
    check($exit === 0 && $stderr === '', $method . ' ' . $uri . ' CGI exit=0 and exact empty stderr');
    if (!preg_match('/\r?\n\r?\n/', $output, $separator, PREG_OFFSET_CAPTURE)) throw new RuntimeException('Missing CGI headers; exit=' . $exit . '; stderr=' . $stderr);
    $headers = substr($output, 0, $separator[0][1]);
    $html = substr($output, $separator[0][1] + strlen($separator[0][0]));
    $status = preg_match('/^Status: (\d+)/mi', $headers, $m) ? (int)$m[1] : 200;
    $location = preg_match('/^Location: ([^\r\n]+)/mi', $headers, $m) ? $m[1] : '';
    return [$status, $location, $html];
}
function rejected(PDO $db, string $label, array $data, string $error, bool $redirect = true, int $status = 303): void {
    $before = snapshot($db); $session = sessionState();
    $expected = $session;
    if ($redirect) $expected['jornada_error'] = $error;
    check(request('POST', '/jornadas/regularizar', $data) === [$status, $redirect ? '/jornadas/inconclusas' : '', $redirect ? '' : $error], $label . ': exact status, redirect and body');
    check(snapshot($db) === $before && sessionState() === $expected, $label . ': rows/audit/counters unchanged; exact session effect');
}
function success(PDO $db, array $post, ?string $exitTime, float $hours, int $actor, string $label): void {
    $before = snapshot($db); $session = sessionState();
    $id = (int)$post['id_jornada']; $index = $id - 1;
    check(request('POST', '/jornadas/regularizar', $post) === [303, '/jornadas/inconclusas', ''], $label . ': exact 303, redirect and empty body');
    $expectedSession = $session; $expectedSession['jornada_success'] = 'Jornada regularizada correctamente.';
    check(sessionState() === $expectedSession, $label . ': exact success flash/session');
    $after = snapshot($db); $expected = $before;
    $estado = $exitTime === null ? 'Anulada' : 'Regularizada';
    $expected['jornada'][$index] = array_replace($before['jornada'][$index], [
        'hora_salida' => $exitTime, 'horas_trabajadas' => $hours, 'estado_jornada' => $estado, 'justificacion_directora' => trim($post['justificacion']),
    ]);
    // SQLite NUMERIC returns integral hours as int, fractional hours as float.
    if (floor($hours) === $hours) $expected['jornada'][$index]['horas_trabajadas'] = (int)$hours;
    $audit = $after['log_auditoria'][count($before['log_auditoria'])] ?? [];
    $detail = isset($audit['detalle_cambio']) ? json_decode($audit['detalle_cambio'], true, 512, JSON_THROW_ON_ERROR) : null;
    $old = $before['jornada'][$index];
    check(count($after['log_auditoria']) === count($before['log_auditoria']) + 1
        && ($audit['id_usuario'] ?? null) === $actor && ($audit['accion'] ?? '') === 'Regularizar Jornada'
        && ($audit['tabla_afectada'] ?? '') === 'jornada' && ($audit['id_registro_afectado'] ?? null) === $id
        && ($audit['ip_origen'] ?? '') === '127.0.0.1' && is_array($detail)
        && $detail === ['id_voluntario' => $old['id_voluntario'], 'fecha' => $old['fecha'], 'hora_entrada' => $old['hora_entrada'],
            'hora_salida' => $exitTime, 'horas_computadas' => json_decode(json_encode($hours)), 'justificacion' => trim($post['justificacion'])],
        $label . ': one exact audit actor/target/IP and entry/exit/hours/justification payload');
    $expected['log_auditoria'] = $after['log_auditoria'];
    foreach ($expected['sqlite_sequence'] as &$sequence) if ($sequence['name'] === 'log_auditoria') $sequence['seq']++;
    unset($sequence);
    $expectedAlerts = $before['alerta_sistema'];
    foreach ($expectedAlerts as &$alert) {
        if (($alert['id_jornada'] ?? null) === $id) $alert['leida'] = 1;
    }
    unset($alert);
    $expected['alerta_sistema'] = $expectedAlerts;
    check($after === $expected, $label . ': exact before/after target transition; unrelated rows and all other counters conserved');
    check($after['alerta_sistema'] === $expectedAlerts, $label . ': linked Jornada Inconclusa alert is atomically closed');
}

$fixtureName = 'sgiel-jornada-' . bin2hex(random_bytes(8));
$nonce = bin2hex(random_bytes(32));
$dir = sys_get_temp_dir() . '/' . $fixtureName;
$db = null; $created = false;
try {
    if (!mkdir($dir, 0700)) throw new RuntimeException('Fixture directory unavailable.');
    $created = true;
    $ownedRoot = realpath(sys_get_temp_dir()); $canonicalDir = realpath($dir);
    if ($ownedRoot === false || $canonicalDir === false || fixturePathKey(dirname($canonicalDir)) !== fixturePathKey($ownedRoot)
        || basename($canonicalDir) !== $fixtureName) throw new RuntimeException('Fixture parent ownership invalid.');
    $dir = $canonicalDir;
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'SuperAdmin');
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,dni TEXT,nombre TEXT,apellido TEXT,funcion_operativa TEXT,activo INTEGER);
    INSERT INTO personal_voluntario VALUES(1,1,'01234567','Sintética','Directora','Directora',1),(2,2,'01234568','Sintético','Auxiliar','Auxiliar de Sala',1),(3,3,'01234569','Sin','Dirección','Auxiliar de Sala',0);
    CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY AUTOINCREMENT,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,hora_salida TEXT,horas_trabajadas NUMERIC,estado_jornada TEXT,justificacion_directora TEXT);
    INSERT INTO jornada VALUES(1,2,'2026-03-02','08:15:00',NULL,0,'Inconclusa',NULL),(2,2,'2026-03-03','08:15:00',NULL,0,'Inconclusa',NULL),(3,2,'2026-03-04','08:15:00',NULL,0,'Inconclusa',NULL),(4,2,'2026-03-05','08:15:00',NULL,0,'Abierta',NULL),(5,2,'2026-03-06','08:15:00','10:15:00',2,'Cerrada',NULL),(6,2,'2026-03-07','08:15:00','10:15:00',2,'Regularizada','Anterior');
    CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,tipo_alerta TEXT,prioridad TEXT,mensaje TEXT,enlace_whatsapp_uri TEXT,leida INTEGER,fecha_creacion TEXT,id_jornada INTEGER);
    INSERT INTO alerta_sistema VALUES(1,'Jornada Inconclusa','Media','Anomalía sintética vinculada',NULL,0,'2026-03-03 00:00:00',1),(2,'Jornada Inconclusa','Media','Anulación sintética vinculada',NULL,0,'2026-03-03 00:00:00',2),(3,'Sala Descubierta','Critica','Otra alerta',NULL,0,'2026-03-03 00:00:00',NULL);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
    INSERT INTO log_auditoria VALUES(1,1,'Fixture','jornada',6,'Historia sintética','127.0.0.1');");
    $hash = password_hash('Synthetic-test-only-password', PASSWORD_DEFAULT);
    $insert = $db->prepare('INSERT INTO usuario VALUES(?,?,?,?,?,0)');
    foreach ([1 => [1, 1], 2 => [2, 1], 3 => [3, 1], 4 => [1, 0]] as $id => [$role, $active]) $insert->execute([$id, $role, 'fixture-user-' . $id, $hash, $active]);
    $insert = null;
    $session = ['user_id' => 1, 'password_binding' => hash('sha256', $hash), 'csrf' => 'fixture-csrf',
        '_jornada_fixture' => ['root' => fixturePathKey($ownedRoot), 'dir' => fixturePathKey($dir), 'name' => $fixtureName, 'nonce' => $nonce]];
    saveSession($session);
    $stable = snapshot($db);
    [$status, $location, $html] = request('GET', '/jornadas/inconclusas');
    preg_match_all('/data-resolve-jornada="([^"]+)"/', $html, $matches);
    $modalIds = array_map(static function (string $raw): string {
        $payload = json_decode(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
        return (string)($payload['id_jornada'] ?? '');
    }, $matches[1]);
    check($status === 200 && $location === '' && $modalIds === ['3', '2', '1']
        && str_contains($html, 'var csrfToken = "fixture-csrf";')
        && str_contains($html, 'id="jornada-resolve-form"')
        && str_contains($html, 'name="csrf"') && str_contains($html, 'name="id_jornada"')
        && snapshot($db) === $stable && sessionState() === $session,
        'GET actual view: only Inconclusa, date descending, CSRF; read-only rows/counters/session');
    $post = ['csrf' => 'fixture-csrf', 'id_jornada' => '1', 'hora_salida' => '10:45', 'justificacion' => '  Salida confirmada  '];
    success($db, $post, '10:45:00', 2.5, 1, 'later exit');
    rejected($db, 'repeated attempt', $post, 'La jornada seleccionada no está en estado Inconclusa.');
    success($db, array_replace($post, ['id_jornada' => '2', 'hora_salida' => '', 'justificacion' => 'Marca errónea']), null, 0.0, 1, 'annulment explicit Anulada/null/zero');
    $pending = array_replace($post, ['id_jornada' => '3']);
    foreach (['empty' => '', 'whitespace' => '   ', 'over 255' => str_repeat('á', 256)] as $label => $value) {
        rejected($db, $label . ' justification', array_replace($pending, ['justificacion' => $value]), 'La justificación directiva es obligatoria y de hasta 255 caracteres.');
    }
    foreach (['08:14', '08:15:00'] as $time) rejected($db, 'chronology ' . $time, array_replace($pending, ['hora_salida' => $time]), 'La hora de salida real debe ser posterior a la hora de ingreso.');
    foreach (['24:00', '10:60', '10:45:60', 'bad'] as $time) rejected($db, 'format ' . $time, array_replace($pending, ['hora_salida' => $time]), 'Hora de salida con formato inválido.');
    foreach ([4, 5, 6] as $id) rejected($db, 'non-Inconclusa id ' . $id, array_replace($pending, ['id_jornada' => (string)$id]), 'La jornada seleccionada no está en estado Inconclusa.');
    rejected($db, 'unknown id', array_replace($pending, ['id_jornada' => '999']), 'Jornada no encontrada.');
    $missing = $pending; unset($missing['id_jornada']);
    rejected($db, 'missing id', $missing, 'Datos incompletos.', false, 400);
    rejected($db, 'malformed id', array_replace($pending, ['id_jornada' => 'bad']), 'Datos incompletos.', false, 400);
    foreach (['missing', 'wrong'] as $case) {
        $data = $pending; unset($data['csrf']); if ($case === 'wrong') $data['csrf'] = 'wrong';
        rejected($db, $case . ' CSRF', $data, 'Solicitud inválida.', false, 403);
    }
    $session = sessionState(); $session['user_id'] = 2; saveSession($session);
    rejected($db, 'actual route role denial POST', $pending, 'Acceso denegado.', false, 403);
    $stable = snapshot($db);
    check(request('GET', '/jornadas/inconclusas') === [403, '', 'Acceso denegado.'] && snapshot($db) === $stable && sessionState() === $session, 'actual route role denial GET: exact response and unchanged state');
    // An inactive Directora account is rejected by AuthMiddleware with a redirect to /login.
    $beforeInactive = snapshot($db);
    $session['user_id'] = 4; saveSession($session);
    [$inactiveStatus, $inactiveLocation, $inactiveBody] = request('POST', '/jornadas/regularizar', array_replace($pending, [
        'hora_salida' => '09:15', 'justificacion' => str_repeat('á', 255),
    ]));
    check(in_array($inactiveStatus, [302, 303], true) && str_starts_with($inactiveLocation, '/login') && $inactiveBody === '', 'inactive Directora account denial: redirect to /login and empty body');
    check(snapshot($db) === $beforeInactive, 'inactive Directora account denial: rows/audit/counters unchanged');
    // An active SuperAdmin account is granted parity by AdminAccessPolicy.
    $session['user_id'] = 3; saveSession($session);
    success($db, array_replace($pending, [
        'hora_salida' => '09:15', 'justificacion' => str_repeat('á', 255),
    ]), '09:15:00', 1.0, 3, 'active SuperAdmin parity');
    $session = sessionState(); $session['user_id'] = 1; saveSession($session);
    // Fresh inconclusive row for failure injection; never alter product validation or replace model methods.
    $db->exec("INSERT INTO jornada VALUES(7,2,'2026-03-08','08:15:00',NULL,0,'Inconclusa',NULL);
        CREATE TRIGGER reject_regularization_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Regularizar Jornada' BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    $stable = snapshot($db);
    check(request('POST', '/jornadas/regularizar', array_replace($pending, ['id_jornada' => '7'])) === [500, '', 'Diagnostic boundary: uncaught PDOException.'], 'audit failure: exact diagnostic 500 boundary, not invented product error handling');
    $exception = is_file($dir . '/exception.json') ? json_decode(file_get_contents($dir . '/exception.json'), true, 512, JSON_THROW_ON_ERROR) : null;
    check(is_array($exception) && ($exception['class'] ?? null) === 'PDOException'
        && str_contains($exception['message'] ?? '', 'synthetic audit failure') && ($exception['in_transaction'] ?? null) === false
        && snapshot($db) === $stable && sessionState() === $session, 'real audit failure rolls back target, audit and sequences, closes transaction; unrelated rows/session conserved');
} catch (Throwable $error) {
    check(false, get_class($error) . ': ' . $error->getMessage());
} finally {
    $db = null;
    if ($created) {
        foreach (['exception.json', 'session.json', 'fixture.sqlite-journal', 'fixture.sqlite-wal', 'fixture.sqlite-shm', 'fixture.sqlite'] as $file) {
            if (is_file($dir . '/' . $file)) unlink($dir . '/' . $file);
        }
        if (is_dir($dir)) rmdir($dir);
    }
    check(!file_exists($dir), 'cleanup: isolated SQLite/session directory removed (' . $dir . ')');
}
echo 'CHECKS ' . $checks . ' FAILURES ' . $failures . "\n";
exit($failures ? 1 : 0);
