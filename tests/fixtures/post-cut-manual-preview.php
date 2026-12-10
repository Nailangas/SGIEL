<?php
// Synthetic data only: render the application view without bootstrap or database.
error_reporting(E_ALL);
set_error_handler(function ($s, $m, $f, $l) { throw new ErrorException($m, 0, $s, $f, $l); });
define('BASE_PATH', '/sgiel');
function escape($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken() { return 'synthetic-csrf'; }
class AnnualReportAI { static function formatPeriodLabel($year, $key, $month) { return (string)$year; } }
$templateKey = 'synthetic'; $month = 0;
$templateMeta = ['periodicidad'=>'Anual', 'destinatario'=>'Institución', 'normativa'=>'Norma', 'label'=>'Memoria', 'short_label'=>'Memoria', 'pdf_title'=>'Memoria', 'default_ddjj'=>false, 'needs_meeting'=>false];
$templatesCatalog = ['synthetic'=>$templateMeta]; $communityGlossary = []; $monthNames = [];
$year = 2026; $report = null; $canDiscard = false; $error = ''; $success = '';
$metrics = ['infantes_matriculados'=>0, 'horas_voluntarias'=>0, 'raciones_comedor'=>0, 'raciones_especiales'=>0];
$view = $argv[1] ?? 'annual';
$_SERVER['REQUEST_URI'] = $view === 'gallery' ? '/sgiel/memoria-anual/evidencias' : ($view === 'attendance' ? '/sgiel/asistencia' : '/sgiel/memoria-anual');
if ($view === 'gallery') {
    $id = 1; $snapshot = ['status'=>'Aprobado', 'selected'=>[]]; $directSnapshot = null;
    $directAttachments = [
        ['id'=>1,'filename'=>'sintetica-uno.png','size'=>68,'created_at'=>'2026-01-03','mime'=>'image/png'],
        ['id'=>2,'filename'=>'sintetica-dos.png','size'=>68,'created_at'=>'2026-01-15','mime'=>'image/png'],
    ];
    $directSubmitted = null; $directSubmittedIds = []; $attachments = []; $submitted = null; $submittedIds = [];
    require dirname(__DIR__, 2) . '/views/reports/evidence.php';
} elseif ($view === 'attendance') {
    $userRole = 'Personal Pedagogico'; $custody = null; $readOnlyOtherRoom = true;
    $spacesOverview = [['id_espacio'=>1,'turno'=>'Manana','nombre_espacio'=>'Sala Uno'], ['id_espacio'=>2,'turno'=>'Manana','nombre_espacio'=>'Sala Otra','asignacion'=>['nombre'=>'Auxiliar','apellido'=>'Sintético']]];
    $selectedSpaceId = ($argv[2] ?? '2') === '1' ? 1 : 2; $selectedShift = 'Manana';
    $rosterSpace = $spacesOverview[$selectedSpaceId - 1]; $rosterSpace['asignacion'] = ['nombre'=>'Auxiliar','apellido'=>'Sintético'];
    $infants = [['id_infante'=>2,'id_matricula'=>2,'id_asistencia'=>2,'nombre'=>'Niño<script>','apellido'=>'Sintético','dni'=>'00000000','estado_presentismo'=>'Presente']];
    $event = ['tipo'=>'Retiro','registrado_en'=>'2026-01-15 10:00:00','id_usuario'=>'sintético','motivo'=>'motivo<script>'];
    $history = [['registrado_en'=>'2026-01-15 10:00:00','activo'=>1,'eventos'=>[$event]]];
    $departure = ['available'=>true,'count'=>0,'director'=>false,'rows'=>[2=>['present'=>false,'can_register'=>false,'history'=>$history]]];
    $historicalDepartures = []; $departureDate = '';
    require dirname(__DIR__, 2) . '/views/attendance/index.php';
} elseif ($view === 'annual') {
    require dirname(__DIR__, 2) . '/views/reports/annual.php';
} else { fwrite(STDERR, "Unknown fixture\n"); exit(1); }
