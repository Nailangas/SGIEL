<?php
declare(strict_types=1);
require __DIR__ . '/../lib/Seed/PersonnelScheduleReconciliation.php';
$rows = [
 ['id_jornada'=>1,'fecha'=>'2024-01-01','hora_entrada'=>'10:00:00','hora_salida'=>'18:00:00','estado_jornada'=>'Anulada','liquidated'=>1],
 ['id_jornada'=>2,'fecha'=>'2024-01-02','hora_entrada'=>'10:00:00','hora_salida'=>null,'estado_jornada'=>'Abierta','liquidated'=>0],
 ['id_jornada'=>3,'fecha'=>'2024-01-03','hora_entrada'=>'10:00:00','hora_salida'=>'18:00:00','estado_jornada'=>'Cerrada','liquidated'=>0],
 ['id_jornada'=>4,'fecha'=>'2024-01-03','hora_entrada'=>'10:00:00','hora_salida'=>'18:00:00','estado_jornada'=>'Cerrada','liquidated'=>0],
];
$plan = PersonnelScheduleReconciliation::plan($rows, '2024-01-01', '10:00:00');
$jan = $plan['months']['2024-01'];
if ($jan['annulled'] !== 1 || $jan['open'] !== 1 || $jan['duplicate'] !== 1 || $jan['missing'] !== 20 || $plan['ready'] !== false || $plan['existing'][0]['liquidated'] !== true) throw new RuntimeException('reconciliation failure');
$half = PersonnelScheduleReconciliation::plan([], '2024-01-01', '14:00:00');
if ($half['months']['2024-01']['missing'] !== 23 || $half['hours'] !== 4 || $plan['hours'] !== 8 || $half['future_missing'] !== 64) throw new RuntimeException('schedule failure');
$unknown = PersonnelScheduleReconciliation::plan([], null, '14:00:00');
if (!$unknown['unknown_admission'] || $unknown['ready'] || $unknown['months'] !== []) throw new RuntimeException('unknown admission');
$extra = [
 ['id_jornada'=>5,'fecha'=>'2024-01-04','hora_entrada'=>'14:00:00','hora_salida'=>'18:00:00','estado_jornada'=>'Cerrada','liquidated'=>0],
 ['id_jornada'=>6,'fecha'=>'2024-01-05','hora_entrada'=>'10:00:00','hora_salida'=>'18:00:00','estado_jornada'=>'Regularizada','liquidated'=>0],
 ['id_jornada'=>7,'fecha'=>'2024-01-08','hora_entrada'=>'10:00:00','hora_salida'=>null,'estado_jornada'=>'Inconclusa','liquidated'=>0],
 ['id_jornada'=>8,'fecha'=>'2024-01-06','hora_entrada'=>'10:00:00','hora_salida'=>'18:00:00','estado_jornada'=>'Cerrada','liquidated'=>0],
];
$p = PersonnelScheduleReconciliation::plan($extra, '2024-01-04', '10:00:00');
if ($p['months']['2024-01']['different'] !== 1 || $p['months']['2024-01']['match'] !== 1 || $p['months']['2024-01']['incomplete'] !== 1 || $p['months']['2024-01']['missing'] !== 17 || count($p['existing']) !== 4) throw new RuntimeException('classification or admission failure');
try {
    PersonnelScheduleReconciliation::plan([], '2024-01-01', '09:00:00');
    throw new RuntimeException('unknown start accepted');
} catch (InvalidArgumentException $e) {
    // Unsupported fictional shifts must fail closed.
}
echo "OK personnel reconciliation\n";
