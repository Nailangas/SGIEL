<?php
declare(strict_types=1);

// CU20 diagnostic only: synthetic SQLite, no application bootstrap/config or live acceptance.
// Fresh coverage preparation: no behavior change and no meaningful pre-implementation RED.
$root = dirname(__DIR__);
function fixturePathKey(string $path): string {
    return PHP_OS_FAMILY === 'Windows' ? strtolower(str_replace('\\', '/', $path)) : $path;
}
if (getenv('SGIEL_TUTOR_EDIT_CHILD') === '1') {
    define('BASE_PATH', '');
    $dir = (string)getenv('SGIEL_TUTOR_EDIT_DIR');
    $ownedRoot = (string)getenv('SGIEL_TUTOR_EDIT_ROOT');
    $fixtureName = (string)getenv('SGIEL_TUTOR_EDIT_NAME');
    $ownershipNonce = (string)getenv('SGIEL_TUTOR_EDIT_NONCE');
    $canonicalRoot = $ownedRoot === '' ? false : realpath($ownedRoot);
    $canonicalDir = $dir === '' ? false : realpath($dir);
    if ($canonicalRoot === false || $canonicalDir === false || !is_dir($canonicalRoot) || !is_dir($canonicalDir)
        || preg_match('/^sgiel-tutor-edit-[a-f0-9]{16}$/D', $fixtureName) !== 1
        || preg_match('/^[a-f0-9]{64}$/D', $ownershipNonce) !== 1
        || fixturePathKey($ownedRoot) !== fixturePathKey($canonicalRoot)
        || fixturePathKey($dir) !== fixturePathKey($canonicalDir)
        || fixturePathKey(dirname($canonicalDir)) !== fixturePathKey($canonicalRoot)
        || basename($canonicalDir) !== $fixtureName) throw new RuntimeException('Isolated fixture required.');
    $dir = $canonicalDir;
    $fixtureSession = json_decode(file_get_contents($dir . '/session.json'), true, 512, JSON_THROW_ON_ERROR);
    $ownership = $fixtureSession['_tutor_edit_fixture'] ?? null;
    // Same canonical complete-component and parent-owned nonce guard as infant-registration.php.
    // Cooperative diagnostic ownership, not a hostile same-user security sandbox.
    if (!is_array($ownership) || ($ownership['root'] ?? null) !== fixturePathKey($canonicalRoot)
        || ($ownership['dir'] ?? null) !== fixturePathKey($canonicalDir)
        || ($ownership['name'] ?? null) !== $fixtureName || !is_string($ownership['nonce'] ?? null)
        || !hash_equals($ownershipNonce, $ownership['nonce'])) throw new RuntimeException('Fixture ownership mismatch.');
    require_once $root . '/vendor/autoload.php';
    foreach (['Usuario', 'DirectorPolicy', 'WhatsAppContact', 'TutorRegistry', 'TutorEditing'] as $class) require_once $root . '/models/' . $class . '.php';
    require_once $root . '/middleware/AuthMiddleware.php';
    require_once $root . '/controllers/TutorEditingController.php';
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    final class Database {
        public static function getConexion(): PDO { return $GLOBALS['db']; }
    }
    // Actual helpers, omitting all bootstrap includes and application configuration.
    $source = file_get_contents($root . '/config/bootstrap.php');
    $start = strpos($source, 'function escape(');
    $end = strpos($source, 'function renderPdf(');
    if ($start === false || $end === false) throw new RuntimeException('Helper boundary missing.');
    eval(substr($source, $start, $end - $start));
    $_SESSION = $fixtureSession;
    register_shutdown_function(static function () use ($dir): void {
        file_put_contents($dir . '/session.json', json_encode($_SESSION, JSON_THROW_ON_ERROR));
    });
    $routes = require $root . '/config/routes.php';
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    [$action, $roles] = $routes[$path][$_SERVER['REQUEST_METHOD']];
    $user = (new AuthMiddleware(new Usuario($db)))->requireUser($roles);
    if (!in_array($action, ['tutorEdit', 'tutorUpdate'], true)) throw new RuntimeException('Unsupported diagnostic action.');
    try {
        (new TutorEditingController(new TutorEditing($db), new DirectorPolicy($db)))->handle($user, $action === 'tutorUpdate');
    } catch (PDOException $error) {
        // Outer diagnostic exception boundary only, not a substitute product error handler.
        // The controller deliberately lets persistence failures escape. Record whether the
        // REAL model rolled back before reaching this boundary; do not roll back here.
        file_put_contents($dir . '/exception.json', json_encode([
            'class' => get_class($error), 'message' => $error->getMessage(),
            'in_transaction' => $db->inTransaction(),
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
    foreach (['rol', 'usuario', 'personal_voluntario', 'tutor_responsable', 'infante', 'ficha_medica', 'matricula', 'historial_custodia', 'log_auditoria', 'sqlite_sequence'] as $table) {
        $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
function sessionState(): array {
    $s = json_decode(file_get_contents($GLOBALS['dir'] . '/session.json'), true, 512, JSON_THROW_ON_ERROR);
    unset($s['last_activity_at']);
    return $s;
}
function request(string $method, string $uri, array $data = []): array {
    global $dir, $ownedRoot, $fixtureName, $ownershipNonce, $root;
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
        'SGIEL_TUTOR_EDIT_CHILD' => '1', 'SGIEL_TUTOR_EDIT_DIR' => $dir,
        'SGIEL_TUTOR_EDIT_ROOT' => $ownedRoot, 'SGIEL_TUTOR_EDIT_NAME' => $fixtureName,
        'SGIEL_TUTOR_EDIT_NONCE' => $ownershipNonce,
        'REDIRECT_STATUS' => '1', 'GATEWAY_INTERFACE' => 'CGI/1.1',
        'SCRIPT_FILENAME' => __FILE__, 'SCRIPT_NAME' => '/tutor-edit-contract.php',
        'REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri,
        'QUERY_STRING' => (string)(parse_url($uri, PHP_URL_QUERY) ?? ''),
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
    if (!preg_match('/\r?\n\r?\n/', $output, $separator, PREG_OFFSET_CAPTURE)) throw new RuntimeException('Missing CGI headers; child exit=' . $exit);
    $headers = substr($output, 0, $separator[0][1]);
    $html = substr($output, $separator[0][1] + strlen($separator[0][0]));
    $status = preg_match('/^Status: (\d+)/mi', $headers, $m) ? (int)$m[1] : 200;
    $location = preg_match('/^Location: ([^\r\n]+)/mi', $headers, $m) ? $m[1] : '';
    return [$status, $location, $html];
}
function rejected(PDO $db, string $label, string $method, string $uri, array $data, int $status, string $message): void {
    $before = snapshot($db); $session = sessionState();
    check(request($method, $uri, $data) === [$status, '', $message], $label . ': exact HTTP status, no redirect, exact body');
    check(snapshot($db) === $before && sessionState() === $session, $label . ': all rows, audit, sequences and session unchanged');
}

$parentTempRoot = sys_get_temp_dir();
$fixtureName = 'sgiel-tutor-edit-' . bin2hex(random_bytes(8));
$ownershipNonce = bin2hex(random_bytes(32));
$dir = $parentTempRoot . '/' . $fixtureName;
$db = null;
try {
    if (!mkdir($dir, 0700)) throw new RuntimeException('Fixture directory unavailable.');
    $ownedRoot = realpath($parentTempRoot);
    $canonicalDir = realpath($dir);
    if ($ownedRoot === false || $canonicalDir === false || !is_dir($ownedRoot) || !is_dir($canonicalDir)
        || preg_match('/^sgiel-tutor-edit-[a-f0-9]{16}$/D', $fixtureName) !== 1
        || fixturePathKey(dirname($canonicalDir)) !== fixturePathKey($ownedRoot)
        || basename($canonicalDir) !== $fixtureName) throw new RuntimeException('Fixture parent ownership invalid.');
    $dir = $canonicalDir;
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala');
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
    INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Auxiliar de Sala',1),(4,4,'Directora',0);
    CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT);
    INSERT INTO tutor_responsable VALUES(1,'07654321','Tutora','Sintética','Madre','+5491134567890','Centro sintético'),(2,'08765432','Otro','Responsable','Padre','+5491134567891','Barrio vecino');
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY AUTOINCREMENT,id_tutor INTEGER,dni TEXT,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,estado_expediente TEXT);
    INSERT INTO infante VALUES(1,1,'01234567','Hermana','Sintética','2020-02-29','Activo'),(2,1,'01234568','Hermano','Sintético','2021-04-01','Activo'),(3,2,'01234569','Otra','Familia','2020-03-02','Activo');
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,grupo_sanguineo TEXT,observaciones TEXT);
    INSERT INTO ficha_medica VALUES(1,1,'O','CLINICAL-SYNTHETIC-ONLY'),(2,2,'A','CLINICAL-SIBLING-ONLY');
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,estado_matricula TEXT);
    INSERT INTO matricula VALUES(1,1,1,2026,'Activa'),(2,2,2,2026,'Activa');
    CREATE TABLE historial_custodia(id_historial INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_tutor_anterior INTEGER,id_tutor_nuevo INTEGER,motivo TEXT);
    INSERT INTO historial_custodia VALUES(1,1,2,1,'Historia sintética');
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
    INSERT INTO log_auditoria VALUES(1,1,'Registrar Tutor','tutor_responsable',1,'Alta de tutor responsable.','127.0.0.1');");
    $hash = password_hash('Synthetic-test-only-password', PASSWORD_DEFAULT);
    $insert = $db->prepare('INSERT INTO usuario VALUES(?,?,?, ?,1,0)');
    foreach ([1 => 1, 2 => 1, 3 => 2, 4 => 1] as $id => $role) $insert->execute([$id, $role, 'fixture-user-' . $id, $hash]);
    $insert = null;
    $session = ['user_id' => 1, 'password_binding' => hash('sha256', $hash), 'csrf' => 'fixture-csrf',
        '_tutor_edit_fixture' => ['root' => fixturePathKey($ownedRoot), 'dir' => fixturePathKey($dir), 'name' => $fixtureName, 'nonce' => $ownershipNonce]];
    file_put_contents($dir . '/session.json', json_encode($session, JSON_THROW_ON_ERROR));
    $original = snapshot($db);
    $before = $original['tutor_responsable'][0];
    [$status, $location, $html] = request('GET', '/tutores/editar?id=1');
    $form = $status === 200 && $location === '' && preg_match('~<h1\b[^>]*>Modificar tutor responsable\s*<span\b~', $html) === 1
        && str_contains($html, 'method="post" action="/tutores/editar"') && str_contains($html, 'name="id" value="1"')
        && str_contains($html, 'name="csrf" value="fixture-csrf"');
    foreach ($before as $field => $value) {
        if ($field === 'id_tutor') continue;
        $form = $form && preg_match('~name="' . $field . '"[^>]*value="' . preg_quote(htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '~') . '"~', $html) === 1;
    }
    check($form && snapshot($db) === $original && sessionState() === $session, 'GET real form contains six effective fields, id and CSRF; read-only');
    $values = ['dni' => '09876543', 'nombre' => 'Editada <Prueba>', 'apellido' => 'Responsable', 'parentesco' => 'Abuela', 'telefono_whatsapp' => '+5491134567892', 'domicilio_barrio' => 'Barrio actualizado'];
    // DNI is exact eight-digit input; only the other fields are trimmed by TutorRegistry.
    $post = array_merge(['csrf' => 'fixture-csrf', 'id' => '1'], array_map(static fn(string $v): string => '  ' . $v . '  ', $values));
    $post['dni'] = $values['dni'];
    check(request('POST', '/tutores/editar', $post) === [303, '/tutores/alta?dni=09876543', ''], 'effective edit exact 303, DNI redirect and empty success body (no product flash/message)');
    check(sessionState() === $session, 'success does not invent a flash message or change session');
    $after = snapshot($db);
    check($after['tutor_responsable'][0] === array_merge(['id_tutor' => 1], $values), 'all six fields persisted with real normalization');
    $expectedChanges = [];
    foreach ($values as $field => $value) $expectedChanges[$field] = ['before' => $before[$field], 'after' => $value];
    $audit = $after['log_auditoria'][1] ?? [];
    $detail = isset($audit['detalle_cambio']) ? json_decode($audit['detalle_cambio'], true, 512, JSON_THROW_ON_ERROR) : null;
    check(count($after['log_auditoria']) === 2 && ($audit['id_usuario'] ?? null) === 1 && ($audit['accion'] ?? '') === 'Modificar Tutor'
        && ($audit['tabla_afectada'] ?? '') === 'tutor_responsable' && ($audit['id_registro_afectado'] ?? null) === 1
        && ($audit['ip_origen'] ?? '') === '127.0.0.1' && $detail === $expectedChanges, 'one audit with exact changed-field before/after, actor, target, IP; whitelist excludes clinical payload');
    $expected = $original;
    $expected['tutor_responsable'][0] = array_merge(['id_tutor' => 1], $values);
    $expected['log_auditoria'] = $after['log_auditoria'];
    foreach ($expected['sqlite_sequence'] as &$sequence) if ($sequence['name'] === 'log_auditoria') $sequence['seq'] = 2;
    unset($sequence);
    check($after === $expected, 'only target tutor and single audit/sequence changed; sibling, unrelated tutor, infants, clinical, enrollment and history preserved');
    $stable = snapshot($db);
    check(request('POST', '/tutores/editar', $post) === [303, '/tutores/alta?dni=09876543', ''] && snapshot($db) === $stable && sessionState() === $session, 'normalized no-op preserves all rows and audit counters; original redirect behavior retained');
    [$status, $location, $html] = request('GET', '/tutores/editar?id=1');
    check($status === 200 && $location === '' && str_contains($html, 'value="Editada &lt;Prueba&gt;"') && !str_contains($html, 'value="Editada <Prueba>"') && snapshot($db) === $stable, 'GET after edit shows persisted escaped value without writes');
    $invalid = [
        'blank required name' => ['nombre' => '   '],
        'non-scalar field' => ['apellido' => ['invalid']],
        'invalid WhatsApp' => ['telefono_whatsapp' => 'not-a-phone'],
        'duplicate tutor DNI' => ['dni' => '08765432'],
    ];
    foreach ($invalid as $label => $override) {
        $data = array_replace($post, $override); $beforeReject = snapshot($db); $sessionBefore = sessionState();
        [$status, $location, $html] = request('POST', '/tutores/editar', $data);
        $form = $status === 422 && $location === '' && substr_count($html, '<form method="post" action="/tutores/editar">') === 1
            && substr_count($html, 'role="alert">Datos inválidos o DNI ya registrado. Revisá los campos.</div>') === 1
            && str_contains($html, 'name="id" value="1"') && str_contains($html, 'name="csrf" value="fixture-csrf"');
        foreach (array_keys($values) as $field) {
            $value = is_string($data[$field] ?? null) ? $data[$field] : '';
            $form = $form && preg_match('~name="' . $field . '"[^>]*value="' . preg_quote(htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '~') . '"~', $html) === 1;
        }
        check($form, $label . ': 422 real form, exact alert, identity, CSRF and retained fields');
        check(snapshot($db) === $beforeReject && sessionState() === $sessionBefore, $label . ': all rows, audit, sequences and session unchanged');
    }
    foreach (['GET', 'POST'] as $method) {
        foreach (['absent' => null, 'malformed' => 'abc', 'unknown' => '999'] as $label => $id) {
            $data = $post; unset($data['id']);
            if ($id !== null) $data['id'] = $id;
            $uri = '/tutores/editar' . ($method === 'GET' && $id !== null ? '?id=' . $id : '');
            rejected($db, $method . ' ' . $label . ' id', $method, $uri, $method === 'POST' ? $data : [], $id === '999' ? 404 : 400, $id === '999' ? 'Tutor no encontrado.' : 'Identificador inválido.');
        }
    }
    foreach (['missing', 'wrong'] as $case) {
        $data = $post; unset($data['csrf']);
        if ($case === 'wrong') $data['csrf'] = 'wrong';
        rejected($db, $case . ' CSRF', 'POST', '/tutores/editar', $data, 403, 'Solicitud inválida.');
    }
    foreach ([2 => 'active non-Director', 3 => 'route role denial', 4 => 'inactive Director assignment'] as $id => $label) {
        $session['user_id'] = $id;
        file_put_contents($dir . '/session.json', json_encode($session, JSON_THROW_ON_ERROR));
        foreach (['GET', 'POST'] as $method) rejected($db, $label . ' ' . $method, $method, '/tutores/editar' . ($method === 'GET' ? '?id=1' : ''), $method === 'POST' ? $post : [], 403, $id === 3 ? 'Acceso denegado.' : 'Solo la Directora activa puede modificar tutores.');
    }
    $session['user_id'] = 1;
    file_put_contents($dir . '/session.json', json_encode($session, JSON_THROW_ON_ERROR));
    // Failure injection at SQLite's audit write, never replace the real model or validation.
    $db->exec("CREATE TRIGGER reject_edit_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Modificar Tutor' BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    $stable = snapshot($db);
    check(request('POST', '/tutores/editar', array_replace($post, ['nombre' => 'Must roll back'])) === [500, '', 'Diagnostic boundary: uncaught PDOException.'], 'audit failure escapes real controller to explicitly labelled diagnostic boundary');
    $exception = is_file($dir . '/exception.json')
        ? json_decode(file_get_contents($dir . '/exception.json'), true, 512, JSON_THROW_ON_ERROR)
        : null;
    check(is_array($exception) && ($exception['class'] ?? null) === 'PDOException'
        && is_string($exception['message'] ?? null) && str_contains($exception['message'], 'synthetic audit failure') && ($exception['in_transaction'] ?? null) === false
        && snapshot($db) === $stable && sessionState() === $session, 'audit failure: actual model rolled back tutor, audit and counters; no open child transaction or session mutation');
} catch (Throwable $error) {
    check(false, get_class($error) . ': ' . $error->getMessage());
} finally {
    $db = null;
    foreach (['exception.json', 'session.json', 'fixture.sqlite-journal', 'fixture.sqlite-wal', 'fixture.sqlite-shm', 'fixture.sqlite'] as $file) {
        if (is_file($dir . '/' . $file)) unlink($dir . '/' . $file);
    }
    if (is_dir($dir)) rmdir($dir);
    check(!file_exists($dir), 'cleanup: isolated SQLite/session directory removed (' . $dir . ')');
}
echo 'CHECKS ' . $checks . ' FAILURES ' . $failures . "\n";
exit($failures ? 1 : 0);
