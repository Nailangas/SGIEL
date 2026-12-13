<?php
declare(strict_types=1);

if ($argc !== 2 || !in_array($argv[1], ['--help', '--check'], true)) {
    fwrite(STDERR, "Usage: php bin/personnel-simulation-preflight.php --help|--check\n");
    exit(2);
}
if ($argv[1] === '--help') {
    echo "Usage: php bin/personnel-simulation-preflight.php --help|--check\nRead-only proposal; calendar unverified, never ready to apply.\n";
    exit(0);
}
require __DIR__ . '/../lib/Seed/PersonnelScheduleReconciliation.php';
require __DIR__ . '/../config/Database.php';
$db = null;
try {
    $db = Database::getConexion();
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') throw new RuntimeException();
    $db->exec('SET TRANSACTION READ ONLY');
    $db->beginTransaction();
    $account = $db->prepare('SELECT p.id_voluntario, p.fecha_ingreso FROM usuario u JOIN personal_voluntario p ON p.id_usuario = u.id_usuario WHERE u.username = ?');
    $journeys = $db->prepare('SELECT j.id_jornada, j.fecha, j.hora_entrada, j.hora_salida, j.estado_jornada, EXISTS (SELECT 1 FROM liquidacion_jornada lj WHERE lj.id_jornada = j.id_jornada) AS liquidated FROM jornada j WHERE j.id_voluntario = ? AND j.fecha BETWEEN ? AND ? ORDER BY j.fecha, j.id_jornada');
    $plans = [];
    foreach ([['andrea.motte',26,'10:00:00'], ['naila.lesiw',1,'14:00:00']] as [$username,$expected,$start]) {
        $account->execute([$username]);
        $found = $account->fetchAll(PDO::FETCH_ASSOC);
        if (count($found) !== 1 || (int)$found[0]['id_voluntario'] !== $expected) throw new RuntimeException();
        $journeys->execute([$expected,'2024-01-01','2027-03-31']);
        $plans[$expected] = PersonnelScheduleReconciliation::plan($journeys->fetchAll(PDO::FETCH_ASSOC), $found[0]['fecha_ingreso'], $start);
    }
} catch (Throwable $e) {
    $failed = true;
} finally {
    if ($db instanceof PDO && $db->inTransaction()) {
        try { $db->rollBack(); } catch (Throwable $e) { $failed = true; }
    }
}
if (isset($failed)) {
    fwrite(STDERR, "Preflight unavailable; no plan produced.\n");
    exit(1);
}
foreach ($plans as $id => $plan) {
        echo 'personnel_id=', $id, ' hours=', $plan['hours'], ' unknown_admission=', (int)$plan['unknown_admission'], ' future_2027_missing=', $plan['future_missing'], "\n";
        foreach ($plan['months'] as $month => $counts) echo $month, ' ', json_encode($counts), "\n";
        foreach ($plan['existing'] as $row) echo 'existing_id=', $row['id'], ' liquidated=', (int)$row['liquidated'], "\n";
    }
echo "calendar_unverified=1 ready_to_apply=0; weekdays are eligibility only, not official holidays.\n";
