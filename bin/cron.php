<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acceso directo prohibido.');
}

require dirname(__DIR__) . '/config/bootstrap.php';

try {
    $db = Database::getConexion();
    $cron = new CronAutomations($db);
    $results = $cron->runAll();

    echo "=== SGIEL CRONJOB NOCTURNO EJECUTADO CON ÉXITO ===\n";
    echo "- CU-40 Jornadas abiertas pasadas a inconclusas: " . $results['inconclusas_marcadas'] . "\n";
    echo "- CU-38 Alertas por vencimiento de seguros EBY: " . $results['alertas_seguros'] . "\n";
    echo "- CU-50 Alertas por apto físico vencido: " . $results['alertas_aptos_vencidos'] . "\n";
    echo "- CU-51 Alertas por omisión de asistencia en sala: " . $results['alertas_asistencia_incompleta'] . "\n";
    echo "- CU-39 Alertas por inasistencias reiteradas: " . $results['alertas_inasistencias'] . "\n";
    echo "- CU-41 Vacantes expiradas y promovidas en FIFO: " . $results['vacantes_expiradas'] . "\n";
    echo "=================================================\n";
} catch (Throwable $e) {
    fwrite(STDERR, "ERROR CRONJOB: " . $e->getMessage() . "\n");
    exit(1);
}
