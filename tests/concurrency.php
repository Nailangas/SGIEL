<?php
declare(strict_types=1);
// CLI-only isolated MySQL probe. Uses local administrative socket solely for scratch DB.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
if (($argv[1] ?? '') === '--child') {
    $db = new PDO($argv[2], 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('SET SESSION innodb_lock_wait_timeout=5');
    require $root . '/models/ParametroSistema.php';
    $values = ParametroSistema::validate(['vacante_horas'=>$argv[3], 'disponibilidad_horas'=>'12', 'manana_inicio'=>'', 'manana_fin'=>'', 'tarde_inicio'=>'', 'tarde_fin'=>'', 'faltas_limite'=>'', 'tarifa_hora'=>'']);
    echo (new ParametroSistema($db))->save($values, 1, 1) ? 'SAVED' : 'CONFLICT';
    exit;
}
$admin = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$name = 'sgiel_concurrency_' . bin2hex(random_bytes(8));
$children = []; $failed = false;
$admin->exec("CREATE DATABASE `$name`");
try {
    $admin->exec("USE `$name`");
    $admin->exec("CREATE TABLE `parametro_sistema` (
        `id` int NOT NULL PRIMARY KEY,
        `version` int NOT NULL DEFAULT 1,
        `vacante_horas` int NOT NULL DEFAULT 120,
        `disponibilidad_horas` int NOT NULL DEFAULT 12,
        `manana_inicio` varchar(5) DEFAULT NULL,
        `manana_fin` varchar(5) DEFAULT NULL,
        `tarde_inicio` varchar(5) DEFAULT NULL,
        `tarde_fin` varchar(5) DEFAULT NULL,
        `faltas_limite` int DEFAULT NULL,
        `tarifa_hora` decimal(10,2) DEFAULT NULL,
        `alerta_seguro_dias` int NOT NULL DEFAULT 15,
        `comedor_corte_turno_hora` varchar(5) NOT NULL DEFAULT '13:00',
        `kiosco_token_dias` int NOT NULL DEFAULT 30,
        `ia_modelo` varchar(100) NOT NULL DEFAULT 'llama3',
        `ia_timeout_segundos` int NOT NULL DEFAULT 15,
        `paginacion_filas` int NOT NULL DEFAULT 20,
        CHECK (`id` = 1), CHECK (`version` > 0),
        CHECK (`vacante_horas` BETWEEN 1 AND 9999),
        CHECK (`disponibilidad_horas` BETWEEN 1 AND 9999),
        CHECK (`faltas_limite` IS NULL OR `faltas_limite` BETWEEN 1 AND 9999),
        CHECK (`tarifa_hora` IS NULL OR `tarifa_hora` > 0)
    ) ENGINE=InnoDB");
    $admin->exec("INSERT INTO `parametro_sistema` (`id`) VALUES (1)");
    $admin->exec('CREATE TABLE log_auditoria(id_log INT AUTO_INCREMENT PRIMARY KEY,id_usuario INT,accion VARCHAR(100),tabla_afectada VARCHAR(60),id_registro_afectado INT,detalle_cambio TEXT,ip_origen VARCHAR(45)) ENGINE=InnoDB');
    // Both workers can read version1; UPDATE serializes under this held row lock.
    $admin->beginTransaction();
    $admin->query('SELECT id FROM parametro_sistema WHERE id=1 FOR UPDATE')->fetchColumn();
    foreach (['48','96'] as $hours) {
        $pipes = [];
        $process = proc_open([PHP_BINARY, __FILE__, '--child', "mysql:host=127.0.0.1;dbname=$name;charset=utf8mb4", $hours], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes, $root);
        if (!is_resource($process)) throw new RuntimeException('Setup failed; zero concurrent probes completed.');
        fclose($pipes[0]);
        $children[] = [$process,$pipes];
    }
    // A database lock barrier, not arbitrary browser timing, overlaps the two processes.
    usleep(300000);
    $admin->commit();
    $results = [];
    foreach ($children as $idx => [$process,$pipes]) {
        $stdout = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
        $exit = proc_close($process);
        unset($children[$idx]);
        if ($exit !== 0 || $stderr !== '') throw new RuntimeException("Concurrent worker failed (exit $exit): $stderr");
        $results[] = $stdout;
    }
    $children = [];
    sort($results);
    $row = $admin->query('SELECT * FROM parametro_sistema')->fetch(PDO::FETCH_ASSOC);
    $count = (int)$admin->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
    if ($results !== ['CONFLICT','SAVED'] || (int)$row['version']!==2 || !in_array((int)$row['vacante_horas'],[48,96],true) || (int)$row['disponibilidad_horas']!==12 || $row['manana_inicio'] !== null || $row['manana_fin'] !== null || $row['tarde_inicio'] !== null || $row['tarde_fin'] !== null || $row['faltas_limite'] !== null || $row['tarifa_hora'] !== null || $count!==1) throw new RuntimeException('Concurrent save invariant failed');
    echo "PASS: two independent MySQL workers; one saved, one conflict; version2; exactly one audit row.\n";
} catch(Throwable $error) {
    fwrite(STDERR,$error->getMessage()."\n"); $failed=true;
} finally {
    if ($admin->inTransaction()) $admin->rollBack();
    foreach ($children as [$process,$pipes]) {
        foreach($pipes as $pipe) { if(is_resource($pipe)) @fclose($pipe); }
        if (is_resource($process)) { @proc_terminate($process); @proc_close($process); }
    }
    $admin->exec("DROP DATABASE `$name`");
}
exit($failed?1:0);
