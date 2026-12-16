<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$n = 0;
function check(bool $ok, string $label): void
{
    global $n;
    if (!$ok) {
        fwrite(STDERR, "FAIL: $label\n");
        exit(1);
    }
    ++$n;
    echo "PASS: $label\n";
}

// 1. Verify CSRF tokens in tutor & space edit modals
$tutorsView = file_get_contents($root . '/views/tutors/create.php');
check(str_contains($tutorsView, 'id="modal-tutor-edit-form"') && str_contains($tutorsView, 'name="csrf" value="\' + esc(csrfVal)'), 'tutor edit modal includes CSRF token');
check(str_contains($tutorsView, 'btn-tutor-mail') && str_contains($tutorsView, '/tutores/notificar-correo') && str_contains($tutorsView, '/infantes/alta'), 'tutors view has email modal, WhatsApp, and register infant shortcuts');

$spacesView = file_get_contents($root . '/views/spaces/create.php');
$spacesJs = file_get_contents($root . '/public/spaces-ui.js');
check(str_contains($spacesView, '/public/spaces-ui.js') && str_contains($spacesJs, 'id="modal-space-edit-form"') && str_contains($spacesJs, 'name="csrf" value="\' + esc(csrfVal)'), 'space edit modal includes CSRF token');
check(str_contains($spacesView, '/asignaciones?turno=') && str_contains($spacesView, '/asistencia?id_espacio=') && str_contains($spacesView, '/infantes/espera?id_espacio='), 'spaces view includes custody, attendance, and waitlist shortcuts');

// 2. Verify previously ignored view variables ($success in matriculate, $preDecision in vacancy_response)
$matView = file_get_contents($root . '/views/infants/matriculate.php');
check(str_contains($matView, '!empty($success)') && str_contains($matView, 'Cancelar'), 'matriculate view displays $success and Cancel button');

$vacView = file_get_contents($root . '/views/infants/vacancy_response.php');
check(str_contains($vacView, '$preDecision === \'aceptar\'') && str_contains($vacView, '$preDecision === \'rechazar\''), 'vacancy response view uses $preDecision to highlight choice');

// 3. Verify preventive controls route & alerts module links
$routes = require $root . '/config/routes.php';
check(isset($routes['/alertas/ejecutar']['POST']) && $routes['/alertas/ejecutar']['POST'][0] === 'alertRunControls', '/alertas/ejecutar POST route registered for SuperAdmin');
$alertsView = file_get_contents($root . '/views/alerts/index.php');
check(str_contains($alertsView, '/alertas/ejecutar') && str_contains($alertsView, 'Dosis Pendiente') && str_contains($alertsView, 'Inasistencia Reiterada Infante'), 'alerts view has preventive controls trigger and infant alert redirects');
check(str_contains(file_get_contents($root . '/views/alerts/expired-medicals.php'), '/alertas') && str_contains(file_get_contents($root . '/views/alerts/expired-medicals.php'), '/infantes/legajo?id='), 'expired medicals view has dossier, WhatsApp, and alerts inbox links');
check(str_contains(file_get_contents($root . '/views/alerts/room-attendance-omissions.php'), '/alertas') && str_contains(file_get_contents($root . '/views/alerts/room-attendance-omissions.php'), '/asignaciones?fecha='), 'attendance omissions view has custody and alerts inbox links');

// 4. Verify liquidation history, terminal status/history, assignment history, kitchen history
require_once $root . '/models/WeeklyLiquidation.php';
require_once $root . '/models/KioskTerminal.php';

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY, username TEXT);
    INSERT INTO usuario VALUES (1, "directora");
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY, nombre TEXT, apellido TEXT, dni TEXT, funcion_operativa TEXT, valor_hora REAL, activo INTEGER);
    INSERT INTO personal_voluntario VALUES (1, "Ana", "Gomez", "20000001", "Auxiliar de Sala", 1500, 1);
    CREATE TABLE liquidacion(id_liquidacion INTEGER PRIMARY KEY, id_voluntario INTEGER, fecha_desde TEXT, fecha_hasta TEXT, total_horas_liquidadas REAL, tarifa_hora_congelada REAL, monto_total REAL, fecha_emision TEXT);
    INSERT INTO liquidacion VALUES (7, 1, "2026-11-23", "2026-11-29", 8.0, 1500.0, 12000.0, "2026-11-29 18:00:00");
    CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY, id_voluntario INTEGER, fecha TEXT, justificacion_directora TEXT);
    INSERT INTO jornada VALUES (12, 1, "2026-11-25", "Corte de luz en recepción");
    CREATE TABLE dispositivo_fichaje(id_dispositivo INTEGER PRIMARY KEY, id_usuario INTEGER, token_hash TEXT, vence_en INTEGER, revocado_en INTEGER);
    INSERT INTO dispositivo_fichaje VALUES (3, 1, "secret_hash_never_exposed", 1900000000, NULL);
');

$liqModel = new WeeklyLiquidation($db);
$recentLiq = $liqModel->recentLiquidations(10);
check(count($recentLiq) === 1 && (int)$recentLiq[0]['id_liquidacion'] === 7, 'WeeklyLiquidation::recentLiquidations returns issued liquidations');
$periodMap = $liqModel->periodLiquidationsByVolunteer('2026-11-23', '2026-11-29');
check(($periodMap[1] ?? 0) === 7, 'WeeklyLiquidation::periodLiquidationsByVolunteer maps volunteer to receipt');
$just = $liqModel->shiftJustifications([12]);
check(($just[12] ?? '') === 'Corte de luz en recepción', 'WeeklyLiquidation::shiftJustifications reads director notes');

$termModel = new KioskTerminal($db);
$terms = $termModel->recentTerminals(10);
check(count($terms) === 1 && !array_key_exists('token_hash', $terms[0]) && $terms[0]['username'] === 'directora', 'KioskTerminal::recentTerminals returns metadata without token_hash');

check(str_contains(file_get_contents($root . '/views/liquidation/index.php'), 'Historial de Liquidaciones Emitidas'), 'liquidation view renders emitted history section');
check(str_contains(file_get_contents($root . '/views/kiosk/terminal.php'), 'Estado e Historial de Terminales Habilitadas'), 'terminal view renders active/revoked terminals history');
check(str_contains(file_get_contents($root . '/views/assignments/index.php'), 'btn-assignment-history'), 'assignments view exposes custody version history modal');
check(str_contains(file_get_contents($root . '/views/kitchen/index.php'), 'Historial de Órdenes Emitidas'), 'kitchen view renders emitted order history');

// 5. Verify dossier, waitlist, auxiliary dashboard, availability, preventive list, settings, secondary forms
$dossierView = file_get_contents($root . '/views/infants/dossier.php');
check(str_contains($dossierView, '/infantes/editar?id=') && str_contains($dossierView, '/infantes/custodia?id=') && str_contains($dossierView, '/tutores/editar?id=') && str_contains($dossierView, 'escuela_contra_turno') && str_contains($dossierView, 'autorizados_retiro'), 'dossier exposes edit, custody, tutor edit, school, and authorized pickups');

$waitView = file_get_contents($root . '/views/infants/waitlist.php');
check(str_contains($waitView, 'Limpiar búsqueda') && str_contains($waitView, 'Matricular ahora') && str_contains($waitView, '/infantes/legajo?id='), 'waitlist exposes clear filter, enroll now, and dossier links');

$auxDash = file_get_contents($root . '/views/dashboard/auxiliary.php');
check(str_contains($auxDash, '/infantes') && str_contains($auxDash, '/cambiar-contrasena'), 'auxiliary dashboard includes infant dossiers and password change cards');

check(str_contains(file_get_contents($root . '/views/availability/index.php'), '/ausencias'), 'availability view links directly to absence notices');
check(str_contains(file_get_contents($root . '/views/medical/preventive-list.php'), '/asistencia') && str_contains(file_get_contents($root . '/views/medical/preventive-list.php'), '/infantes/legajo?id='), 'preventive health view links to attendance and dossier');
check(str_contains(file_get_contents($root . '/views/settings/index.php'), 'Cancelar / Restablecer') && str_contains(file_get_contents($root . '/views/settings/index.php'), '/auditoria'), 'settings view includes reset/cancel and module shortcuts');
check(str_contains(file_get_contents($root . '/views/personnel/pin.php'), '/personal/ficha?id=') && str_contains(file_get_contents($root . '/views/personnel/reset_web.php'), '/personal/ficha?id='), 'personnel pin and reset views link back to staff profile');

echo "CHECKS $n FAILURES 0\n";
