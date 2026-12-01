<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class EbyInsuranceExpiry15DaysTest extends TestCase
{
    public function testPoliciesExpiringWithin15DaysGenerateAlertAndTransitionStatus(): void
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, alerta_seguro_dias INTEGER);
            INSERT INTO parametro_sistema VALUES (1, 15);
            CREATE TABLE poliza_seguro (
                id_poliza INTEGER PRIMARY KEY AUTOINCREMENT,
                numero_poliza TEXT,
                compania_aseguradora TEXT,
                tipo_cobertura TEXT,
                fecha_vencimiento TEXT,
                estado_poliza TEXT
            );
            CREATE TABLE alerta_sistema (
                id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,
                tipo_alerta TEXT,
                prioridad TEXT,
                mensaje TEXT,
                leida INTEGER DEFAULT 0,
                fecha_creacion TEXT DEFAULT CURRENT_TIMESTAMP
            );
        ");

        $in10Days = date('Y-m-d', strtotime('+10 days'));
        $in20Days = date('Y-m-d', strtotime('+20 days'));
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        $stmt = $db->prepare('INSERT INTO poliza_seguro (numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vencimiento, estado_poliza) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute(['POL-10D', 'Sancor', 'Edilicio EBY', $in10Days, 'Vigente']);
        $stmt->execute(['POL-20D', 'Sancor', 'Responsabilidad Civil', $in20Days, 'Vigente']);
        $stmt->execute(['POL-EXP', 'Sancor', 'Accidentes Personales Voluntariado', $yesterday, 'Proxima a Vencer']);

        $policyModel = new InsurancePolicy($db);
        $this->assertSame(15, $policyModel->alertDays());

        $cron = new CronAutomations($db);
        $created = $cron->checkExpiringPoliciesAndMedicals();
        $this->assertSame(2, $created);

        $statuses = $db->query('SELECT numero_poliza, estado_poliza FROM poliza_seguro ORDER BY id_poliza')->fetchAll(PDO::FETCH_KEY_PAIR);
        $this->assertSame('Proxima a Vencer', $statuses['POL-10D']);
        $this->assertSame('Vigente', $statuses['POL-20D']);
        $this->assertSame('Vencida', $statuses['POL-EXP']);

        $alerts = $policyModel->pendingAlerts();
        $this->assertCount(2, $alerts);

        // Idempotent re-run must not duplicate unread alerts.
        $this->assertSame(0, $cron->checkExpiringPoliciesAndMedicals());
        $this->assertCount(2, $policyModel->pendingAlerts());
    }
}
