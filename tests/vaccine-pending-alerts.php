<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/MedicalRecord.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/fixtures/vaccine-schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/fixtures/vaccine-pending-alert-schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/fixtures/medical-schema.sql'));
$db->exec('CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT);
CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY, id_infante INTEGER);
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
CREATE TABLE apto_fisico (id_apto INTEGER, id_ficha INTEGER);
CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER, id_ficha INTEGER);
INSERT INTO infante VALUES (1,"551","Synthetic","Child","2020-01-01"),(2,"552","Other","Child","2020-01-01");
INSERT INTO ficha_medica VALUES (1,1),(2,2);
INSERT INTO personal_voluntario VALUES (1,1,"Directora",1),(2,2,"Directora",0),(3,3,"Auxiliar de Sala",1);
INSERT INTO alerta_sistema(tipo_alerta,prioridad,mensaje) VALUES ("Sala Descubierta","Critica","Unrelated");');
$model = new MedicalRecord($db);
$checks = 0;
function verifyPending(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException("FAIL: $label");
    ++$checks; echo "PASS $label\n";
}
// Mutations use the public model. This synthetic sink observes alert/audit effects;
// clinical records are read through getFullRecord, not private implementation storage.
function alerts(): array { global $db; return $db->query('SELECT * FROM alerta_sistema ORDER BY id_alerta')->fetchAll(PDO::FETCH_ASSOC); }
function snapshot(): array {
    global $db, $model;
    return [$model->getFullRecord(1), $model->getFullRecord(2), alerts(),
        $db->query('SELECT * FROM log_auditoria ORDER BY id_log')->fetchAll(PDO::FETCH_ASSOC),
        $db->query('SELECT * FROM sqlite_sequence ORDER BY name')->fetchAll(PDO::FETCH_ASSOC)];
}
function rejects(callable $call, string $class, string $message, string $label): void {
    $before = snapshot(); $caught = null;
    try { $call(); } catch (Throwable $e) { $caught = $e; }
    verifyPending($caught instanceof $class && $caught->getMessage() === $message && snapshot() === $before, $label);
}
$id = $model->addVaccine(1, 'Private vaccine', 'First', 'Pendiente', null, 1, 1);
$record = $model->getFullRecord(1)['vacunas'][0];
verifyPending(count(alerts()) === 2 && (int)($record['id_alerta_pendiente'] ?? 0) === (int)alerts()[1]['id_alerta'], 'new pending dose persists exactly one linked alert');
verifyPending(alerts()[1]['tipo_alerta'] === 'Dosis Pendiente' && alerts()[1]['mensaje'] === 'Hay una dosis pendiente de seguimiento.' && alerts()[1]['enlace_whatsapp_uri'] === null, 'general payload is generic and has no external link');
$id2 = $model->addVaccine(1, 'Private vaccine', 'Second', 'Pendiente', null, 1, 1);
verifyPending(count(alerts()) === 3 && alerts()[1]['id_alerta'] !== alerts()[2]['id_alerta'], 'different doses have independent alerts');
rejects(fn() => $model->addVaccine(1,'Private vaccine','First','Pendiente',null,1,1), InvalidArgumentException::class, 'La dosis de vacuna ya se encuentra registrada como Pendiente.', 'duplicate pending leaves dose alert audit and counters unchanged');
foreach ([2,3,999] as $actor) rejects(fn() => $model->addVaccine(1,'Denied','First','Pendiente',null,$actor,1), DomainException::class, 'Acceso denegado: solo la Directora activa puede registrar vacunas.', "actor $actor cannot mutate");
rejects(fn() => $model->addVaccine(1,'Foreign','First','Pendiente',null,1,2), InvalidArgumentException::class, 'La ficha médica no corresponde al infante especificado.', 'foreign child cannot mutate');
rejects(fn() => $model->addVaccine(1,'Invalid','First','Pendiente','2021-01-01',1,1), InvalidArgumentException::class, 'Una dosis pendiente no debe registrar fecha de aplicación.', 'contradictory pending date cannot mutate');
verifyPending($model->addVaccine(1,'Private vaccine','First','Aplicada','2021-01-01',1,1) === $id && (int)alerts()[1]['leida'] === 1 && (int)alerts()[2]['leida'] === 0 && alerts()[0]['mensaje'] === 'Unrelated' && (int)alerts()[0]['leida'] === 0, 'same dose resolves only its linked alert and preserves other alert types');
rejects(fn() => $model->addVaccine(1,'Private vaccine','First','Aplicada','2021-02-01',1,1), InvalidArgumentException::class, 'La vacuna ya fue aplicada en fecha 2021-01-01.', 'repeat applied preserves existing date and all effects');
$beforeAlerts = alerts();
$model->addVaccine(1,'Direct','First','Aplicada','2021-01-01',1,1);
verifyPending(alerts() === $beforeAlerts, 'direct applied creates no alert');
$db->exec("INSERT INTO vacuna_infante(id_ficha,nombre_vacuna,dosis,estado_vacunacion) VALUES(1,'Legacy','First','Pendiente')");
$model->addVaccine(1,'Legacy','First','Aplicada','2021-01-01',1,1);
verifyPending(alerts() === $beforeAlerts && $model->getFullRecord(1)['vacunas'][3]['id_alerta_pendiente'] === null, 'legacy unlinked pending applies without invented linkage or resolution');
foreach (['alerta_sistema','log_auditoria'] as $table) {
    $db->exec("CREATE TRIGGER fail_pending BEFORE INSERT ON $table BEGIN SELECT RAISE(ABORT, 'Synthetic failure'); END");
    rejects(fn() => $model->addVaccine(1,'Rollback','First','Pendiente',null,1,1), PDOException::class, 'SQLSTATE[23000]: Integrity constraint violation: 19 Synthetic failure', "$table failure rolls back dose alert audit and counters");
    $db->exec('DROP TRIGGER fail_pending');
}
$db->exec("CREATE TRIGGER fail_resolve BEFORE UPDATE ON alerta_sistema BEGIN SELECT RAISE(ABORT, 'Synthetic failure'); END");
rejects(fn() => $model->addVaccine(1,'Private vaccine','Second','Aplicada','2021-01-01',1,1), PDOException::class, 'SQLSTATE[23000]: Integrity constraint violation: 19 Synthetic failure', 'resolution failure rolls back application and all effects');
$db->exec('DROP TRIGGER fail_resolve');
$db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT, 'Synthetic failure'); END");
rejects(fn() => $model->addVaccine(1,'Private vaccine','Second','Aplicada','2021-01-01',1,1), PDOException::class, 'SQLSTATE[23000]: Integrity constraint violation: 19 Synthetic failure', 'transition audit failure rolls back resolution and dose');
$db->exec('DROP TRIGGER fail_audit');
$db->beginTransaction();
rejects(fn() => $model->addVaccine(1,'Outer','First','Pendiente',null,1,1), PDOException::class, 'There is already an active transaction', 'existing caller transaction rejection preserved');
verifyPending($db->inTransaction(), 'caller transaction remains active');
$db->rollBack();
$root = dirname(__DIR__);
$migration = file_get_contents($root . '/database/migrations/016_vaccine_pending_alert.sql');
$preflight = file_get_contents($root . '/database/preflight/vaccine_pending_alert.sql');
verifyPending(!preg_match('/^\s*(UPDATE|INSERT|DELETE|DROP)\s/mi', $migration), 'migration has no backfill destructive cleanup or automatic routine removal');
foreach (['COLUMNS','TABLES','STATISTICS','KEY_COLUMN_USAGE','REFERENTIAL_CONSTRAINTS','CHECK_CONSTRAINTS'] as $metadata) {
    verifyPending(str_contains($migration, 'INFORMATION_SCHEMA.' . $metadata) && str_contains($preflight, 'INFORMATION_SCHEMA.' . $metadata), "$metadata validated and inventoried");
}
verifyPending(strpos($migration, 'incompatible historical dose rows') < strpos($migration, 'ALTER TABLE') && str_contains($migration, 'v_count <> 15') && str_contains($migration, 'v_count <> 5'), 'strict column and key inventories and all row guards precede DDL');
verifyPending(str_contains($migration, 'ADD UNIQUE KEY uk_vacuna_alerta_pendiente') && str_contains($migration, 'REFERENCES alerta_sistema(id_alerta)'), 'prepared migration enforces unique persisted alert linkage');
echo "ALL $checks CHECKS PASSED\n";
