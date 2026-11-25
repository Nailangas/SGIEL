<?php
declare(strict_types=1);

// PREPARED ONLY. After independent source review, one authorized run:
// php tests/receipt-presentation-diagnostic.php
// Synthetic CGI sessions are NOT a real login or live application acceptance.
// Retains one synthetic PDF in ignored storage for HUMAN PDF visual review.
// No browser/rasterizer probing, installs, network, bootstrap execution or real DB.
$root = dirname(__DIR__);
function fixturePathKey(string $path): string {
    return PHP_OS_FAMILY === 'Windows' ? strtolower(str_replace('\\', '/', $path)) : $path;
}
function ownedFixture(string $ownedRoot, string $dir, string $name, string $nonce): string {
    $canonicalRoot = $ownedRoot === '' ? false : realpath($ownedRoot);
    $canonicalDir = $dir === '' ? false : realpath($dir);
    if ($canonicalRoot === false || $canonicalDir === false || !is_dir($canonicalRoot) || !is_dir($canonicalDir)
        || preg_match('/^sgiel-receipt-presentation-[a-f0-9]{16}$/D', $name) !== 1
        || preg_match('/^[a-f0-9]{64}$/D', $nonce) !== 1
        || fixturePathKey($ownedRoot) !== fixturePathKey($canonicalRoot)
        || fixturePathKey($dir) !== fixturePathKey($canonicalDir)
        || fixturePathKey(dirname($canonicalDir)) !== fixturePathKey($canonicalRoot)
        || basename($canonicalDir) !== $name
        || str_starts_with(fixturePathKey($canonicalDir) . '/', fixturePathKey(realpath(dirname(__DIR__))) . '/')) {
        throw new RuntimeException('Isolated fixture required.');
    }
    return $canonicalDir;
}
if (getenv('SGIEL_RECEIPT_CHILD') === '1') {
    define('BASE_PATH', '');
    $ownedRoot = (string)getenv('SGIEL_RECEIPT_ROOT');
    $name = (string)getenv('SGIEL_RECEIPT_NAME');
    $nonce = (string)getenv('SGIEL_RECEIPT_NONCE');
    $dir = ownedFixture($ownedRoot, (string)getenv('SGIEL_RECEIPT_DIR'), $name, $nonce);
    $session = json_decode(file_get_contents($dir . '/session.json'), true, 512, JSON_THROW_ON_ERROR);
    $ownership = $session['_receipt_fixture'] ?? null;
    // Established infant/tutor cooperative ownership protocol, not a hostile-user sandbox.
    if (!is_array($ownership) || ($ownership['root'] ?? null) !== fixturePathKey($ownedRoot)
        || ($ownership['dir'] ?? null) !== fixturePathKey($dir) || ($ownership['name'] ?? null) !== $name
        || !is_string($ownership['nonce'] ?? null) || !hash_equals($nonce, $ownership['nonce'])) {
        throw new RuntimeException('Fixture ownership mismatch.');
    }
    require_once $root . '/vendor/autoload.php';
    require_once $root . '/models/Usuario.php';
    require_once $root . '/models/WeeklyLiquidation.php';
    require_once $root . '/middleware/AuthMiddleware.php';
    require_once $root . '/controllers/LiquidationController.php';
    require_once $root . '/services/PdfService.php';
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    final class Database {
        public static function getConexion(): PDO { return $GLOBALS['db']; }
    }
    // Only actual helper declarations: never execute bootstrap includes/configuration.
    // dirname(__DIR__) in these declarations resolves to this repository's views.
    $source = file_get_contents($root . '/config/bootstrap.php');
    $start = strpos($source, 'function escape(');
    if ($start === false || !str_contains(substr($source, $start), 'function renderPdf(')) {
        throw new RuntimeException('Helper boundary missing.');
    }
    eval(substr($source, $start));
    $_SESSION = $session;
    register_shutdown_function(static function () use ($dir): void {
        file_put_contents($dir . '/session.json', json_encode($_SESSION, JSON_THROW_ON_ERROR));
    });
    $routes = require $root . '/config/routes.php';
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path !== '/liquidacion/recibo' || $_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new RuntimeException('Unsupported diagnostic route.');
    }
    [$action, $roles] = $routes[$path]['GET'];
    if ($action !== 'liquidationReceipt' || $roles !== ['SuperAdmin']) throw new RuntimeException('Receipt route changed.');
    $user = (new AuthMiddleware(new Usuario($db)))->requireUser($roles);
    (new LiquidationController(new WeeklyLiquidation($db), $db))->receipt($user);
    exit;
}
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$checks = $failures = 0;
// Limited to this diagnostic's known uncompressed Dompdf structure, not a general PDF parser.
function diagnosticPdfGeometry(string $pdf): array {
    $pages = preg_match_all('~/Type\s*/Page(?=[\s/<>\[\](){}%]|$)~', $pdf);
    preg_match_all('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([\d.]+)\s+([\d.]+)\s*\]~', $pdf, $boxes, PREG_SET_ORDER);
    $a4 = count($boxes) > 0;
    foreach ($boxes as $box) $a4 = $a4 && abs((float)$box[1] - 595.28) < 0.1 && abs((float)$box[2] - 841.89) < 0.1;
    return ['pages' => $pages, 'media_boxes' => count($boxes), 'a4' => $a4];
}
function check(bool $ok, string $label): void {
    ++$GLOBALS['checks'];
    if (!$ok) ++$GLOBALS['failures'];
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
function snapshot(PDO $db): array {
    $state = [];
    foreach (['rol', 'usuario', 'personal_voluntario', 'jornada', 'liquidacion', 'liquidacion_jornada', 'log_auditoria', 'sqlite_sequence'] as $table) {
        $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
function executable(string $name): string {
    $filename = $name . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
    foreach (array_merge([dirname(PHP_BINARY)], explode(PATH_SEPARATOR, (string)getenv('PATH'))) as $directory) {
        $directory = trim($directory, " \t\n\r\0\x0B\"");
        if ($directory === '') continue;
        $candidate = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $filename;
        if (is_file($candidate) && is_executable($candidate)) return (string)realpath($candidate);
    }
    throw new RuntimeException($name . ' unavailable.');
}
function runProcess(array $command, string $cwd, ?array $env = null): array {
    $process = null; $pipes = [];
    try {
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd, $env);
        if (!is_resource($process)) throw new RuntimeException('Cannot start diagnostic process.');
        fclose($pipes[0]); unset($pipes[0]);
        $stdout = stream_get_contents($pipes[1]); fclose($pipes[1]); unset($pipes[1]);
        $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]); unset($pipes[2]);
        $exit = proc_close($process); $process = null;
        return [$exit, $stdout, $stderr];
    } finally {
        foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
        if (is_resource($process)) { proc_terminate($process); proc_close($process); }
    }
}
function childFailure(int $exit, string $stderr, string $headers, string $output, string $body): void {
    $sanitize = static function (string $text, int $limit): string {
        foreach (['USERPROFILE', 'HOME'] as $key) {
            $home = (string)getenv($key);
            if ($home !== '') $text = str_ireplace($home, '[user-home]', $text);
        }
        $text = preg_replace('/^(Set-Cookie|Cookie|Authorization):[^\r\n]*/mi', '$1: [redacted]', $text);
        $text = preg_replace('/\b(?:password(?:_hash|_binding)?|csrf|session(?:_id)?|nonce|token)\b\s*[=:]\s*(?:"[^"]*"|\'[^\']*\'|[^\s,;]+)/i', '[redacted-field]', $text);
        $text = preg_replace('/\b[a-f0-9]{64}\b|\$2[ayb]\$[^\s"\'<>]+/i', '[redacted-token]', $text);
        return substr($text, 0, $limit);
    };
    $fatal = '[no PHP fatal/parse/uncaught error text found]';
    // Never dump a PDF or receipt body; extract only a PHP error suffix.
    if (!str_starts_with($body, '%PDF-')) {
        $plain = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if (preg_match('/(?:Fatal error|Parse error|Uncaught\s+[A-Za-z_\\\\][A-Za-z0-9_\\\\]*)(?::|\b)/i', $plain, $match, PREG_OFFSET_CAPTURE)) {
            $fatal = substr($plain, $match[0][1]);
        }
    }
    echo 'DIAGNOSTIC ' . json_encode([
        'child_exit' => $exit, 'stderr' => $sanitize($stderr, 2048),
        'header_block' => $sanitize($headers, 2048), 'output_length' => strlen($output),
        'body_php_error' => $sanitize($fatal, 1500),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
}
function request(): array {
    global $root, $dir, $ownedRoot, $name, $nonce;
    $uri = '/liquidacion/recibo?id=1&pdf=1';
    $env = [
        'SGIEL_RECEIPT_CHILD' => '1', 'SGIEL_RECEIPT_DIR' => $dir,
        'SGIEL_RECEIPT_ROOT' => $ownedRoot, 'SGIEL_RECEIPT_NAME' => $name, 'SGIEL_RECEIPT_NONCE' => $nonce,
        'REDIRECT_STATUS' => '1', 'GATEWAY_INTERFACE' => 'CGI/1.1',
        'SCRIPT_FILENAME' => __FILE__, 'SCRIPT_NAME' => '/receipt-presentation-diagnostic.php',
        'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'QUERY_STRING' => 'id=1&pdf=1',
        'CONTENT_LENGTH' => '0', 'SERVER_PROTOCOL' => 'HTTP/1.1', 'SERVER_NAME' => 'fixture.invalid',
        'SERVER_PORT' => '80', 'REMOTE_ADDR' => '127.0.0.1', 'SystemRoot' => (string)getenv('SystemRoot'),
        'TEMP' => $dir, 'TMP' => $dir, 'TMPDIR' => $dir,
    ];
    [$exit, $output, $stderr] = runProcess([executable('php-cgi'), '-d', 'display_errors=stderr', '-d', 'log_errors=0'], $root, $env);
    check($exit === 0 && $stderr === '', 'CGI exit=0, exact empty stderr');
    if (!preg_match('/\r?\n\r?\n/', $output, $separator, PREG_OFFSET_CAPTURE)) {
        childFailure($exit, $stderr, '', $output, $output);
        throw new RuntimeException('Missing CGI headers.');
    }
    $raw = substr($output, 0, $separator[0][1]);
    $headers = [];
    foreach (preg_split('/\r?\n/', $raw) as $line) {
        if (!str_contains($line, ':')) throw new RuntimeException('Malformed CGI header.');
        [$key, $value] = explode(':', $line, 2); $headers[strtolower($key)] = trim($value);
    }
    $status = isset($headers['status']) ? (int)$headers['status'] : 200;
    $body = substr($output, $separator[0][1] + strlen($separator[0][0]));
    if ($exit !== 0 || $stderr !== '' || $status >= 500
        || ($status === 200 && (($headers['content-type'] ?? '') !== 'application/pdf' || !str_starts_with($body, '%PDF-')))) {
        childFailure($exit, $stderr, $raw, $output, $body);
    }
    return [$status, $headers, $body];
}
function removeOwnedTemp(string $dir): void {
    // Only the freshly created canonical/nonce-guarded fixture tree, never artifacts.
    foreach (new DirectoryIterator($dir) as $entry) {
        if ($entry->isDot()) continue;
        if ($entry->isDir() && !$entry->isLink()) removeOwnedTemp($entry->getPathname());
        elseif (!unlink($entry->getPathname())) throw new RuntimeException('Owned temporary file cleanup failed.');
    }
    if (!rmdir($dir)) throw new RuntimeException('Owned temporary directory cleanup failed.');
}
$dir = null; $db = null; $ownsTemp = false;
try {
    $ownedRoot = realpath(sys_get_temp_dir());
    if ($ownedRoot === false) throw new RuntimeException('System temporary root unavailable.');
    $name = 'sgiel-receipt-presentation-' . bin2hex(random_bytes(8));
    $nonce = bin2hex(random_bytes(32));
    $dir = $ownedRoot . DIRECTORY_SEPARATOR . $name;
    if (!mkdir($dir, 0700)) throw new RuntimeException('Cannot create isolated fixture.');
    $dir = ownedFixture($ownedRoot, (string)realpath($dir), $name, $nonce); $ownsTemp = true;
    require_once $root . '/models/WeeklyLiquidation.php';
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("PRAGMA foreign_keys=ON;
    CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico');
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,nombre TEXT,apellido TEXT,dni TEXT,funcion_operativa TEXT,valor_hora NUMERIC,activo INTEGER);
    INSERT INTO personal_voluntario VALUES(1,'Synthetic','PDF01','00000000','Cocina y Comedor',12.50,1);
    CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY AUTOINCREMENT,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,hora_salida TEXT,horas_trabajadas NUMERIC,estado_jornada TEXT);
    INSERT INTO jornada VALUES(1,1,'2026-01-05','08:00:00','10:00:00',2,'Cerrada'),(2,1,'2026-01-06','08:00:00','09:30:00',1.5,'Regularizada');
    CREATE TABLE liquidacion(id_liquidacion INTEGER PRIMARY KEY AUTOINCREMENT,id_voluntario INTEGER,fecha_desde TEXT,fecha_hasta TEXT,total_horas_liquidadas NUMERIC,tarifa_hora_congelada NUMERIC,monto_total NUMERIC,fecha_emision TEXT DEFAULT '2026-01-08 12:00:00');
    CREATE TABLE liquidacion_jornada(id_liquidacion INTEGER NOT NULL REFERENCES liquidacion,id_jornada INTEGER NOT NULL UNIQUE REFERENCES jornada,fecha TEXT NOT NULL,hora_entrada TEXT NOT NULL,hora_salida TEXT,horas_trabajadas NUMERIC NOT NULL,estado_jornada TEXT NOT NULL,PRIMARY KEY(id_liquidacion,id_jornada));
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);");
    $hash = password_hash('Synthetic-diagnostic-only', PASSWORD_DEFAULT);
    $insert = $db->prepare('INSERT INTO usuario VALUES(?,?,?,?,1,0)');
    foreach ([1, 2] as $id) $insert->execute([$id, $id, 'synthetic-' . $id, $hash]);
    $insert = null;
    $model = new WeeklyLiquidation($db);
    $id = $model->emit(1, '2026-01-05', '2026-01-07', 1);
    check($id === 1 && array_column($model->receipt($id)['desglose'], 'id_jornada') === [1, 2], 'actual model issued fixture with exactly two eligible journeys');
    $ownership = ['_receipt_fixture' => ['root' => fixturePathKey($ownedRoot), 'dir' => fixturePathKey($dir), 'name' => $name, 'nonce' => $nonce]];
    foreach (['guest' => null, 'nonSuperAdmin' => 2, 'SuperAdmin' => 1] as $label => $userId) {
        $session = $ownership;
        if ($userId !== null) $session += ['user_id' => $userId, 'password_binding' => hash('sha256', $hash)];
        file_put_contents($dir . '/session.json', json_encode($session, JSON_THROW_ON_ERROR));
        $before = snapshot($db);
        [$status, $headers, $body] = request();
        check(snapshot($db) === $before && !$db->inTransaction(), $label . ' receipt GET preserves all rows/audit/sequences');
        check(json_decode(file_get_contents($dir . '/session.json'), true, 512, JSON_THROW_ON_ERROR) === $session, $label . ' synthetic session unchanged');
        if ($userId === null) {
            check($status === 303 && ($headers['location'] ?? '') === '/login' && $body === '', 'guest exact redirect and empty body');
        } elseif ($userId === 2) {
            check($status === 403 && !isset($headers['location']) && $body === 'Acceso denegado.', 'nonSuperAdmin exact 403/body, no redirect');
        } else {
            $valid = $status === 200 && !isset($headers['location']) && ($headers['content-type'] ?? '') === 'application/pdf'
                && ($headers['content-disposition'] ?? '') === 'attachment; filename="recibo_liquidacion_000001.pdf"'
                && ($headers['content-length'] ?? '') === (string)strlen($body)
                && str_starts_with($body, '%PDF-') && str_ends_with(trim($body), '%%EOF')
                && !preg_match('/<!doctype html|<html\b/i', $body);
            check($valid, 'SuperAdmin actual PDF status/type/disposition/filename/length, no HTML');
            if (!$valid) throw new RuntimeException('No valid PDF to preserve.');
            $artifactDir = $root . '/storage/receipt-presentation-diagnostic';
            if (is_link($root . '/storage') || is_link($artifactDir)) throw new RuntimeException('Artifact symlinks not allowed.');
            if (!is_dir($artifactDir) && !mkdir($artifactDir, 0700)) throw new RuntimeException('Cannot create artifact directory.');
            $artifact = $artifactDir . '/synthetic-' . substr($name, -16) . '.pdf';
            if (file_exists($artifact)) @unlink($artifact);
            $file = fopen($artifact, 'xb');
            if ($file === false) throw new RuntimeException('Cannot exclusively create artifact.');
            try { if (fwrite($file, $body) !== strlen($body)) throw new RuntimeException('Incomplete PDF artifact.'); }
            finally { fclose($file); }
            echo 'ARTIFACT ' . $artifact . "\n";
            $geometry = diagnosticPdfGeometry($body);
            check($geometry['a4'], 'actual A4 portrait MediaBoxes=' . $geometry['media_boxes']);
            check($geometry['pages'] > 0, 'actual page objects=' . $geometry['pages'] . ' (no fixed page-count acceptance)');
            [$exit, $text, $stderr] = runProcess([executable('pdftotext'), '-enc', 'UTF-8', '-layout', $artifact, '-'], $dir);
            check($exit === 0 && $stderr === '', 'pdftotext exit=0, exact empty stderr');
            $content = true;
            foreach (['FUNDACIÓN "ESPERANZA DE LUZ"', 'Posadas, Misiones', 'no fiscal', 'PDF01, Synthetic', '000001', '2026-01-08 12:00:00', '2026-01-05', '2026-01-06', '08:00 hs', '10:00 hs', '09:30 hs', 'Cerrada', 'Regularizada', '2.00 hs', '1.50 hs', '3.50 hs', '$12.50', '$43.75', 'Firma del Colaborador/a', 'Firma Dirección'] as $expected) {
                $content = $content && str_contains($text, $expected);
            }
            check($content && !str_contains($text, 'Detalle histórico no disponible.') && !str_contains($text, 'Descargar PDF') && !str_contains($text, 'Volver a liquidaciones'), 'actual PDF extracted content: two journeys, aggregates, letterhead/signature text, no UI');
            echo "VISUAL UNAVAILABLE: rasterization not attempted; retained PDF requires independent human review, including signature placement and pagination. Text presence is not visual acceptance.\n";
        }
    }
} catch (Throwable $error) {
    // Do not dump process output, sessions, bindings or credentials.
    check(false, get_class($error) . ': ' . $error->getMessage());
} finally {
    $model = null; $db = null;
    if ($ownsTemp) {
        try {
            ownedFixture($ownedRoot, $dir, $name, $nonce);
            removeOwnedTemp($dir);
            check(!file_exists($dir), 'owned temporary SQLite/session/cache tree removed');
        } catch (Throwable $error) { check(false, 'cleanup failed; retained scratch: ' . $dir); }
    }
}
echo 'CHECKS ' . $checks . ' FAILURES ' . $failures . "\n";
exit($failures ? 1 : 0);
