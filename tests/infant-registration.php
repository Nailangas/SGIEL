<?php
declare(strict_types=1);

// Diagnostic-only coverage. No application bootstrap, credentials, live HTTP or app DB.
// CGI preserves filter_input() and exit/header semantics without a listening server.
$root = dirname(__DIR__);
// Compare canonical paths by complete components, not sibling-permitting prefixes.
function fixturePathKey(string $path): string {
    return PHP_OS_FAMILY === 'Windows' ? strtolower(str_replace('\\', '/', $path)) : $path;
}
if (getenv('SGIEL_REGISTRATION_CHILD') === '1') {
    define('BASE_PATH', '');
    $dir = (string)getenv('SGIEL_REGISTRATION_DIR');
    $ownedRoot = (string)getenv('SGIEL_REGISTRATION_ROOT');
    $fixtureName = (string)getenv('SGIEL_REGISTRATION_NAME');
    $ownershipNonce = (string)getenv('SGIEL_REGISTRATION_NONCE');
    $canonicalRoot = $ownedRoot === '' ? false : realpath($ownedRoot);
    $canonicalDir = $dir === '' ? false : realpath($dir);
    if ($canonicalRoot === false || $canonicalDir === false || !is_dir($canonicalRoot) || !is_dir($canonicalDir)
        || preg_match('/^sgiel-registration-[a-f0-9]{16}$/D', $fixtureName) !== 1
        || preg_match('/^[a-f0-9]{64}$/D', $ownershipNonce) !== 1
        || fixturePathKey($ownedRoot) !== fixturePathKey($canonicalRoot)
        || fixturePathKey($dir) !== fixturePathKey($canonicalDir)
        || fixturePathKey(dirname($canonicalDir)) !== fixturePathKey($canonicalRoot)
        || basename($canonicalDir) !== $fixtureName) throw new RuntimeException('Isolated fixture required.');
    $dir = $canonicalDir;
    // Bind the supplied metadata to the session fixture the parent actually created.
    // This guards a cooperative local diagnostic, not a hostile same-user sandbox.
    $fixtureSession = json_decode(file_get_contents($dir . '/session.json'), true, 512, JSON_THROW_ON_ERROR);
    $ownership = $fixtureSession['_registration_fixture'] ?? null;
    if (!is_array($ownership) || ($ownership['root'] ?? null) !== fixturePathKey($canonicalRoot)
        || ($ownership['dir'] ?? null) !== fixturePathKey($canonicalDir)
        || ($ownership['name'] ?? null) !== $fixtureName || !is_string($ownership['nonce'] ?? null)
        || !hash_equals($ownershipNonce, $ownership['nonce'])) throw new RuntimeException('Fixture ownership mismatch.');
    require_once $root . '/vendor/autoload.php';
    foreach (['Usuario', 'DirectorPolicy', 'WhatsAppContact', 'TutorRegistry', 'ParametroSistema', 'InfantMatriculation', 'InfantRegistry'] as $class) require_once $root . '/models/' . $class . '.php';
    require_once $root . '/middleware/AuthMiddleware.php';
    require_once $root . '/controllers/MatriculationController.php';
    require_once $root . '/controllers/InfantController.php';
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    // Adapter used only by the real currentUser helper; never reads app configuration.
    final class Database {
        public static function getConexion(): PDO { return $GLOBALS['db']; }
    }
    // Load the actual helper declarations, excluding bootstrap includes/configuration.
    // __DIR__ here has the same dirname as config/bootstrap.php, preserving render paths.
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
    match ($action) {
        'infantCreateSubmit' => (new MatriculationController(new InfantMatriculation($db), $db))->createSubmit($user),
        'infantCreateForm' => (new MatriculationController(new InfantMatriculation($db), $db))->createForm($user),
        'infantSearch' => (new InfantController(new InfantRegistry($db), $db))->search($user),
        default => throw new RuntimeException('Unsupported diagnostic action.'),
    };
    exit;
}

foreach (['InfantMatriculation', 'InfantRegistry', 'TutorRegistry', 'WhatsAppContact'] as $class) require_once $root . '/models/' . $class . '.php';
$checks = $failures = 0;
function check(bool $ok, string $label): void {
    $GLOBALS['checks']++;
    if (!$ok) $GLOBALS['failures']++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
function snapshot(PDO $db): array {
    $state = [];
    foreach (['rol', 'usuario', 'personal_voluntario', 'parametro_sistema', 'tutor_responsable', 'infante', 'ficha_medica', 'espacio_formativo', 'matricula', 'lista_espera', 'log_auditoria', 'sqlite_sequence'] as $table) {
        $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
function request(string $method, string $uri, array $data = []): array {
    global $dir, $ownedRoot, $fixtureName, $ownershipNonce;
    $cgiName = 'php-cgi' . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
    $cgi = null;
    // PHP_BINDIR can identify a build-time directory rather than the installed CLI.
    // Probe the actual CLI sibling first, then PATH entries without shell parsing.
    foreach (array_merge([dirname(PHP_BINARY)], explode(PATH_SEPARATOR, (string)getenv('PATH'))) as $directory) {
        $directory = trim($directory, " \t\n\r\0\x0B\"");
        if ($directory === '') continue;
        $candidate = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $cgiName;
        if (is_file($candidate) && is_executable($candidate)) {
            $cgi = realpath($candidate);
            break;
        }
    }
    if ($cgi === null || $cgi === false) throw new RuntimeException('php-cgi unavailable.');
    $body = $method === 'POST' ? http_build_query($data) : '';
    $env = [
        'SGIEL_REGISTRATION_CHILD' => '1', 'SGIEL_REGISTRATION_DIR' => $dir,
        'SGIEL_REGISTRATION_ROOT' => $ownedRoot, 'SGIEL_REGISTRATION_NAME' => $fixtureName,
        'SGIEL_REGISTRATION_NONCE' => $ownershipNonce,
        'REDIRECT_STATUS' => '1', 'GATEWAY_INTERFACE' => 'CGI/1.1',
        'SCRIPT_FILENAME' => __FILE__, 'SCRIPT_NAME' => '/infant-registration.php',
        'REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri,
        'QUERY_STRING' => (string)(parse_url($uri, PHP_URL_QUERY) ?? ''),
        'CONTENT_TYPE' => 'application/x-www-form-urlencoded', 'CONTENT_LENGTH' => (string)strlen($body),
        'SERVER_PROTOCOL' => 'HTTP/1.1', 'SERVER_NAME' => 'fixture.invalid', 'SERVER_PORT' => '80',
        'REMOTE_ADDR' => '127.0.0.1', 'SystemRoot' => (string)getenv('SystemRoot'),
    ];
    $process = proc_open([$cgi, '-d', 'display_errors=stderr', '-d', 'log_errors=0'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $GLOBALS['root'], $env);
    if (!is_resource($process)) throw new RuntimeException('CGI could not start.');
    fwrite($pipes[0], $body); fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exit = proc_close($process);
    $sanitize = static function (string $text): string {
        $text = str_replace(['fixture-csrf', (string)getenv('USERPROFILE')], ['[redacted-csrf]', '[user-home]'], $text);
        $text = preg_replace('/^(Set-Cookie|Cookie|Authorization):[^\r\n]*/mi', '$1: [redacted]', $text);
        $text = preg_replace('/\b[a-f0-9]{64}\b/i', '[redacted-token]', $text);
        return $text;
    };
    if (!preg_match('/\r?\n\r?\n/', $output, $separator, PREG_OFFSET_CAPTURE)) throw new RuntimeException('Missing CGI headers; exit=' . $exit . ' stderr=' . $sanitize($stderr) . ' stdout=' . $sanitize($output));
    $headers = substr($output, 0, $separator[0][1]);
    $html = substr($output, $separator[0][1] + strlen($separator[0][0]));
    $status = preg_match('/^Status: (\d+)/mi', $headers, $m) ? (int)$m[1] : 200;
    $location = preg_match('/^Location: ([^\r\n]+)/mi', $headers, $m) ? $m[1] : '';
    check($exit === 0 && $stderr === '', $method . ' ' . $uri . ' CGI exit=0 and exact empty stderr');
    if ($exit !== 0 || $stderr !== '' || $status >= 400) {
        // Report only an error suffix, never a rendered form or its input values.
        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $bodyError = '[no PHP fatal/parse/uncaught error text found]';
        if (preg_match('/(?:Fatal error|Parse error|Uncaught\s+[A-Za-z_\\\\][A-Za-z0-9_\\\\]*)(?::|\b)/i', $plain, $errorMatch, PREG_OFFSET_CAPTURE)) {
            $bodyError = substr($plain, $errorMatch[0][1]);
            $bodyError = preg_replace('/\b(csrf|password(?:_hash|_binding)?|session(?:_id)?|token|authorization)\b\s*[:=]\s*(?:"[^"]*"|\'[^\']*\'|[^\s,;]+)/i', '$1=[redacted]', $bodyError);
            $bodyError = substr($sanitize($bodyError), 0, 3000);
        }
        echo 'DIAGNOSTIC ' . json_encode(['child_exit' => $exit, 'stdout_headers' => $sanitize($headers), 'stderr' => $sanitize($stderr), 'stdout_error_body' => $bodyError], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
    }
    return [$status, $location, $html];
}
function sessionState(): array {
    return json_decode(file_get_contents($GLOBALS['dir'] . '/session.json'), true, 512, JSON_THROW_ON_ERROR);
}

$parentTempRoot = sys_get_temp_dir();
$fixtureName = 'sgiel-registration-' . bin2hex(random_bytes(8));
$ownershipNonce = bin2hex(random_bytes(32));
$dir = $parentTempRoot . '/' . $fixtureName;
$db = null;
try {
    if (!mkdir($dir, 0700)) throw new RuntimeException('Fixture directory unavailable.');
    $ownedRoot = realpath($parentTempRoot);
    $canonicalDir = realpath($dir);
    if ($ownedRoot === false || $canonicalDir === false || !is_dir($ownedRoot) || !is_dir($canonicalDir)
        || preg_match('/^sgiel-registration-[a-f0-9]{16}$/D', $fixtureName) !== 1
        || fixturePathKey(dirname($canonicalDir)) !== fixturePathKey($ownedRoot)
        || basename($canonicalDir) !== $fixtureName) throw new RuntimeException('Fixture parent ownership invalid.');
    $dir = $canonicalDir;
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    INSERT INTO rol VALUES(1,'Directora');
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
    INSERT INTO personal_voluntario VALUES(1,1,'Directora',1);
    CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY,paginacion_filas INTEGER,tarifa_hora TEXT);
    INSERT INTO parametro_sistema VALUES(1,20,NULL);
    CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT);
    INSERT INTO tutor_responsable VALUES(1,'07654321','Tutor','Existente','Madre','+5491134567890','Centro sintético');
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY AUTOINCREMENT,id_tutor INTEGER,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,escuela_contra_turno TEXT,estado_expediente TEXT);
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,grupo_sanguineo TEXT,factor_rh TEXT,peso_kg REAL,talla_cm REAL,derivacion_caps23 INTEGER,ultima_actualizacion TEXT);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,turno TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER,activo INTEGER);
    INSERT INTO espacio_formativo VALUES(1,'Sala sintética','Manana',5,5,1);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,fecha_alta TEXT,estado_matricula TEXT);
    CREATE TABLE lista_espera(id_espera INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio_solicitado INTEGER,estado_espera TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);");
    $hash = password_hash('Synthetic-test-only-password', PASSWORD_DEFAULT);
    $db->prepare('INSERT INTO usuario VALUES(1,1,?, ?,1,0)')->execute(['fixture-directora', $hash]);
    file_put_contents($dir . '/session.json', json_encode(['user_id' => 1, 'password_binding' => hash('sha256', $hash), 'csrf' => 'fixture-csrf',
        '_registration_fixture' => ['root' => fixturePathKey($ownedRoot), 'dir' => fixturePathKey($dir), 'name' => $fixtureName, 'nonce' => $ownershipNonce]], JSON_THROW_ON_ERROR));
    $base = ['csrf' => 'fixture-csrf', 'dni' => '01234567', 'nombre' => 'Niña', 'apellido' => 'Sintética', 'fecha_nacimiento' => '2020-02-29',
        'id_tutor' => '1', 'tutor_dni' => 'residual-invalid', 'escuela_contra_turno' => '', 'id_espacio' => '', 'ciclo_lectivo' => '2026'];
    $originalTutor = (new TutorRegistry($db))->search('07654321');
    foreach (['existing', 'new'] as $case) {
        $data = $base;
        if ($case === 'new') $data = array_replace($data, ['dni' => '01234568', 'nombre' => 'Niño', 'id_tutor' => '', 'tutor_dni' => '08765432',
            'tutor_nombre' => 'Nueva', 'tutor_apellido' => 'Responsable', 'tutor_parentesco' => 'Madre', 'tutor_telefono' => '+5491134567891', 'tutor_domicilio' => 'Barrio sintético', 'escuela_contra_turno' => '  Escuela <Prueba>  ']);
        check(request('POST', '/infantes/alta', $data) === [303, '/infantes?dni=' . $data['dni'], ''], $case . ' exact 303 redirect Location and empty body');
        $message = '¡Alta confirmada! ' . $data['nombre'] . ' ' . $data['apellido'] . ' (DNI ' . $data['dni'] . ') fue registrado/a correctamente.';
        $session = sessionState();
        check(($session['mat_success'] ?? '') === $message && !isset($session['mat_create_old'], $session['mat_create_error']), $case . ' exact success flash; no stale form state');
        $result = (new InfantRegistry($db))->search(['dni' => $data['dni']], 1, 20);
        $id = $case === 'existing' ? 1 : 2;
        $dossier = (new InfantMatriculation($db))->dossier($id);
        check($result['total'] === 1 && $result['rows'][0]['id_infante'] === $id && $dossier['dni'] === $data['dni']
            && $dossier['nombre'] === $data['nombre'] && $dossier['apellido'] === $data['apellido'] && $dossier['fecha_nacimiento'] === $data['fecha_nacimiento']
            && $dossier['id_tutor'] === $id && $dossier['estado_expediente'] === 'Activo' && $dossier['matricula'] === null
            && $dossier['escuela_contra_turno'] === ($case === 'existing' ? null : 'Escuela <Prueba>'), $case . ' public search/dossier: persisted child, tutor link, optional school NULL/nonempty, no enrollment');
        $state = snapshot($db);
        $audit = $state['log_auditoria'][$id - 1] ?? null; // Missing audit remains a failed count assertion, without a cascading diagnostic warning.
        check(count($state['infante']) === $id && count($state['tutor_responsable']) === $id && count($state['ficha_medica']) === $id
            && count($state['log_auditoria']) === $id && $state['matricula'] === [] && $state['lista_espera'] === [] && $state['espacio_formativo'][0]['cupo_disponible'] === 5
            && $state['ficha_medica'][$id - 1]['id_infante'] === $id && $state['ficha_medica'][$id - 1]['grupo_sanguineo'] === 'O'
            && $audit['id_usuario'] === 1 && $audit['accion'] === 'Alta Integral Infante' && $audit['tabla_afectada'] === 'infante' && $audit['id_registro_afectado'] === $id
            && json_decode($audit['detalle_cambio'], true, 512, JSON_THROW_ON_ERROR) === ['infante' => 'Sintética, ' . $data['nombre'] . ' (DNI ' . $data['dni'] . ')', 'id_tutor' => $id, 'id_espacio' => null, 'ciclo_lectivo' => 2026]
            && !$db->inTransaction(), $case . ' exact row counts, initial medical record, capacity unchanged and single attributed audit');
        check((new TutorRegistry($db))->search('07654321') === $originalTutor, $case . ' existing tutor unchanged despite residual invalid new-tutor DNI');
        if ($case === 'new') {
            $tutor = (new TutorRegistry($db))->search('08765432');
            check($tutor === [['id_tutor' => 2, 'dni' => '08765432', 'nombre' => 'Nueva', 'apellido' => 'Responsable', 'parentesco' => 'Madre', 'telefono_whatsapp' => '+5491134567891', 'domicilio_barrio' => 'Barrio sintético']], 'new valid eight-digit tutor and WhatsApp persisted through public tutor search');
        }
        [$status, $location, $html] = request('GET', '/infantes?dni=' . $data['dni']);
        check($status === 200 && $location === '' && preg_match('~<p\b[^>]*role="status"[^>]*>' . preg_quote(htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '~') . '</p>~', $html) === 1
            && preg_match('~<tbody>.*?<td>' . $data['dni'] . '</td>.*?<strong>Sintética, ' . $data['nombre'] . '</strong>.*?</tbody>~s', $html) === 1
            && !isset(sessionState()['mat_success']), $case . ' real padrón shows green confirmation and new child row, consumes flash');
        $again = request('GET', '/infantes?dni=' . $data['dni']);
        check($again[0] === 200 && !str_contains($again[2], htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) && !preg_match('~<p\b[^>]*role="status"[^>]*class="alert\b~', $again[2]) && snapshot($db) === $state, $case . ' flash is one-shot and GETs do not mutate stored state/counters');
    }
    $bad = array_replace($base, ['dni' => '01234569', 'nombre' => 'Valor <retenido>', 'escuela_contra_turno' => str_repeat('E', 101)]);
    $before = snapshot($db);
    check(request('POST', '/infantes/alta', $bad) === [303, '/infantes/alta', ''], 'school over 100 exact validation redirect and empty body');
    $session = sessionState(); $old = $bad; unset($old['csrf']);
    $error = 'La escuela contraturno no puede superar los 100 caracteres.';
    // Field insertion order differs between POST and the controller's retention whitelist;
    // require identical keys, scalar types and values, not incidental array ordering.
    $retainedOld = $session['mat_create_old'] ?? [];
    $expectedOld = $old;
    ksort($retainedOld);
    ksort($expectedOld);
    check(($session['mat_create_error'] ?? '') === $error, 'rejected school exact error');
    check($retainedOld === $expectedOld, 'rejected school all scalar keys/types/values retained without CSRF');
    check(!isset($session['mat_success']), 'rejected school no success flash');
    check(snapshot($db) === $before, 'rejected school rows/audit/sequences/capacity unchanged');
    check(!$db->inTransaction(), 'rejected school no open transaction');
    [$status, $location, $html] = request('GET', '/infantes/alta');
    $retained = $status === 200 && $location === '' && str_contains($html, '<p role="alert">' . $error . '</p>');
    foreach ($old as $field => $value) {
        if (in_array($field, ['id_tutor', 'id_espacio'], true)) continue;
        $retained = $retained && preg_match('~<input[^>]*name="' . $field . '"[^>]*value="' . preg_quote(htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '~') . '"~', $html) === 1;
    }
    check($retained && str_contains($html, '<option value="1" selected>') && !str_contains($html, 'value="Valor <retenido>"')
        && !isset(sessionState()['mat_create_error'], sessionState()['mat_create_old']) && snapshot($db) === $before, 'real form renders clear school error, escaped retained inputs and selected existing tutor; consumes error without writes');
} catch (Throwable $error) {
    check(false, get_class($error) . ': ' . $error->getMessage());
} finally {
    $db = null;
    // Remove only this test's known scratch artifacts, including SQLite sidecars.
    foreach (['session.json', 'fixture.sqlite-journal', 'fixture.sqlite-wal', 'fixture.sqlite-shm', 'fixture.sqlite'] as $file) {
        if (is_file($dir . '/' . $file)) unlink($dir . '/' . $file);
    }
    if (is_dir($dir)) rmdir($dir);
    check(!file_exists($dir), 'cleanup: isolated SQLite/session directory removed (' . $dir . ')');
}
echo 'CHECKS ' . $checks . ' FAILURES ' . $failures . "\n";
exit($failures ? 1 : 0);
