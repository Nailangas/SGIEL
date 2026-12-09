<?php
declare(strict_types=1);

// Dedicated CU44 acceptance: php tests/annual-report-pdf.php [--retain-pdf=storage/annual-report-presentation-diagnostic/NAME.pdf].
// Default: cleanup only. Retention is opt-in after all functional assertions pass.
// Only synthetic SQLite and loopback; never bootstrap/Database/AI generation.
$root = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    require $root . '/vendor/autoload.php';
    foreach (['models/Usuario.php', 'middleware/AuthMiddleware.php', 'models/AnnualReportAI.php', 'controllers/AnnualReportController.php'] as $file) require $root . '/' . $file;
    require $root . '/services/PdfService.php';
    function redirectTo(string $path): never { header('Location: ' . $path, true, 303); exit; }
    function destroyWebSession(): void { $_SESSION = []; }
    $db = new PDO('sqlite:' . getenv('CU44_DB'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $actor = (int)($_GET['actor'] ?? 1);
    $_SESSION = $actor === 0 ? [] : ['user_id' => $actor, 'password_binding' => hash('sha256', 'synthetic-binding')];
    $routes = require $root . '/config/routes.php';
    $user = (new AuthMiddleware(new Usuario($db)))->requireUser($routes['/memoria-anual/pdf']['GET'][1]);
    if (isset($_GET['legacy'])) {
        $html = '<h1>Legacy consumer</h1><p>Unchanged content</p>';
        if ($_GET['legacy'] === 'inline') PdfService::renderHtml($html, 'legacy.pdf', 'landscape', false);
        PdfService::render($html, 'legacy.pdf', true);
    }
    (new AnnualReportController(new AnnualReportAI($db), $db))->downloadPdf($user);
    return;
}

// Validate before creating any fixture or output. Only a direct PDF child of the
// designated repository directory is accepted; no traversal, absolute paths or symlinks.
$retainPath = null;
$args = array_slice($argv, 1);
if ($args === ['--help']) {
    echo "Usage: php tests/annual-report-pdf.php [--retain-pdf=storage/annual-report-presentation-diagnostic/NAME.pdf]\n";
    echo "Default: temporary cleanup, no retained PDF. Retains only the exact approved synthetic 2026 response after all assertions pass.\n";
    exit(0);
}
if ($args !== []) {
    $prefix = '--retain-pdf=';
    $relative = count($args) === 1 && str_starts_with($args[0], $prefix) ? substr($args[0], strlen($prefix)) : '';
    $valid = preg_match('~\Astorage/annual-report-presentation-diagnostic/[A-Za-z0-9][A-Za-z0-9_-]*\.pdf\z~D', $relative) === 1;
    if ($valid) {
        $cursor = $root;
        foreach (explode('/', $relative) as $part) {
            $cursor .= '/' . $part;
            // Reject symlinks, including dangling links, and noncanonical ancestors.
            if (is_link($cursor) || (file_exists($cursor) && str_replace('\\', '/', (string)realpath($cursor)) !== str_replace('\\', '/', $cursor))) { $valid = false; break; }
        }
        if (file_exists($cursor) && !is_file($cursor)) $valid = false;
    }
    if (!$valid) { fwrite(STDERR, "Invalid retention path.\n"); exit(2); }
    $retainPath = $root . '/' . $relative;
}

$approvedPdf = null; $approvedPages = null;
$checks = 0; $failures = 0;
function check(bool $ok, string $label): void {
    global $checks, $failures;
    ++$checks; if (!$ok) ++$failures;
    echo ($ok ? 'PASS: ' : 'FAIL: ') . $label . "\n";
}
function request(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 20, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROXY => '']);
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException(curl_error($ch));
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = [];
    foreach (explode("\r\n", substr($raw, 0, $size)) as $line) if (str_contains($line, ':')) { [$key, $value] = explode(':', $line, 2); $headers[strtolower($key)] = trim($value); }
    return [curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $headers, substr($raw, $size)];
}
function snapshot(PDO $db): string {
    $state = [];
    foreach (['rol', 'usuario', 'memoria_anual_ia', 'log_auditoria', 'sqlite_sequence'] as $table) $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
    return serialize($state);
}
function pdftotextExecutable(): string {
    $name = PHP_OS_FAMILY === 'Windows' ? 'pdftotext.exe' : 'pdftotext';
    $paths = explode(PATH_SEPARATOR, (string)getenv('PATH'));
    if (PHP_OS_FAMILY === 'Windows') $paths[] = 'C:\\laragon\\bin\\git\\mingw64\\bin';
    foreach ($paths as $directory) {
        if ($directory === '') continue;
        $candidate = rtrim($directory, "\\/") . DIRECTORY_SEPARATOR . $name;
        if (is_file($candidate) && is_executable($candidate)) return $candidate;
    }
    throw new RuntimeException('pdftotext executable not found.');
}
function pdfText(string $binary, string $tmp): string {
    file_put_contents($tmp . '/document.pdf', $binary);
    $p = proc_open([pdftotextExecutable(), '-enc', 'UTF-8', '-layout', $tmp . '/document.pdf', '-'], [['pipe','r'], ['pipe','w'], ['pipe','w']], $pipes, $tmp);
    if (!is_resource($p)) throw new RuntimeException('pdftotext process could not start.');
    fclose($pipes[0]); $text = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
    if (proc_close($p) !== 0 || $err !== '') throw new RuntimeException('pdftotext: ' . $err);
    return $text;
}
$tmp = sys_get_temp_dir() . '/sgiel-cu44-' . bin2hex(random_bytes(8));
mkdir($tmp, 0700); $server = null; $db = null;
try {
    $db = new PDO('sqlite:' . $tmp . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER); CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER); CREATE TABLE memoria_anual_ia (id_memoria INTEGER PRIMARY KEY AUTOINCREMENT, anio_ejercicio INTEGER UNIQUE, texto_final_editado TEXT, estado_documento TEXT, fecha_hora_aprobacion TEXT, tipo_plantilla TEXT DEFAULT "memoria_anual_dgpjrp", periodo_mes INTEGER DEFAULT 0); CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, detalle TEXT); CREATE TABLE annual_report_reopenings (id INTEGER PRIMARY KEY AUTOINCREMENT, report_id INTEGER, year INTEGER, version INTEGER, report_json TEXT, reason TEXT, actor_id INTEGER, reopened_at TEXT); CREATE TABLE report_evidence (report_id INTEGER, epoch INTEGER, attachment_id INTEGER); CREATE TABLE report_attachment_selection (report_id INTEGER, epoch INTEGER, attachment_id INTEGER); CREATE TABLE report_attachment (id INTEGER PRIMARY KEY AUTOINCREMENT, report_id INTEGER, epoch INTEGER, filename TEXT, mime TEXT, payload BLOB); CREATE TABLE insurance_policy_attachment (id INTEGER PRIMARY KEY AUTOINCREMENT, policy_id INTEGER, filename TEXT, mime TEXT, payload BLOB); CREATE TABLE poliza_seguro (id_poliza INTEGER PRIMARY KEY)');
    $db->exec("INSERT INTO rol VALUES (1,'Directora'),(2,'Personal Pedagogico'); INSERT INTO usuario VALUES (1,1,1,'synthetic-binding',0),(2,2,1,'synthetic-binding',0),(3,1,0,'synthetic-binding',0); INSERT INTO personal_voluntario VALUES (1,1,'Directora',1)");
    $insert = $db->prepare('INSERT INTO memoria_anual_ia (anio_ejercicio,texto_final_editado,estado_documento,fecha_hora_aprobacion) VALUES (?,?,?,?)');
    $long = "CU44 INICIO — Educación y nutrición\n" . str_repeat("Actividad institucional sintética verificada.\n", 140) . 'CU44 FIN <script>MARCA_LITERAL</script>';
    foreach ([[2026,$long,'Aprobado Oficial','2026-12-31 12:00:00'],[2025,'BORRADOR PRIVADO','Borrador Preliminar',''],[2024,'','Aprobado Oficial','2024-12-31'],[2023,"UTF8 inválido \xC3\x28",'Aprobado Oficial','2023-12-31'],[2022,'Fecha escapada','Aprobado Oficial','<b>FECHA_LITERAL</b>']] as $row) $insert->execute($row);
    $before = snapshot($db);
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error); if (!$socket) throw new RuntimeException($error);
    $address = stream_socket_get_name($socket, false); fclose($socket);
    $env = ['PATH' => getenv('PATH') ?: '', 'SYSTEMROOT' => getenv('SYSTEMROOT') ?: '', 'WINDIR' => getenv('WINDIR') ?: '', 'TEMP' => $tmp, 'TMP' => $tmp, 'CU44_DB' => $tmp . '/fixture.sqlite'];
    $server = proc_open([PHP_BINARY, '-S', $address, __FILE__], [['pipe','r'], ['file',$tmp . '/out','a'], ['file',$tmp . '/err','a']], $pipes, $tmp, $env);
    if (!is_resource($server)) throw new RuntimeException('Server startup failed'); fclose($pipes[0]);
    $ready = false;
    for ($i = 0; $i < 100; ++$i) { $s = @stream_socket_client('tcp://' . $address, $e, $m, .1); if ($s) { fclose($s); $ready = true; break; } usleep(50000); }
    if (!$ready) throw new RuntimeException('Server readiness timeout');
    $url = 'http://' . $address . '/memoria-anual/pdf?';
    foreach ([[0,303,''],[2,403,'Acceso denegado.'],[3,303,'']] as [$actor,$code,$body]) {
        [$status,$h,$b] = request($url . 'anio=2026&actor=' . $actor);
        check($status === $code && $b === $body && ($code !== 303 || ($h['location'] ?? '') === '/login'), 'authorization actor ' . $actor . ': exact status/body/location');
        check(snapshot($db) === $before, 'authorization preserves all rows and counters');
    }
    foreach ([2025,2030] as $year) {
        [$s,$h,$b] = request($url . 'anio=' . $year);
        check($s === 404 && $b === 'Memoria aprobada no encontrada.' && !str_contains($h['content-type'] ?? '', 'application/pdf'), 'draft/missing rejected ' . $year);
        check(snapshot($db) === $before, 'rejection preserves all rows and counters');
    }
    foreach ([2026,2024,2023,2022] as $year) {
        [$s,$h,$b] = request($url . 'anio=' . $year);
        check($s === 200 && str_starts_with($b, '%PDF-') && str_ends_with(trim($b), '%%EOF'), 'actual complete PDF ' . $year);
        check(($h['content-type'] ?? '') === 'application/pdf' && ($h['content-disposition'] ?? '') === 'attachment; filename="memoria_anual_' . $year . '.pdf"' && (int)($h['content-length'] ?? 0) === strlen($b), 'download headers ' . $year);
        check(str_contains($h['cache-control'] ?? '', 'no-store') && str_contains($h['cache-control'] ?? '', 'private') && ($h['pragma'] ?? '') === 'no-cache', 'sensitive no-store headers ' . $year);
        $text = pdfText($b, $tmp);
        check((bool)preg_match('/EJERCICIO\\s+' . $year . '/', $text) && (bool)preg_match('/Dirección\\s+General/', $text), 'institutional content ' . $year);
        $pages = array_values(array_filter(explode("\f", $text), static fn($p) => trim($p) !== ''));
        if ($year === 2026) { $approvedPdf = $b; $approvedPages = count($pages); }
        $folio = true; foreach ($pages as $n => $page) $folio = $folio && str_contains($page, 'Página ' . ($n + 1) . ' de ' . count($pages));
        check($folio && ($year !== 2026 || count($pages) > 1), 'every actual page numbered ' . $year);
        if ($year === 2026) check(str_contains($text, 'CU44 INICIO') && str_contains($text, 'CU44 FIN <script>MARCA_LITERAL</script>') && !str_contains($text, 'BORRADOR PRIVADO'), 'long escaped content complete');
        if ($year === 2024) check(!str_contains($text, 'CU44 INICIO'), 'empty stored approved content keeps existing shell contract');
        if ($year === 2023) check(!str_contains($text, 'UTF8 inválido'), 'malformed UTF8 preserves existing htmlspecialchars omission contract');
        if ($year === 2022) check(str_contains($text, '<b>FECHA_LITERAL</b>'), 'approval metadata escaped literally');
        check(snapshot($db) === $before, 'download read-only including counters ' . $year);
    }
    foreach (['download','inline'] as $mode) {
        [$s,$h,$b] = request($url . 'legacy=' . $mode);
        $text = pdfText($b, $tmp);
        check($s === 200 && str_contains($text,'Legacy consumer') && str_contains($text,'Unchanged content') && !str_contains($text,'Página'), 'legacy consumer content and no opt-in folio ' . $mode);
        check(($h['content-disposition'] ?? '') === ($mode === 'inline' ? 'inline' : 'attachment') . '; filename="legacy.pdf"', 'legacy disposition ' . $mode);

    }
    check(snapshot($db) === $before, 'all requests preserve synthetic state');
    $log = file_get_contents($tmp . '/err');
    check(!preg_match('/PHP (Warning|Fatal|Deprecated|Notice)|Uncaught/', $log) && file_get_contents($tmp . '/out') === '', 'server stdout empty and no PHP diagnostics');
    if ($failures === 0 && $retainPath !== null) {
        if ($approvedPdf === null) throw new RuntimeException('Approved synthetic PDF response missing.');
        $directory = dirname($retainPath);
        if (!is_dir($directory) && !mkdir($directory, 0700)) throw new RuntimeException('Cannot create retention directory.');
        if (file_put_contents($retainPath, $approvedPdf) !== strlen($approvedPdf)) throw new RuntimeException('Cannot retain complete approved PDF response.');
        echo 'RETAINED: ' . $relative . "\nSHA256: " . hash('sha256', $approvedPdf) . "\nBYTES: " . strlen($approvedPdf) . "\nPAGES: " . $approvedPages . "\n";
    }
} catch (Throwable $e) { ++$failures; fwrite(STDERR, $e->getMessage() . "\n"); }
finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    $insert = null; $db = null;
    foreach (new DirectoryIterator($tmp) as $file) if (!$file->isDot()) unlink($file->getPathname());
    rmdir($tmp);
}
echo "CHECKS: $checks\nFAILURES: $failures\n";
exit($failures ? 1 : 0);
