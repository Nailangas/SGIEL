<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/MedicalRecord.php';
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
$db = class_exists('Pdo\\Sqlite')
    ? new Pdo\Sqlite('sqlite::memory:', null, null, $options)
    : new PDO('sqlite::memory:', null, null, $options);
$db->exec('CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT);
INSERT INTO infante VALUES (1,"551","Ana","Uno");
CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY, id_infante INTEGER UNIQUE, grupo_sanguineo TEXT, factor_rh TEXT, peso_kg REAL, talla_cm REAL, derivacion_caps23 INTEGER, seguimiento_escuela45 TEXT, ultima_actualizacion TEXT);
CREATE TABLE vacuna_infante (id_vacuna INTEGER, id_ficha INTEGER);
CREATE TABLE apto_fisico (id_apto INTEGER, id_ficha INTEGER);
CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER, id_ficha INTEGER);
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
INSERT INTO personal_voluntario VALUES (1,1,"Directora",1),(2,2,"Directora",0),(3,3,"Auxiliar de Sala",1);
CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);');
$db->exec(file_get_contents(__DIR__ . '/fixtures/medical-schema.sql'));
$model = new MedicalRecord($db);
$input = ['grupo_sanguineo'=>'O', 'factor_rh'=>'+', 'peso_kg'=>'14.50', 'talla_cm'=>'95.00', 'seguimiento_escuela45'=>''];
$checks = 0;
function checkBasic(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    ++$checks; echo "PASS $label\n";
}
$id = $model->saveBasic(1, $input, 1);
$before = $model->getFullRecord(1);
checkBasic($id > 0 && (float)$before['ficha']['peso_kg'] === 14.5 && (float)$before['ficha']['talla_cm'] === 95.0, 'valid creation preserves clinical measurements');
checkBasic($model->saveBasic(1, array_replace($input, ['peso_kg'=>'15.25']), 1) === $id && (float)$model->getFullRecord(1)['ficha']['peso_kg'] === 15.25, 'valid update preserves record identity');
$before = $model->getFullRecord(1);
// Audit is not exposed by a public reader; this synthetic sink counts effects without inspecting stored audit rows.
$auditWrites = 0;
$observeAudit = function () use (&$auditWrites): int { ++$auditWrites; return 1; };
if (method_exists($db, 'createFunction')) {
    $db->createFunction('observe_audit', $observeAudit);
} else {
    $db->sqliteCreateFunction('observe_audit', $observeAudit);
}
$db->exec('CREATE TRIGGER observe_basic_audit BEFORE INSERT ON log_auditoria BEGIN SELECT observe_audit(); END');
foreach (['peso_kg','talla_cm'] as $field) {
    foreach ([0, -1, 'no', '12garbage', [], INF, NAN] as $index => $invalid) {
        $caught = false;
        try { $model->saveBasic(1, array_replace($input, [$field=>$invalid]), 1); }
        catch (InvalidArgumentException) { $caught = true; }
        checkBasic($caught && $model->getFullRecord(1) === $before && $auditWrites === 0 && !$db->inTransaction(), "$field invalid case $index rejected without clinical or audit effects");
    }
}
foreach (['grupo_sanguineo','factor_rh','seguimiento_escuela45','derivacion_caps23'] as $field) {
    $caught = false;
    try { $model->saveBasic(1, array_replace($input, [$field=>[]]), 1); }
    catch (InvalidArgumentException) { $caught = true; }
    checkBasic($caught && $model->getFullRecord(1) === $before && $auditWrites === 0 && !$db->inTransaction(), "$field array rejected without effects");
}
foreach ([0, 2, 3, 999] as $actor) {
    $caught = false;
    try { $model->saveBasic(1, $input, $actor); } catch (DomainException) { $caught = true; }
    checkBasic($caught && $model->getFullRecord(1) === $before && $auditWrites === 0 && !$db->inTransaction(), "actor $actor denied without effects");
}
foreach ([0, -1, 999] as $infant) {
    $caught = false;
    try { $model->saveBasic($infant, $input, 1); } catch (InvalidArgumentException) { $caught = true; }
    checkBasic($caught && $model->getFullRecord(1) === $before && $auditWrites === 0 && !$db->inTransaction(), "infant $infant rejected without effects");
}
$db->exec("CREATE TRIGGER fail_basic_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT, 'Synthetic audit failure'); END");
$caught = false;
try { $model->saveBasic(1, array_replace($input, ['peso_kg'=>'16']), 1); } catch (PDOException) { $caught = true; }
checkBasic($caught && $model->getFullRecord(1) === $before && !$db->inTransaction(), 'audit failure rolls back clinical update');
echo "ALL $checks CHECKS PASSED\n";
