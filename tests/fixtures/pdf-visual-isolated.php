<?php
declare(strict_types=1);
// Synthetic CLI fixture; production templates/controller and PdfService, no bootstrap.
$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/services/PdfService.php';
function escape(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$family = $argv[1] ?? '';
if ($family === 'annual') {
    require $root . '/models/AnnualReportAI.php';
    require $root . '/controllers/AnnualReportController.php';
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE memoria_anual_ia (anio_ejercicio INTEGER, estado_documento TEXT, texto_final_editado TEXT, fecha_hora_aprobacion TEXT)');
    $q = $db->prepare('INSERT INTO memoria_anual_ia VALUES (?,?,?,?)');
    $q->execute([2026, 'Aprobado Oficial', "INICIO SINTETICO\n" . str_repeat("Actividad institucional sintetica.\n", 80) . 'FIN SINTETICO', '2026-12-31']);
    $_GET['anio'] = '2026';
    (new AnnualReportController(new AnnualReportAI($db), $db))->downloadPdf([]);
    exit;
}
if ($family === 'personnel') {
    $filters = ['estado'=>'0', 'dni'=>'12345678', 'nombre'=>'Ejemplo', 'rol'=>'Pedagogia', 'dia'=>'Lunes', 'turno'=>'Manana'];
    $result = ['rows'=>[['dni'=>'12345678','apellido'=>'Sintetico','nombre'=>'Ejemplo','funcion_operativa'=>'Pedagogia','telefono_whatsapp'=>'000','asignaciones'=>'Sala','activo'=>0]]];
    $view = '/views/personnel/pdf_list.php';
} elseif ($family === 'audit') {
    $filters = ['usuario'=>'ActorSintetico','accion'=>'Prueba','entidad'=>'','desde'=>'','hasta'=>''];
    $result = ['total'=>1,'rows'=>[['fecha_hora'=>'2026-01-02','username'=>'ActorSintetico','accion'=>'Prueba','tabla_afectada'=>'fixture','id_registro_afectado'=>'1','detalle_cambio'=>'MARCADOR AUDITORIA','ip_origen'=>'127.0.0.1']]];
    $view = '/views/audit/pdf.php';
} elseif ($family === 'receipt') {
    $isPdf = true;
    $r = ['id_liquidacion'=>1,'fecha_emision'=>'2026-01-08','fecha_desde'=>'2026-01-05','fecha_hasta'=>'2026-01-07','apellido'=>'Sintetico','nombre'=>'Ejemplo','dni'=>'12345678','funcion_operativa'=>'Pedagogia','desglose'=>[['fecha'=>'2026-01-05','hora_entrada'=>'08:00','hora_salida'=>'10:00','estado_jornada'=>'Cerrada','horas_trabajadas'=>2]],'total_horas_liquidadas'=>2,'tarifa_hora_congelada'=>12.5,'monto_total'=>25];
    $view = '/views/liquidation/receipt.php';
} else { fwrite(STDERR, "Unknown family\n"); exit(2); }
ob_start(); require $root . $view; $html = (string)ob_get_clean();
PdfService::renderHtml($html, $family . '.pdf');
