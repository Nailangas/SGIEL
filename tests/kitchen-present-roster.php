<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/InfantAttendance.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE asistencia_infante (id_asistencia INTEGER PRIMARY KEY, id_matricula INTEGER, id_asignacion_custodia INTEGER, fecha TEXT, estado_presentismo TEXT);
CREATE TABLE matricula (id_matricula INTEGER, id_infante INTEGER, id_espacio INTEGER);
CREATE TABLE infante (id_infante INTEGER, nombre TEXT, apellido TEXT);
CREATE TABLE asignacion_sala_turno (id_asignacion INTEGER, id_espacio INTEGER, turno TEXT);
CREATE TABLE espacio_formativo (id_espacio INTEGER, nombre_espacio TEXT);
CREATE TABLE ficha_medica (id_ficha INTEGER, id_infante INTEGER);
CREATE TABLE alergia_infante (id_ficha INTEGER, alergeno TEXT, menu_sustituto_indicado TEXT, severidad TEXT, activa INTEGER);
CREATE TABLE orden_comedor (id_orden INTEGER PRIMARY KEY, fecha TEXT);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY);
INSERT INTO espacio_formativo VALUES (1,"Sala A"),(2,"Sala B");
INSERT INTO asignacion_sala_turno VALUES (1,1,"Manana"),(2,2,"Manana"),(3,1,"Tarde");
INSERT INTO infante VALUES (1,"Ana","Uno"),(2,"Beto","Dos"),(3,"Ceci","Tres"),(4,"Dani","Cuatro");
INSERT INTO matricula VALUES (1,1,2),(2,2,1),(3,3,1),(4,4,1),(5,1,2);
INSERT INTO asistencia_infante VALUES (10,1,1,"2026-01-02","Presente"),(11,2,2,"2026-01-02","Presente"),(12,3,1,"2026-01-02","Ausente"),(13,4,3,"2026-01-02","Presente"),(14,3,1,"2026-01-03","Presente"),(15,5,1,"2026-01-02","Presente");
INSERT INTO ficha_medica VALUES (1,2),(2,1);
INSERT INTO alergia_infante VALUES (1,"Maní","Sin maní","Alta",1),(1,"Leche","Sin leche","Alta",1),(2,"Huevo","Sin huevo","Baja",0);');
$model = new InfantAttendance($db);
$checks = 0;
function rosterCheck(bool $condition, string $message): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $message);
    ++$checks; echo "PASS $message\n";
}
$before = $model->previewKitchenOrder('2026-01-02', 'Manana');
$changes = (int)$db->query('SELECT total_changes()')->fetchColumn();
$rows = $model->kitchenPresentRoster('2026-01-02', 'Manana');
rosterCheck(array_map('intval', array_column($rows, 'id_asistencia')) === [10,15,11], 'attendance identities preserved and stably ordered including repeated child');
rosterCheck(array_column($rows, 'nombre_espacio') === ['Sala A','Sala A','Sala B'], 'historical custody rooms used');
rosterCheck(array_column($rows, 'nombre') === ['Ana','Ana','Beto'] && array_column($rows, 'apellido') === ['Uno','Uno','Dos'], 'all and only matching present names');
rosterCheck(array_map('intval', array_column($rows, 'especial')) === [0,0,1], 'active allergies classify without multiplying rows');
rosterCheck($before['total_presentes'] === 3 && $before['raciones_estandar'] === 2 && $before['raciones_especiales'] === 1 && count($before['alertas_dieta']) === 2, 'existing totals and alerts preserved');
rosterCheck($model->previewKitchenOrder('2026-01-02', 'Manana') === $before, 'preview result unchanged');
rosterCheck($model->kitchenPresentRoster('2026-02-02', 'Manana') === [] && count($model->kitchenPresentRoster('2026-01-02', 'Tarde')) === 1, 'empty date and other shift');
rosterCheck((int)$db->query('SELECT total_changes()')->fetchColumn() === $changes && (int)$db->query('SELECT COUNT(*) FROM orden_comedor')->fetchColumn() === 0 && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() === 0, 'reads do not write orders audit or counters');
echo "ALL $checks CHECKS PASSED\n";
