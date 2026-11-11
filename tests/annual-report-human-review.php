<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/models/AnnualReportAI.php';

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE memoria_anual_ia (
    id_memoria INTEGER PRIMARY KEY,
    anio_ejercicio INTEGER UNIQUE,
    texto_final_editado TEXT,
    estado_documento TEXT,
    declaracion_revision_humana INTEGER DEFAULT 0,
    aprobado_por_directora INTEGER,
    fecha_hora_aprobacion TEXT
)");
$db->exec('CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT)');
$db->exec("INSERT INTO memoria_anual_ia (id_memoria, anio_ejercicio, estado_documento, declaracion_revision_humana) VALUES (1, 2026, 'Borrador Preliminar', 0)");

$model = new AnnualReportAI($db);
try {
    $model->approve(2026, 'Texto final', 1, false);
    throw new RuntimeException('Expected an explicit human-review declaration to be required.');
} catch (InvalidArgumentException $error) {
    if ($error->getMessage() !== 'Debés confirmar la declaración jurada de validación humana antes de aprobar la memoria.') {
        throw $error;
    }
}

$report = $db->query('SELECT estado_documento, declaracion_revision_humana FROM memoria_anual_ia WHERE anio_ejercicio = 2026')->fetch(PDO::FETCH_ASSOC);
if ($db->inTransaction() || $report['estado_documento'] !== 'Borrador Preliminar' || (int)$report['declaracion_revision_humana'] !== 0 || (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() !== 0) {
    throw new RuntimeException('Rejected declaration changed report state, audit history, or transaction state.');
}

echo "OK: model rejects a false human-review declaration before persistence.\n";
