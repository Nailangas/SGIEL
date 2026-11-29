<?php
declare(strict_types=1);
// Official templates and annual institutional service with synthetic data only.
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../services/PdfService.php';
function escape(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

$checks = 0; $failures = 0;
function checkPdf(bool $ok, string $label): void {
    global $checks, $failures;
    ++$checks; if (!$ok) ++$failures;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
function documentHtml(string $case): string {
    $rows = [];
    for ($i = 1; $i <= 100; ++$i) {
        $marker = sprintf('MARKER%04d', $i);
        if ($case === 'receipt') $rows[] = ['fecha'=>$marker,'hora_entrada'=>'08:00','hora_salida'=>'10:00','estado_jornada'=>'Cerrada','horas_trabajadas'=>2];
        if ($case === 'kitchen') $rows[] = ['nombre_espacio'=>$marker,'turno'=>'Manana','presentes'=>3,'estandar'=>2,'especiales'=>1];
        if ($case === 'personnel') $rows[] = ['dni'=>$marker,'apellido'=>'Sintetico','nombre'=>'Prueba','funcion_operativa'=>'Cocina','telefono_whatsapp'=>'000','asignaciones'=>'Sala','activo'=>1];
        if ($case === 'audit') $rows[] = ['fecha_hora'=>'2026-01-02','username'=>'synthetic','accion'=>'Prueba','tabla_afectada'=>'fixture','id_registro_afectado'=>$i,'detalle_cambio'=>$marker,'ip_origen'=>'127.0.0.1'];
    }
    if ($case === 'annual') return PdfService::buildInstitutionalHtml(['year'=>2026,'approved_at'=>'2026-12-31','body'=>implode("\n", array_map(static fn($i)=>sprintf('MARKER%04d contenido institucional sintetico', $i), range(1, 100)))]);
    $r = ['id_liquidacion'=>1,'fecha_emision'=>'2026-01-08','fecha_desde'=>'2026-01-01','fecha_hasta'=>'2026-01-31','apellido'=>'Sintetico','nombre'=>'Prueba','dni'=>'00000000','funcion_operativa'=>'Cocina','desglose'=>$rows,'total_horas_liquidadas'=>200,'tarifa_hora_congelada'=>10,'monto_total'=>2000];
    $isPdf = true; $date = '2026-01-05'; $shift = 'Manana';
    $orden = ['total_presentes'=>300,'raciones_estandar'=>200,'raciones_especiales'=>100,'alertas_dieta'=>[]];
    $breakdown = $rows; $filters = []; $result = ['rows'=>$rows,'total'=>count($rows)];
    $paths = ['receipt'=>'liquidation/receipt.php','kitchen'=>'kitchen/pdf.php','personnel'=>'personnel/pdf_list.php','audit'=>'audit/pdf.php'];
    ob_start();
    try { require __DIR__ . '/../views/' . $paths[$case]; return ob_get_clean(); }
    catch (Throwable $e) { ob_end_clean(); throw $e; }
}
foreach (['receipt','kitchen','personnel','audit','annual'] as $case) {
    $diagnostics = [];
    set_error_handler(static function(int $level, string $message, string $file, int $line) use (&$diagnostics): bool {
        $diagnostics[] = "$level $message at $file:$line"; return true;
    });
    $pdf = ''; $exception = null;
    try { $pdf = PdfService::outputHtmlToString(documentHtml($case), 'portrait', $case === 'annual'); }
    catch (Throwable $e) { $exception = get_class($e) . ': ' . $e->getMessage(); }
    finally { restore_error_handler(); }
    preg_match_all('~/Type\s*/Page\b~', $pdf, $matches);
    $pages = count($matches[0]);
    $decoded = $pdf;
    preg_match_all('~stream\r?\n(.*?)\r?\nendstream~s', $pdf, $streams);
    foreach ($streams[1] as $stream) { $content = @gzuncompress($stream); if ($content !== false) $decoded .= $content; }
    checkPdf($exception === null && str_starts_with($pdf, '%PDF-') && str_ends_with(trim($pdf), '%%EOF'), "$case binary");
    checkPdf($pages >= 2, "$case pages=$pages (expected >=2)");
    checkPdf(str_contains($decoded, 'MARKER0001') && str_contains($decoded, 'MARKER0100'), "$case first and last synthetic rows/text");
    checkPdf($exception === null && $diagnostics === [], "$case PHP diagnostics=" . count($diagnostics));
    if ($exception !== null || $diagnostics !== []) fwrite(STDERR, $case . ': ' . implode('; ', array_merge($exception === null ? [] : [$exception], $diagnostics)) . "\n");
}
echo "CHECKS: $checks\nFAILURES: $failures\n";
exit($failures ? 1 : 0);
