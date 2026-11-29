<?php
declare(strict_types=1);
// In-memory SQLite only: exercise the public model without application bootstrap.
$root = dirname(__DIR__);
foreach (['AnnualReportAI', 'DirectorPolicy', 'Usuario', 'LogAuditoria'] as $name) require "$root/models/$name.php";
require "$root/controllers/AnnualReportController.php";
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'test-token'; }
function redirectTo(string $url): void { throw new RuntimeException('redirect:' . $url); }
function submitReopen(PDO $db, array $post): void {
    $_POST = $post; $_SESSION = [];
    try { (new AnnualReportController(new AnnualReportAI($db), $db))->reopen(['id_usuario' => 1, 'role' => 'SuperAdmin']); }
    catch (RuntimeException $e) { if (!str_starts_with($e->getMessage(), 'redirect:')) throw $e; }
}

function fixture(bool $history): PDO {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, username TEXT);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
        CREATE TABLE memoria_anual_ia (id_memoria INTEGER PRIMARY KEY, anio_ejercicio INTEGER, estado_documento TEXT, declaracion_revision_humana INTEGER, aprobado_por_directora INTEGER, fecha_hora_aprobacion TEXT, texto_final_editado TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
        INSERT INTO rol VALUES (1,'Directora');
        INSERT INTO usuario VALUES (1,1,1,'director');
        INSERT INTO personal_voluntario VALUES (1,1,'Directora',1);
        INSERT INTO memoria_anual_ia VALUES (7,2026,'Aprobado Oficial',1,1,'2026-01-01','official');");
    if ($history) $db->exec("CREATE TABLE annual_report_reopenings (id INTEGER PRIMARY KEY AUTOINCREMENT, report_id INTEGER, year INTEGER, version INTEGER, report_json TEXT, reason TEXT, actor_id INTEGER, reopened_at TEXT, UNIQUE(year,version))");
    return $db;
}
$checks = 0;
function check(bool $ok, string $message): void { global $checks; ++$checks; if (!$ok) throw new RuntimeException($message); }
try {
    $db = fixture(true); $model = new AnnualReportAI($db); $old = $model->getReport(2026);
    $model->reopen(7, 2026, 1, true, 'revisión', AnnualReportAI::discardSnapshot($old));
    $row = $model->getReport(2026); $history = $model->getReopening(2026, 1);
    $audit = (new LogAuditoria($db))->history([], 1, 100);
    check($row['estado_documento'] === 'Borrador Preliminar' && (int)$row['declaracion_revision_humana'] === 0, 'editable state');
    check(json_decode($history['report_json'], true, 512, JSON_THROW_ON_ERROR) === $old && $history['reason'] === 'revisión', 'official snapshot and reason');
    check($audit['total'] === 1 && (int)$audit['rows'][0]['id_registro_afectado'] === 7 && str_contains($audit['rows'][0]['detalle_cambio'], 'revisión'), 'audited real record and reason');
    $db = fixture(false); $model = new AnnualReportAI($db); $old = $model->getReport(2026);
    $post = ['csrf' => 'test-token', 'anio' => '2026', 'id_memoria' => '7', 'confirmar' => '1', 'motivo' => 'revisión', 'snapshot' => AnnualReportAI::discardSnapshot($old)];
    submitReopen($db, $post);
    check(($_SESSION['rep_error'] ?? '') === 'No se pudo reabrir la memoria: falta el historial. Contactá a administración para revisar y desplegar la migración 032.', 'actionable missing history diagnostic');
    check($model->getReport(2026) === $old && (new LogAuditoria($db))->history([], 1, 100)['total'] === 0 && !$db->inTransaction(), 'missing history rollback');
    $db = fixture(true); $model = new AnnualReportAI($db); $old = $model->getReport(2026);
    $post['snapshot'] = AnnualReportAI::discardSnapshot($old);
    $db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'failure'); END");
    submitReopen($db, $post);
    check(($_SESSION['rep_error'] ?? '') === 'No se pudo reabrir la memoria. Verificá que el historial esté disponible e intentá nuevamente.' && $model->getReport(2026) === $old && $model->listReopenings(2026) === [], 'unexpected audit failure remains generic and atomic');
    $db = fixture(true); $model = new AnnualReportAI($db); $old = $model->getReport(2026);
    $post['snapshot'] = AnnualReportAI::discardSnapshot($old);
    submitReopen($db, $post);
    check($model->getReopening(2026, 1)['reason'] === 'revisión' && (new LogAuditoria($db))->history([], 1, 100)['total'] === 1, 'controller preserves explicit reason');
    $db = fixture(true); $model = new AnnualReportAI($db); $old = $model->getReport(2026);
    $post['snapshot'] = AnnualReportAI::discardSnapshot($old); $post['motivo'] = '  ';
    submitReopen($db, $post);
    $history = $model->getReopening(2026, 1); $audit = (new LogAuditoria($db))->history([], 1, 100);
    check($history['reason'] === 'Reapertura solicitada por Dirección' && (int)$history['report_id'] === 7 && str_contains($audit['rows'][0]['detalle_cambio'], $history['reason']), 'blank reason defaults and is audited for real id');
    $db->exec('CREATE TABLE matricula (id_infante INTEGER, ciclo_lectivo INTEGER); CREATE TABLE jornada (fecha TEXT, estado_jornada TEXT, horas_trabajadas REAL); CREATE TABLE orden_comedor (fecha TEXT, total_presentes INTEGER, raciones_especiales_alergia INTEGER)');
    for ($i = 1; $i <= 44; $i++) $db->exec("INSERT INTO matricula VALUES ($i, 2026)");
    $db->exec("INSERT INTO jornada VALUES ('2026-03-01','Cerrada',61.0); INSERT INTO orden_comedor VALUES ('2026-03-01',4,3)");
    $metrics = $model->getMetrics(2026);
    check($metrics['infantes_matriculados'] === 44 && $metrics['horas_voluntarias'] === 61.0 && $metrics['raciones_comedor'] === 4 && $metrics['raciones_especiales'] === 3, 'synthetic annual metrics');
    echo "OK: $checks checks; synthetic optional reason column and missing history.\n";
} catch (Throwable $e) { fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n"); exit(1); }
