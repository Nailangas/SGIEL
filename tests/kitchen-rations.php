<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/InfantAttendance.php';

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE asistencia_infante (id_matricula INTEGER, id_asignacion_custodia INTEGER, fecha TEXT, estado_presentismo TEXT);
CREATE TABLE matricula (id_matricula INTEGER, id_infante INTEGER);
CREATE TABLE infante (id_infante INTEGER, nombre TEXT, apellido TEXT);
CREATE TABLE asignacion_sala_turno (id_asignacion INTEGER, id_espacio INTEGER, turno TEXT);
CREATE TABLE espacio_formativo (id_espacio INTEGER, nombre_espacio TEXT);
CREATE TABLE ficha_medica (id_ficha INTEGER, id_infante INTEGER);
CREATE TABLE alergia_infante (id_ficha INTEGER, alergeno TEXT, menu_sustituto_indicado TEXT, severidad TEXT, activa INTEGER);
CREATE TABLE orden_comedor (id_orden INTEGER PRIMARY KEY, fecha TEXT, turno TEXT, total_presentes INTEGER, raciones_estandar INTEGER, raciones_especiales_alergia INTEGER, detalle_alertas_nominales TEXT, generado_en TEXT);
INSERT INTO espacio_formativo VALUES (1, "Sala");
INSERT INTO asignacion_sala_turno VALUES (1, 1, "Manana");
INSERT INTO infante VALUES (1, "Ana", "Uno"), (2, "Beto", "Dos");
INSERT INTO matricula VALUES (1, 1), (2, 2);
INSERT INTO ficha_medica VALUES (1, 1), (2, 2);');
$model = new InfantAttendance($db);
$checks = 0;
function assertRation(bool $condition, string $message): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $message);
    ++$checks;
    echo "PASS $message\n";
}
$report = $model->computeKitchenOrder('2026-01-02', 'Manana');
assertRation($report['total_presentes'] === 0 && $report['raciones_especiales'] === 0 && $report['alertas_dieta'] === [], 'empty attendance preserves zero rations');
$db->exec('INSERT INTO asistencia_infante VALUES (1,1,"2026-01-02","Presente"),(2,1,"2026-01-02","Presente");
INSERT INTO alergia_infante VALUES (1,"Maní","Sin maní","Severa",1);');
$report = $model->computeKitchenOrder('2026-01-02', 'Manana');
assertRation($report['total_presentes'] === 2 && $report['raciones_estandar'] === 1 && $report['raciones_especiales'] === 1 && count($report['alertas_dieta']) === 1, 'one allergy retains previous one-special-one-standard behavior');
$db->exec('INSERT INTO alergia_infante VALUES (1,"Leche","Sin lácteos","Moderada",1),(2,"Huevo","Sin huevo","Leve",0);');
$report = $model->computeKitchenOrder('2026-01-02', 'Manana');
assertRation($report['raciones_especiales'] === 1 && $report['raciones_estandar'] === 1 && $report['total_presentes'] === 2, 'two active allergies in one child produce only one special ration');
assertRation(count($report['alertas_dieta']) === 2 && array_column($report['alertas_dieta'], 'alergeno') === ['Maní', 'Leche'], 'all active dietary warnings survive and inactive allergy is excluded');
$again = $model->computeKitchenOrder('2026-01-02', 'Manana');
assertRation($again === $report, 'repeated public report preserves the complete result');
$db->exec('UPDATE alergia_infante SET activa=1 WHERE id_ficha=2;');
$report = $model->computeKitchenOrder('2026-01-02', 'Manana');
assertRation($report['total_presentes'] === 2 && $report['raciones_especiales'] === 2 && $report['raciones_estandar'] === 0 && count($report['alertas_dieta']) === 3, 'two allergic children produce two special rations while retaining three warnings');
echo "ALL $checks CHECKS PASSED\n";
