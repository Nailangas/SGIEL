<?php
declare(strict_types=1);

// One synthetic 2024 HTTP request. Artifacts remain in a fresh OS-temp directory.
if (PHP_SAPI !== 'cli' || $argc !== 1) {
    fwrite(STDERR, "CLI only; no arguments accepted.\n");
    exit(2);
}
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sgiel-pdf-2024-' . bin2hex(random_bytes(8));
if (!mkdir($tmp, 0700)) { fwrite(STDERR, "Cannot create artifact directory.\n"); exit(1); }
echo "ARTIFACTS: $tmp\n";
$server = null;
$extractor = null;
$exit = 1;
try {
    $db = new PDO('sqlite:' . $tmp . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER); CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER); CREATE TABLE memoria_anual_ia (id_memoria INTEGER PRIMARY KEY AUTOINCREMENT, anio_ejercicio INTEGER UNIQUE, texto_final_editado TEXT, estado_documento TEXT, fecha_hora_aprobacion TEXT, tipo_plantilla TEXT DEFAULT "memoria_anual_dgpjrp", periodo_mes INTEGER DEFAULT 0); CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, detalle TEXT); CREATE TABLE annual_report_reopenings (id INTEGER PRIMARY KEY AUTOINCREMENT, report_id INTEGER, year INTEGER, version INTEGER, report_json TEXT, reason TEXT, actor_id INTEGER, reopened_at TEXT); CREATE TABLE report_evidence (report_id INTEGER, epoch INTEGER, attachment_id INTEGER); CREATE TABLE report_attachment_selection (report_id INTEGER, epoch INTEGER, attachment_id INTEGER); CREATE TABLE report_attachment (id INTEGER PRIMARY KEY AUTOINCREMENT, report_id INTEGER, epoch INTEGER, filename TEXT, mime TEXT, payload BLOB); CREATE TABLE insurance_policy_attachment (id INTEGER PRIMARY KEY AUTOINCREMENT, policy_id INTEGER, filename TEXT, mime TEXT, payload BLOB); CREATE TABLE poliza_seguro (id_poliza INTEGER PRIMARY KEY)');
    $db->exec("INSERT INTO rol VALUES (1,'Directora'),(2,'Personal Pedagogico'); INSERT INTO usuario VALUES (1,1,1,'synthetic-binding',0),(2,2,1,'synthetic-binding',0),(3,1,0,'synthetic-binding',0); INSERT INTO personal_voluntario VALUES (1,1,'Directora',1)");
    $insert = $db->prepare('INSERT INTO memoria_anual_ia (anio_ejercicio,texto_final_editado,estado_documento,fecha_hora_aprobacion) VALUES (?,?,?,?)');
    $insert->execute([2024, '', 'Aprobado Oficial', '2024-12-31']);

    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException('Cannot reserve loopback port');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $env = ['PATH' => getenv('PATH') ?: '', 'SYSTEMROOT' => getenv('SYSTEMROOT') ?: '', 'WINDIR' => getenv('WINDIR') ?: '', 'TEMP' => $tmp, 'TMP' => $tmp, 'CU44_DB' => $tmp . '/fixture.sqlite'];
    $server = proc_open([PHP_BINARY, '-S', $address, $root . '/tests/annual-report-pdf.php'], [['pipe','r'], ['file',$tmp . '/server.stdout','w'], ['file',$tmp . '/server.stderr','w']], $pipes, $tmp, $env);
    if (!is_resource($server)) throw new RuntimeException('Server startup failed');
    fclose($pipes[0]);
    $ready = false;
    for ($i = 0; $i < 100; ++$i) {
        $s = @stream_socket_client('tcp://' . $address, $e, $m, .1);
        if ($s) { fclose($s); $ready = true; break; }
        usleep(50000);
    }
    if (!$ready) throw new RuntimeException('Server readiness timeout');
    $ch = curl_init('http://' . $address . '/memoria-anual/pdf?anio=2024');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 20, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROXY => '']);
    $raw = curl_exec($ch);
    $curlCode = curl_errno($ch);
    $curlError = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    echo 'TRANSPORT_FALSE: ' . ($raw === false ? 'yes' : 'no') . "\nCURL_CODE: $curlCode\nHTTP_STATUS: $status\n";
    file_put_contents($tmp . '/curl.stderr', $curlError);
    if ($raw === false) throw new RuntimeException('HTTP transport failed; see curl.stderr');
    $headers = [];
    foreach (explode("\r\n", substr($raw, 0, $headerSize)) as $line) {
        if (str_contains($line, ':')) { [$key, $value] = explode(':', $line, 2); $headers[strtolower($key)] = trim($value); }
    }
    // Do not persist or display Set-Cookie or other potentially sensitive headers.
    foreach (['content-type', 'content-disposition', 'content-length', 'cache-control', 'pragma'] as $key) echo strtoupper($key) . ': ' . ($headers[$key] ?? '<absent>') . "\n";
    $body = substr($raw, $headerSize);
    if (file_put_contents($tmp . '/document.pdf', $body) !== strlen($body)) throw new RuntimeException('Cannot retain response body');
    echo 'PDF_MAGIC: ' . (str_starts_with($body, '%PDF-') ? 'yes' : 'no') . "\nPDF_BYTES: " . strlen($body) . "\n";

    $name = PHP_OS_FAMILY === 'Windows' ? 'pdftotext.exe' : 'pdftotext';
    $paths = explode(PATH_SEPARATOR, (string)getenv('PATH'));
    if (PHP_OS_FAMILY === 'Windows') $paths[] = 'C:\\laragon\\bin\\git\\mingw64\\bin';
    $binary = null;
    foreach ($paths as $directory) {
        if ($directory === '') continue;
        $candidate = rtrim($directory, "\\/") . DIRECTORY_SEPARATOR . $name;
        if (is_file($candidate) && is_executable($candidate)) { $binary = $candidate; break; }
    }
    if ($binary === null) throw new RuntimeException('pdftotext executable not found');
    // Same arguments and cwd as the acceptance runner; file capture differs from its pipes.
    $extractor = proc_open([$binary, '-enc', 'UTF-8', '-layout', $tmp . '/document.pdf', '-'], [['pipe','r'], ['file',$tmp . '/pdftotext.stdout','w'], ['file',$tmp . '/pdftotext.stderr','w']], $extractPipes, $tmp);
    if (!is_resource($extractor)) throw new RuntimeException('pdftotext process could not start');
    fclose($extractPipes[0]);
    $deadline = microtime(true) + 20;
    do {
        $state = proc_get_status($extractor);
        if (!$state['running']) break;
        usleep(50000);
    } while (microtime(true) < $deadline);
    if ($state['running']) {
        file_put_contents($tmp . '/pdftotext.exit', "timeout\n");
        throw new RuntimeException('pdftotext timeout');
    }
    $code = $state['exitcode'];
    proc_close($extractor);
    $extractor = null;
    file_put_contents($tmp . '/pdftotext.exit', (string)$code . "\n");
    $text = file_get_contents($tmp . '/pdftotext.stdout');
    $err = file_get_contents($tmp . '/pdftotext.stderr');
    if ($text === false || $err === false) throw new RuntimeException('Cannot read extraction artifacts');
    $pages = array_values(array_filter(explode("\f", $text), static fn($page) => trim($page) !== ''));
    echo "PDFTOTEXT_EXIT: $code\nPDFTOTEXT_STDOUT_BYTES: " . strlen($text) . "\nPDFTOTEXT_STDERR_BYTES: " . strlen($err) . "\nPAGES: " . count($pages) . "\n";
    echo 'EXTRACTED_2024: ' . (preg_match('/EJERCICIO\s+2024/', $text) ? 'yes' : 'no') . "\n";
    $exit = ($status === 200 && str_starts_with($body, '%PDF-') && $code === 0 && $err === '') ? 0 : 1;
} catch (Throwable $e) {
    fwrite(STDERR, 'DIAGNOSTIC: ' . $e->getMessage() . "\n");
} finally {
    if (is_resource($extractor)) { proc_terminate($extractor); proc_close($extractor); }
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
}
exit($exit);
