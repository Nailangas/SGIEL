<?php
declare(strict_types=1);
// Usage: php tests/pdf01-receipt-diagnostic.php [--help]
// One isolated diagnostic; retains all artifacts in a random system-temp directory.
if (PHP_SAPI === 'cli-server') {
    require_once __DIR__.'/../models/WeeklyLiquidation.php';
    require_once __DIR__.'/../controllers/LiquidationController.php';
    require_once __DIR__.'/../services/PdfService.php';
    require_once __DIR__.'/../vendor/autoload.php';
    define('BASE_PATH', '/sgiel');
    function escape(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
    // Fixture adapter mirrors bootstrap's view/PDF helper without loading bootstrap.
    function renderPdf(string $view, array $data = [], string $filename = 'documento.pdf', string $orientation = 'portrait', bool $attachment = true, bool $pageNumbers = true): void {
        if ($view !== 'liquidation/receipt') throw new LogicException('Unexpected view');
        extract($data, EXTR_SKIP);
        ob_start(); require __DIR__.'/../views/liquidation/receipt.php'; $html = ob_get_clean();
        if ($html === false || trim($html) === '') throw new RuntimeException('Empty PDF template');
        PdfService::renderHtml($html, $filename, $orientation, $attachment, $pageNumbers);
    }
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    // Same synthetic data and schema as tests/pdf01-receipt.php; no application bootstrap.
    $db->exec("CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, nombre TEXT, apellido TEXT, dni TEXT, funcion_operativa TEXT, valor_hora NUMERIC, activo INTEGER);
    CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas NUMERIC, estado_jornada TEXT);
    CREATE TABLE liquidacion (id_liquidacion INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER, fecha_desde TEXT, fecha_hasta TEXT, total_horas_liquidadas NUMERIC, tarifa_hora_congelada NUMERIC, monto_total NUMERIC, fecha_emision TEXT DEFAULT '2026-01-08 12:00:00');
    CREATE TABLE liquidacion_jornada (id_liquidacion INTEGER, id_jornada INTEGER UNIQUE, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas NUMERIC, estado_jornada TEXT);
    CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
    INSERT INTO personal_voluntario VALUES (1,'Synthetic','PDF01','00000000','Cocina y Comedor',12.50,1);
    INSERT INTO jornada VALUES (1,1,'2026-01-05','08:00:00','10:00:00',2,'Cerrada'),(2,1,'2026-01-06','08:00:00','09:30:00',1.5,'Regularizada'),(3,1,'2026-01-07','08:00:00',NULL,0,'Abierta'),(4,1,'2026-01-09','08:00:00',NULL,99,'Inconclusa');");
    $model = new WeeklyLiquidation($db);
    $model->emit(1, '2026-01-05', '2026-01-07', 9);
    if (($_GET['mode'] ?? '') === 'mutated') $db->exec("UPDATE personal_voluntario SET valor_hora=999; UPDATE jornada SET horas_trabajadas=88, hora_salida='23:00:00', estado_jornada='Inconclusa'");
    (new LiquidationController($model, $db))->receipt(['id_usuario' => 9]);
    return;
}
if (PHP_SAPI !== 'cli') { http_response_code(403); exit(1); }
if (($argv[1] ?? '') === '--help' && count($argv) === 2) {
    echo "Usage: php tests/pdf01-receipt-diagnostic.php [--help]\nOne diagnostic; PDF, logs and extracted text retained in system temp.\n";
    exit(0);
}
if (count($argv) !== 1) { fwrite(STDERR, "Invalid arguments; use --help.\n"); exit(2); }
function executable(string $name): ?string {
    $paths = explode(PATH_SEPARATOR, (string)getenv('PATH'));
    if (PHP_OS_FAMILY === 'Windows') $paths[] = 'C:\\laragon\\bin\\git\\mingw64\\bin';
    foreach ($paths as $path) {
        $file = rtrim($path, "\\/").DIRECTORY_SEPARATOR.$name.(PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
        if ($path !== '' && is_file($file) && is_executable($file)) return $file;
    }
    return null;
}
function waitProcess($process, float $seconds): int {
    $deadline = microtime(true) + $seconds;
    do {
        $status = proc_get_status($process);
        if (!$status['running']) { $exit = $status['exitcode']; proc_close($process); return $exit; }
        usleep(100000);
    } while (microtime(true) < $deadline);
    proc_terminate($process); proc_close($process);
    throw new RuntimeException('Process timed out after '.$seconds.' seconds');
}
$root = null; $server = null; $failed = false;
try {
    foreach (['pdo_sqlite','curl'] as $extension) if (!extension_loaded($extension)) throw new RuntimeException('Missing PHP extension: '.$extension);
    if (!function_exists('proc_open')) throw new RuntimeException('Missing proc_open');
    foreach (['vendor/autoload.php','vendor/dompdf/dompdf/src/Dompdf.php','controllers/LiquidationController.php','models/WeeklyLiquidation.php','services/PdfService.php','views/liquidation/receipt.php'] as $path) if (!is_file(__DIR__.'/../'.$path)) throw new RuntimeException('Missing file: '.$path);
    $extractor = executable('pdftotext');
    if ($extractor === null) throw new RuntimeException('Missing pdftotext executable');
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sgiel-pdf01-diagnostic-'.bin2hex(random_bytes(12));
    if (!mkdir($root, 0700)) throw new RuntimeException('Cannot create artifact directory');
    echo "ARTIFACTS: $root\n";
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException('Cannot reserve loopback port: '.$error);
    $address = stream_socket_get_name($socket, false); fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', $address, __FILE__], [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['file', $root.'/server.stdout', 'w'], 2 => ['file', $root.'/server.stderr', 'w']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start fixture server');
    // Wait for server readiness without issuing a diagnostic request.
    $ready = false;
    for ($i = 0; $i < 100; ++$i) {
        $probe = @stream_socket_client('tcp://'.$address, $errno, $error, 0.1);
        if ($probe) { fclose($probe); $ready = true; break; }
        $state = proc_get_status($server); if (!$state['running']) break;
        usleep(100000);
    }
    if (!$ready) throw new RuntimeException('Fixture server not ready');
    $texts = [];
    foreach (['original','mutated'] as $mode) {
        $pdf = fopen($root.'/'.$mode.'.pdf', 'wb');
        if (!$pdf) throw new RuntimeException('Cannot create PDF artifact');
        $curl = curl_init('http://'.$address.'/?id=1&pdf=1&mode='.$mode);
        curl_setopt_array($curl, [CURLOPT_FILE => $pdf, CURLOPT_HEADER => false, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROXY => '', CURLOPT_HEADERFUNCTION => static function ($ch, $line) use ($root, $mode) { file_put_contents($root.'/'.$mode.'.headers', $line, FILE_APPEND); return strlen($line); }]);
        $ok = curl_exec($curl); $error = curl_error($curl); $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        fclose($pdf); unset($curl);
        echo "$mode HTTP: $status; transport: ".($ok ? 'ok' : $error)."\n";
        $bytes = file_get_contents($root.'/'.$mode.'.pdf');
        if (!$ok || $status !== 200 || !str_starts_with($bytes, '%PDF-') || !str_ends_with(trim($bytes), '%%EOF')) { $failed = true; continue; }
        preg_match_all('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([\d.]+)\s+([\d.]+)\s*\]~', $bytes, $boxes, PREG_SET_ORDER);
        $a4 = count($boxes) > 0;
        foreach ($boxes as $box) $a4 = $a4 && abs((float)$box[1]-595.28)<0.1 && abs((float)$box[2]-841.89)<0.1;
        echo "$mode A4: ".($a4 ? 'PASS' : 'FAIL').'; pages='.count($boxes)."\n";
        if (!$a4) $failed = true;
        $proc = proc_open([$extractor,'-enc','UTF-8','-layout',$root.'/'.$mode.'.pdf',$root.'/'.$mode.'.txt'], [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['file',$root.'/'.$mode.'.extract.stdout','w'], 2 => ['file',$root.'/'.$mode.'.extract.stderr','w']], $pipes);
        if (!is_resource($proc)) throw new RuntimeException('Cannot start extractor');
        $exit = waitProcess($proc, 30);
        echo "$mode extractor exit: $exit\n";
        if ($exit !== 0 || !is_file($root.'/'.$mode.'.txt')) { $failed = true; continue; }
        $texts[$mode] = file_get_contents($root.'/'.$mode.'.txt');
        $content = true;
        foreach (['FUNDACIÓN "ESPERANZA DE LUZ"','Posadas, Misiones','no fiscal','05/01/2026','06/01/2026','08:00 hs','10:00 hs','09:30 hs','Cerrada','Regularizada','2.00 hs','1.50 hs','3.50 hs','$12.50','$43.75','Firma del Colaborador/a','Firma Dirección'] as $expected) if (!str_contains($texts[$mode], $expected)) { $content = false; echo "$mode missing: $expected\n"; }
        foreach (['Inconclusa','09/01/2026','Descargar PDF','Volver a liquidaciones'] as $unexpected) if (str_contains($texts[$mode], $unexpected)) { $content = false; echo "$mode unexpected: $unexpected\n"; }
        echo "$mode content: ".($content ? 'PASS' : 'FAIL')."\n"; if (!$content) $failed = true;
    }
    if (count($texts) === 2) {
        echo 'Raw text equal: '.($texts['original'] === $texts['mutated'] ? 'yes' : 'no')."\n";
        $normalized = [];
        foreach ($texts as $mode => $text) {
            $normalized[$mode] = preg_replace('/(?<=Emisión: )\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}:\d{2}/u', '[emission timestamp]', $text, -1, $count);
            echo "$mode emission timestamps: $count\n"; if ($count !== 1) $failed = true;
        }
        $same = $normalized['original'] === $normalized['mutated'];
        echo 'Normalized snapshot: '.($same ? 'PASS' : 'FAIL')."\n"; if (!$same) $failed = true;
    } else $failed = true;
} catch (Throwable $e) { $failed = true; fwrite(STDERR, get_class($e).': '.$e->getMessage()."\n"); }
finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    echo "Artifacts retained; fixture server stopped.\n";
}
exit($failed ? 1 : 0);
