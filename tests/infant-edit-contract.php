<?php
declare(strict_types=1);

// CU25 isolated diagnostic, not live acceptance. New test-only coverage: no meaningful RED.
// No bootstrap execution, application configuration, credentials or real database.
$root = dirname(__DIR__);
function fixturePathKey(string $path): string {
    return PHP_OS_FAMILY === 'Windows' ? strtolower(str_replace('\\', '/', $path)) : $path;
}
if (getenv('SGIEL_INFANT_EDIT_CHILD') === '1') {
    define('BASE_PATH', '');
    $dir = (string)getenv('SGIEL_INFANT_EDIT_DIR');
    $ownedRoot = (string)getenv('SGIEL_INFANT_EDIT_ROOT');
    $fixtureName = (string)getenv('SGIEL_INFANT_EDIT_NAME');
    $ownershipNonce = (string)getenv('SGIEL_INFANT_EDIT_NONCE');
    $canonicalRoot = $ownedRoot === '' ? false : realpath($ownedRoot);
    $canonicalDir = $dir === '' ? false : realpath($dir);
    if ($canonicalRoot === false || $canonicalDir === false || !is_dir($canonicalRoot) || !is_dir($canonicalDir)
        || preg_match('/^sgiel-infant-edit-[a-f0-9]{16}$/D', $fixtureName) !== 1
        || preg_match('/^[a-f0-9]{64}$/D', $ownershipNonce) !== 1
        || fixturePathKey($ownedRoot) !== fixturePathKey($canonicalRoot)
        || fixturePathKey($dir) !== fixturePathKey($canonicalDir)
        || fixturePathKey(dirname($canonicalDir)) !== fixturePathKey($canonicalRoot)
        || basename($canonicalDir) !== $fixtureName) throw new RuntimeException('Isolated fixture required.');
    $dir = $canonicalDir;
    $fixtureSession = json_decode(file_get_contents($dir . '/session.json'), true, 512, JSON_THROW_ON_ERROR);
    $ownership = $fixtureSession['_infant_edit_fixture'] ?? null;
    // Established cooperative ownership guard, not a hostile same-user sandbox.
    if (!is_array($ownership) || ($ownership['root'] ?? null) !== fixturePathKey($canonicalRoot)
        || ($ownership['dir'] ?? null) !== fixturePathKey($canonicalDir)
        || ($ownership['name'] ?? null) !== $fixtureName || !is_string($ownership['nonce'] ?? null)
        || !hash_equals($ownershipNonce, $ownership['nonce'])) throw new RuntimeException('Fixture ownership mismatch.');
    require_once $root . '/vendor/autoload.php';
    foreach (['Usuario', 'AdminAccessPolicy', 'InfantEditing'] as $class) require_once $root . '/models/' . $class . '.php';
    require_once $root . '/middleware/AuthMiddleware.php';
    require_once $root . '/controllers/InfantEditingController.php';
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    final class Database {
        public static function getConexion(): PDO { return $GLOBALS['db']; }
    }
    // Real helper declarations only; dirname(__DIR__) preserves renderView's view root.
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
    if (!in_array($action, ['infantEdit', 'infantUpdate'], true)) throw new RuntimeException('Unsupported diagnostic action.');
    try {
        (new InfantEditingController(new InfantEditing($db), new AdminAccessPolicy($db)))->handle($user, $action === 'infantUpdate');
    } catch (PDOException $error) {
        // Diagnostic boundary only: record rollback evidence, never perform rollback here.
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
function safeDiagnostic(string $text): string {
    $home = (string)getenv('USERPROFILE');
    if ($home !== '') $text = str_replace($home, '[user-home]', $text);
    $text = str_replace('fixture-csrf', '[redacted-csrf]', $text);
    $text = preg_replace('/^(Set-Cookie|Cookie|Authorization):[^\r\n]*/mi', '$1: [redacted]', $text);
    $text = preg_replace('/\b[a-f0-9]{64}\b/i', '[redacted-token]', $text);
    return substr($text, 0, 3000);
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
        'SGIEL_INFANT_EDIT_CHILD' => '1', 'SGIEL_INFANT_EDIT_DIR' => $dir,
        'SGIEL_INFANT_EDIT_ROOT' => $ownedRoot, 'SGIEL_INFANT_EDIT_NAME' => $fixtureName,
        'SGIEL_INFANT_EDIT_NONCE' => $ownershipNonce,
        'REDIRECT_STATUS' => '1', 'GATEWAY_INTERFACE' => 'CGI/1.1',
        'SCRIPT_FILENAME' => __FILE__, 'SCRIPT_NAME' => '/infant-edit-contract.php',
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
    if (!preg_match('/\r?\n\r?\n/', $output, $separator, PREG_OFFSET_CAPTURE)) {
        throw new RuntimeException('Missing CGI headers; exit=' . $exit . ' stderr=' . safeDiagnostic($stderr) . ' stdout=' . safeDiagnostic($output));
    }
    $headers = substr($output, 0, $separator[0][1]);
    $html = substr($output, $separator[0][1] + strlen($separator[0][0]));
    $status = preg_match('/^Status: (\d+)/mi', $headers, $m) ? (int)$m[1] : 200;
    $location = preg_match('/^Location: ([^\r\n]+)/mi', $headers, $m) ? $m[1] : '';
    if ($exit !== 0 || $stderr !== '' || $status >= 400) {
        // Never dump a form, clinical fixture, session or input values as diagnostics.
        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $bodyError = '[no PHP fatal/parse/uncaught error text found]';
        if (preg_match('/(?:Fatal error|Parse error|Uncaught\s+[A-Za-z_\\\\][A-Za-z0-9_\\\\]*)(?::|\b)/i', $plain, $match, PREG_OFFSET_CAPTURE)) {
            $bodyError = substr($plain, $match[0][1]);
            $bodyError = preg_replace('/\b(csrf|password(?:_hash|_binding)?|session(?:_id)?|token|authorization)\b\s*[:=]\s*(?:"[^"]*"|\'[^\']*\'|[^\s,;]+)/i', '$1=[redacted]', $bodyError);
        }
        echo 'DIAGNOSTIC ' . json_encode(['child_exit' => $exit, 'stdout_headers' => safeDiagnostic($headers), 'stderr' => safeDiagnostic($stderr), 'stdout_error_body' => safeDiagnostic($bodyError)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
    }
    return [$status, $location, $html];
}
function rejected(PDO $db, string $label, string $method, string $uri, array $data, int $status, string $message): void {
    $before = snapshot($db); $session = sessionState();
    check(request($method, $uri, $data) === [$status, '', $message], $label . ': exact HTTP status, no redirect, exact body');
    check(snapshot($db) === $before && sessionState() === $session, $label . ': all rows, audit, sequences and session unchanged');
}

$parentTempRoot = sys_get_temp_dir();
$fixtureName = 'sgiel-infant-edit-' . bin2hex(random_bytes(8));
$ownershipNonce = bin2hex(random_bytes(32));
$dir = $parentTempRoot . '/' . $fixtureName;
$db = null;
try {
    if (!mkdir($dir, 0700)) throw new RuntimeException('Fixture directory unavailable.');
    $ownedRoot = realpath($parentTempRoot);
    $canonicalDir = realpath($dir);
    if ($ownedRoot === false || $canonicalDir === false || !is_dir($ownedRoot) || !is_dir($canonicalDir)
        || preg_match('/^sgiel-infant-edit-[a-f0-9]{16}$/D', $fixtureName) !== 1
        || fixturePathKey(dirname($canonicalDir)) !== fixturePathKey($ownedRoot)
        || basename($canonicalDir) !== $fixtureName) throw new RuntimeException('Fixture parent ownership invalid.');
    $dir = $canonicalDir;
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'Admin');
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
    INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Auxiliar de Sala',1),(4,4,'Directora',0);
    CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT);
    INSERT INTO tutor_responsable VALUES(1,'07654321','Tutora','Sintética','Madre','+5491134567890','Centro sintético'),(2,'08765432','Otro','Responsable','Padre','+5491134567891','Barrio vecino');
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY AUTOINCREMENT,id_tutor INTEGER,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,escuela_contra_turno TEXT,estado_expediente TEXT);
    INSERT INTO infante VALUES(1,1,'01234567','Hermana','Sintética','2020-02-29','Escuela inicial','Activo'),(2,1,'01234568','Hermano','Sintético','2021-04-01',NULL,'Activo'),(3,2,'01234569','Otra','Familia','2020-03-02',NULL,'Activo');
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,grupo_sanguineo TEXT,observaciones TEXT);
    INSERT INTO ficha_medica VALUES(1,1,'O','CLINICAL-SYNTHETIC-ONLY'),(2,2,'A','CLINICAL-SIBLING-ONLY');
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,estado_matricula TEXT);
    INSERT INTO matricula VALUES(1,1,1,2026,'Activa'),(2,2,2,2026,'Activa');
    CREATE TABLE historial_custodia(id_historial INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_tutor_anterior INTEGER,id_tutor_nuevo INTEGER,motivo TEXT);
    INSERT INTO historial_custodia VALUES(1,1,2,1,'Historia sintética');
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
    INSERT INTO log_auditoria VALUES(1,1,'Alta Integral Infante','infante',1,'Alta sintética','127.0.0.1');");
    $hash = password_hash('Synthetic-test-only-password', PASSWORD_DEFAULT);
    $insert = $db->prepare('INSERT INTO usuario VALUES(?,?,?,?,1,0)');
    foreach ([1 => 1, 2 => 3, 3 => 2, 4 => 1] as $id => $role) $insert->execute([$id, $role, 'fixture-user-' . $id, $hash]);
    $db->exec('UPDATE usuario SET activo = 0 WHERE id_usuario = 4');
    $insert = null;
    $session = ['user_id' => 1, 'password_binding' => hash('sha256', $hash), 'csrf' => 'fixture-csrf',
        '_infant_edit_fixture' => ['root' => fixturePathKey($ownedRoot), 'dir' => fixturePathKey($dir), 'name' => $fixtureName, 'nonce' => $ownershipNonce]];
    file_put_contents($dir . '/session.json', json_encode($session, JSON_THROW_ON_ERROR));
    $original = snapshot($db);
    $before = $original['infante'][0];
    [$status, $location, $html] = request('GET', '/infantes/editar?id=1');
    $document = new DOMDocument();
    $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $headings = $document->getElementsByTagName('h1');
    // The layout also renders a module h1; match the form heading's direct text,
    // excluding its nested help tooltip while requiring exactly one match.
    $formHeadingCount = 0;
    foreach ($headings as $heading) {
        $headingText = '';
        foreach ($heading->childNodes as $node) {
            if ($node->nodeType === XML_TEXT_NODE) $headingText .= $node->textContent;
        }
        if (trim($headingText) === 'Modificar datos de infante') $formHeadingCount++;
    }
    $formParts = [
        'status' => $status === 200, 'location' => $location === '',
        'heading' => $formHeadingCount === 1,
        'method/action' => str_contains($html, 'method="post" action="/infantes/editar"'),
        'id' => str_contains($html, 'name="id" value="1"'),
        'csrf' => str_contains($html, 'name="csrf" value="fixture-csrf"'),
    ];
    foreach (['dni', 'nombre', 'apellido', 'fecha_nacimiento', 'escuela_contra_turno'] as $field) {
        $formParts['field ' . $field] = preg_match('~name="' . $field . '"[^>]*value="' . preg_quote(htmlspecialchars($before[$field], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '~') . '"~', $html) === 1;
    }
    $formParts += [
        'tutor field' => str_contains($html, 'name="id_tutor" required>'),
        'selected tutor' => str_contains($html, '<option value="1" selected>'),
        'first tutor' => str_contains($html, 'Sintética, Tutora (DNI 07654321)'),
        'second tutor' => str_contains($html, 'Responsable, Otro (DNI 08765432)'),
        'no clinical leakage' => !str_contains($html, 'CLINICAL-'),
        'database unchanged' => snapshot($db) === $original, 'session unchanged' => sessionState() === $session,
    ];
    if (in_array(false, $formParts, true)) echo 'DIAGNOSTIC GET form failed: ' . implode(', ', array_keys($formParts, false, true)) . "\n";
    check(!in_array(false, $formParts, true), 'GET real six-field form, tutor choices, id and CSRF; no clinical fixture leakage or writes');
    $values = ['dni' => '09876543', 'nombre' => 'Editada <Prueba>', 'apellido' => 'Actualizada', 'fecha_nacimiento' => '2020-03-02', 'escuela_contra_turno' => 'Escuela <Nueva>', 'id_tutor' => '2'];
    $post = array_merge(['csrf' => 'fixture-csrf', 'id' => '1'], array_map(static fn(string $v): string => '  ' . $v . '  ', $values));
    $post['dni'] = $values['dni']; // DNI is exact, not trimmed by the real validator.
    // Extra submitted state/clinical fields are not in InfantEditing's writable whitelist.
    $post['estado_expediente'] = 'Baja'; $post['observaciones'] = 'UNTRUSTED-CLINICAL-PAYLOAD';
    check(request('POST', '/infantes/editar', $post) === [303, '/infantes/legajo?id=1', ''], 'successful edit exact 303 dossier redirect and empty body (no product success message)');
    check(sessionState() === $session, 'success retains session without invented flash');
    $after = snapshot($db);
    $expectedRow = array_replace($before, $values, ['id_tutor' => 2]);
    check($after['infante'][0] === $expectedRow, 'all six allowed fields persisted with trimming and tutor reassignment; dossier status preserved');
    $expectedChanges = [];
    foreach ($values as $field => $value) $expectedChanges[$field] = ['before' => $before[$field], 'after' => $value];
    $audit = $after['log_auditoria'][1] ?? [];
    $detail = isset($audit['detalle_cambio']) ? json_decode($audit['detalle_cambio'], true, 512, JSON_THROW_ON_ERROR) : null;
    check(count($after['log_auditoria']) === 2 && ($audit['id_usuario'] ?? null) === 1 && ($audit['accion'] ?? '') === 'Modificar Infante'
        && ($audit['tabla_afectada'] ?? '') === 'infante' && ($audit['id_registro_afectado'] ?? null) === 1
        && ($audit['ip_origen'] ?? '') === '127.0.0.1' && $detail === $expectedChanges, 'single attributed audit exact target/IP and changed-field before/after only; no clinical payload');
    $expected = $original; $expected['infante'][0] = $expectedRow; $expected['log_auditoria'] = $after['log_auditoria'];
    foreach ($expected['sqlite_sequence'] as &$sequence) if ($sequence['name'] === 'log_auditoria') $sequence['seq'] = 2;
    unset($sequence);
    check($after === $expected, 'only target six fields and audit/sequence changed; sibling, other child, both tutors, clinical, matricula and custody history preserved');
    $stable = snapshot($db);
    check(request('POST', '/infantes/editar', $post) === [303, '/infantes/legajo?id=1', ''] && snapshot($db) === $stable && sessionState() === $session, 'normalized no-op keeps original redirect and all rows/audit/counters unchanged');
    [$status, $location, $html] = request('GET', '/infantes/editar?id=1');
    check($status === 200 && $location === '' && str_contains($html, 'value="Editada &lt;Prueba&gt;"') && str_contains($html, 'value="Escuela &lt;Nueva&gt;"')
        && str_contains($html, '<option value="2" selected>') && !str_contains($html, 'value="Editada <Prueba>"')
        && !str_contains($html, 'CLINICAL-') && snapshot($db) === $stable && sessionState() === $session, 'GET persisted escaped fields and reassigned tutor; read-only and no clinical payload');
    // One-field follow-up proves unchanged fields are omitted, not merely whitelisted.
    $single = array_replace($post, ['nombre' => 'Solo nombre']);
    check(request('POST', '/infantes/editar', $single) === [303, '/infantes/legajo?id=1', ''], 'single-field update retains exact redirect');
    $afterSingle = snapshot($db); $singleAudit = $afterSingle['log_auditoria'][2] ?? [];
    $expectedSingle = $stable; $expectedSingle['infante'][0]['nombre'] = 'Solo nombre';
    $expectedSingle['log_auditoria'][] = array_replace($audit, ['id_log' => 3, 'detalle_cambio' => json_encode(['nombre' => ['before' => $values['nombre'], 'after' => 'Solo nombre']], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    foreach ($expectedSingle['sqlite_sequence'] as &$sequence) if ($sequence['name'] === 'log_auditoria') $sequence['seq'] = 3;
    unset($sequence);
    check($afterSingle === $expectedSingle && sessionState() === $session, 'single-field audit excludes all five unchanged fields and every unrelated row; correct actor retained');
    $post = $single;
    $missing = $post; unset($missing['nombre']);
    rejected($db, 'missing required name', 'POST', '/infantes/editar', $missing, 422, 'Datos inválidos o DNI ya registrado. Revisá los campos.');
    rejected($db, 'school over 100 characters', 'POST', '/infantes/editar', array_replace($post, ['escuela_contra_turno' => str_repeat('E', 101)]), 422, 'Datos inválidos o DNI ya registrado. Revisá los campos.');
    foreach (['GET', 'POST'] as $method) {
        foreach (['absent' => null, 'malformed' => 'abc', 'unknown' => '999'] as $label => $id) {
            $data = $post; unset($data['id']);
            if ($id !== null) $data['id'] = $id;
            $uri = '/infantes/editar' . ($method === 'GET' && $id !== null ? '?id=' . $id : '');
            rejected($db, $method . ' ' . $label . ' id', $method, $uri, $method === 'POST' ? $data : [], $id === '999' ? 404 : 400, $id === '999' ? 'Infante no encontrado.' : 'Identificador inválido.');
        }
    }
    foreach (['missing', 'wrong'] as $case) {
        $data = $post; unset($data['csrf']);
        if ($case === 'wrong') $data['csrf'] = 'wrong';
        rejected($db, $case . ' CSRF', 'POST', '/infantes/editar', $data, 403, 'Solicitud inválida.');
    }
    foreach ([2 => 'generic Admin', 3 => 'auxiliary', 4 => 'inactive Directora account'] as $id => $label) {
        foreach (['GET', 'POST'] as $method) {
            $session['user_id'] = $id;
            file_put_contents($dir . '/session.json', json_encode($session, JSON_THROW_ON_ERROR));
            $uri = '/infantes/editar' . ($method === 'GET' ? '?id=1' : '');
            if ($id === 3) {
                rejected($db, $label . ' ' . $method, $method, $uri, $method === 'POST' ? $post : [], 403, 'Acceso denegado.');
            } else {
                $before = snapshot($db);
                $expectedLogin = $method === 'GET' ? '/login?next=' . rawurlencode($uri) : '/login';
                check(request($method, $uri, $method === 'POST' ? $post : []) === [303, $expectedLogin, ''], $label . ' ' . $method . ': exact redirect and empty body');
                check(snapshot($db) === $before && sessionState() === [], $label . ' ' . $method . ': all rows, audit and sequences unchanged; rejected session destroyed');
            }
        }
    }
    $session['user_id'] = 1;
    file_put_contents($dir . '/session.json', json_encode($session, JSON_THROW_ON_ERROR));
    // Database failure injection only: all business logic remains the actual model.
    $db->exec("CREATE TRIGGER reject_edit_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Modificar Infante' BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    $stable = snapshot($db);
    check(request('POST', '/infantes/editar', array_replace($post, ['nombre' => 'Must roll back'])) === [500, '', 'Diagnostic boundary: uncaught PDOException.'], 'audit failure escapes to explicitly labelled diagnostic boundary, not a product 500 contract');
    $exception = is_file($dir . '/exception.json') ? json_decode(file_get_contents($dir . '/exception.json'), true, 512, JSON_THROW_ON_ERROR) : null;
    check(is_array($exception) && ($exception['class'] ?? null) === 'PDOException'
        && is_string($exception['message'] ?? null) && str_contains($exception['message'], 'synthetic audit failure') && ($exception['in_transaction'] ?? null) === false
        && snapshot($db) === $stable && sessionState() === $session, 'real model rolls back infant, audit and counters on audit failure; no open transaction or session mutation');
} catch (Throwable $error) {
    check(false, get_class($error) . ': ' . safeDiagnostic($error->getMessage()));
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
