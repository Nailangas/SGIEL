<?php
declare(strict_types=1);
// Usage: php tests/pdf01-receipt.php
// Synthetic in-memory SQLite only; no bootstrap, Database, configuration or server.
require_once __DIR__ . '/../models/WeeklyLiquidation.php';
require_once __DIR__ . '/../services/PdfService.php';
require_once __DIR__ . '/../vendor/autoload.php';
const BASE_PATH = '/sgiel';
function escape(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fixture(): PDO {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, nombre TEXT, apellido TEXT, dni TEXT, funcion_operativa TEXT, valor_hora NUMERIC, activo INTEGER);
    CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas NUMERIC, estado_jornada TEXT);
    CREATE TABLE liquidacion (id_liquidacion INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER, fecha_desde TEXT, fecha_hasta TEXT, total_horas_liquidadas NUMERIC, tarifa_hora_congelada NUMERIC, monto_total NUMERIC, fecha_emision TEXT DEFAULT '2026-01-08 12:00:00');
    CREATE TABLE liquidacion_jornada (id_liquidacion INTEGER, id_jornada INTEGER UNIQUE, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas NUMERIC, estado_jornada TEXT);
    CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
    INSERT INTO personal_voluntario VALUES (1,'Synthetic','PDF01','00000000','Cocina y Comedor',12.50,1);
    INSERT INTO jornada VALUES (1,1,'2026-01-05','08:00:00','10:00:00',2,'Cerrada'),(2,1,'2026-01-06','08:00:00','09:30:00',1.5,'Regularizada'),(3,1,'2026-01-07','08:00:00',NULL,0,'Abierta'),(4,1,'2026-01-09','08:00:00',NULL,99,'Inconclusa');");
    return $db;
}
function run(array $args): array {
    $p = proc_open($args, [['pipe','r'],['pipe','w'],['pipe','w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('Cannot start PDF verification process');
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]); return [proc_close($p),$out,$err];
}
function pdftotextExecutable(): string {
    $name = PHP_OS_FAMILY === 'Windows' ? 'pdftotext.exe' : 'pdftotext';
    $paths = explode(PATH_SEPARATOR, (string) getenv('PATH'));
    if (PHP_OS_FAMILY === 'Windows') $paths[] = 'C:\\laragon\\bin\\git\\mingw64\\bin';
    foreach ($paths as $directory) {
        if ($directory === '') continue;
        $candidate = rtrim($directory, "\\/") . DIRECTORY_SEPARATOR . $name;
        if (is_file($candidate) && is_executable($candidate)) return $candidate;
    }
    throw new RuntimeException('pdftotext executable not found.');
}
function receiptHtml(array $r): string {
    $isPdf = true; ob_start(); require __DIR__ . '/../views/liquidation/receipt.php'; return ob_get_clean();
}
if (($argv[1] ?? '') === '--render-fixture') {
    $db = fixture(); $m = new WeeklyLiquidation($db); $m->emit(1,'2026-01-05','2026-01-07',9);
    if (($argv[2] ?? '') === 'mutated') $db->exec("UPDATE personal_voluntario SET valor_hora=999; UPDATE jornada SET horas_trabajadas=88, hora_salida='23:00:00', estado_jornada='Inconclusa'");
    PdfService::renderHtml(receiptHtml($m->receipt(1)), 'recibo_liquidacion_000001.pdf', 'portrait', true);
}
$checks = 0; $failures = 0; $tmp = null;
function check(bool $ok, string $label): void {
    global $checks,$failures; ++$checks; if (!$ok) ++$failures;
    echo ($ok ? 'PASS: ' : 'FAIL: ') . $label . "\n";
}
try {
    $db = fixture(); $m = new WeeklyLiquidation($db);
    $m->emit(1,'2026-01-05','2026-01-07',9); $r = $m->receipt(1);
    check(array_column($r['desglose'],'id_jornada') === [1,2] && (float)$r['total_horas_liquidadas'] === 3.5 && (float)$r['tarifa_hora_congelada'] === 12.5 && (float)$r['monto_total'] === 43.75, 'public receipt closed/regularized membership and frozen aggregates');
    $snapshot = static function () use ($db): array {
        $state = [];
        foreach (['personal_voluntario','jornada','liquidacion','liquidacion_jornada','log_auditoria','sqlite_sequence'] as $table) $state[$table] = $db->query('SELECT * FROM '.$table.' ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
        return $state;
    };
    $before = $snapshot(); ob_start(); $message = '';
    try { $m->emit(1,'2026-01-09','2026-01-09',9); } catch (DomainException $e) { $message = $e->getMessage(); }
    $out = ob_get_clean();
    check($message === 'No es posible liquidar el período porque existen fichajes inconclusos sin resolver. Diríjase primero a la sección de Regularización de Jornadas (CU-15).' && $out === '' && $snapshot() === $before && !$db->inTransaction(), 'Inconclusa blocks emission exactly without data/audit/counter effects');
    $tmp = sys_get_temp_dir() . '/sgiel-pdf01-' . bin2hex(random_bytes(8));
    if (!mkdir($tmp,0700)) throw new RuntimeException('Cannot create owned temporary directory');
    $texts = [];
    foreach (['original','mutated'] as $mode) {
        [$exit,$pdf,$err] = run([PHP_BINARY,__FILE__,'--render-fixture',$mode]);
        check($exit === 0 && $err === '' && str_starts_with($pdf,'%PDF-') && str_ends_with(trim($pdf),'%%EOF'), 'actual Dompdf binary/no diagnostics: ' . $mode);
        preg_match_all('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([\d.]+)\s+([\d.]+)\s*\]~',$pdf,$boxes,PREG_SET_ORDER);
        $a4 = count($boxes) > 0;
        foreach ($boxes as $box) $a4 = $a4 && abs((float)$box[1]-595.28)<0.1 && abs((float)$box[2]-841.89)<0.1;
        check($a4, 'every actual page A4 portrait (595.28 x 841.89 pt), pages=' . count($boxes) . ': ' . $mode);
        file_put_contents($tmp.'/receipt.pdf',$pdf);
        [$exit,$text,$err] = run([pdftotextExecutable(),'-enc','UTF-8','-layout',$tmp.'/receipt.pdf','-']);
        if ($exit !== 0 || $err !== '') throw new RuntimeException('PDF text extraction unavailable: '.$err);
        $texts[] = $text;
        if (file_put_contents($tmp.'/'.$mode.'.txt', $text) !== strlen($text)) throw new RuntimeException('Cannot capture extracted PDF text');
        $ok = true;
        foreach (['FUNDACIÓN "ESPERANZA DE LUZ"','Posadas, Misiones','no fiscal','05/01/2026','06/01/2026','08:00 hs','10:00 hs','09:30 hs','Cerrada','Regularizada','2.00 hs','1.50 hs','3.50 hs','$12.50','$43.75','Firma del Colaborador/a','Firma Dirección'] as $expected) $ok = $ok && str_contains($text,$expected);
        check($ok && !str_contains($text,'Inconclusa') && !str_contains($text,'09/01/2026') && !str_contains($text,'Descargar PDF') && !str_contains($text,'Volver a liquidaciones'), 'actual PDF letterhead/daily hours/frozen money/signatures; excludes unfinished/UI: '.$mode);
    }
    $original = file_get_contents($tmp.'/original.txt');
    $mutated = file_get_contents($tmp.'/mutated.txt');
    if ($original === false || $mutated === false) throw new RuntimeException('Cannot read captured PDF text');
    echo 'TEXT COMPARISON: original bytes=' . strlen($original) . ', mutated bytes=' . strlen($mutated) . "\n";
    if ($original !== $mutated) {
        $a = explode("\n", $original); $b = explode("\n", $mutated);
        $different = 0;
        for ($i = 0; $i < max(count($a), count($b)); ++$i) {
            if (($a[$i] ?? null) !== ($b[$i] ?? null)) {
                ++$different;
                echo 'TEXT DIFFERENCE line ' . ($i + 1) . ': original=' . json_encode($a[$i] ?? null, JSON_UNESCAPED_UNICODE) . ' mutated=' . json_encode($b[$i] ?? null, JSON_UNESCAPED_UNICODE) . "\n";
            }
        }
        echo 'TEXT DIFFERENT LINES: ' . $different . "\n";
    } else echo "TEXT DIFFERENT LINES: 0\n";
    $normalized = [];
    foreach ($texts as $text) {
        $normalized[] = preg_replace('/(?<=Emisión: )\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}:\d{2}/u', '[emission timestamp]', $text, -1, $count);
        if ($count !== 1) throw new RuntimeException('Expected exactly one PDF emission timestamp');
    }
    check($normalized[0] === $normalized[1], 'actual PDF content unchanged after live rate/hour/state mutations');
} catch (Throwable $e) { ++$failures; fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n"); }
finally {
    if ($tmp !== null && is_dir($tmp)) {
        foreach (['receipt.pdf','original.txt','mutated.txt'] as $file) if (is_file($tmp.'/'.$file)) unlink($tmp.'/'.$file);
        rmdir($tmp);
        check(!is_dir($tmp), 'owned synthetic PDF temporary directory removed');
    }
}
echo "CHECKS: $checks\nFAILURES: $failures\n";
exit($failures ? 1 : 0);
