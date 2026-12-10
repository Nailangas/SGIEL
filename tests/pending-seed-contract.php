<?php
declare(strict_types=1);

// Parent-run only: the copied factory owns the only server and uses its fixed binary.
function requireCheck(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}
function sqlFile(PDO $db, string $path): void {
    $pending = ''; $delimiter = ';';
    foreach (explode("\n", (string)file_get_contents($path)) as $line) {
        if (preg_match('/^DELIMITER (\S+)\r?$/', $line, $m)) {
            requireCheck(trim($pending) === '', 'migration delimiter');
            $delimiter = $m[1]; continue;
        }
        if ($pending === '' && (trim($line) === '' || str_starts_with(ltrim($line), '--'))) continue;
        $pending .= $line . "\n";
        if (str_ends_with(rtrim($pending), $delimiter)) {
            $db->exec(substr(rtrim($pending), 0, -strlen($delimiter))); $pending = '';
        }
    }
    requireCheck(trim($pending) === '', 'migration trailing SQL');
}
function copyPublic(string $source, string $root, string $relative): void {
    $from = $source . '/' . $relative; $to = $root . '/' . $relative;
    requireCheck(is_file($from) && !is_link($from), 'missing public dependency ' . $relative);
    if (!is_dir(dirname($to))) requireCheck(mkdir(dirname($to), 0700, true), 'mkdir dependency');
    requireCheck(copy($from, $to), 'copy dependency ' . $relative);
}
function copyPhpClosure(string $source, string $root, array $initial): void {
    $queue = $initial; $seen = [];
    while ($queue !== []) {
        $path = array_shift($queue);
        if (isset($seen[$path])) continue;
        requireCheck(preg_match('~^(?:bin|config|lib|models|controllers|middleware|services)/[A-Za-z0-9_/-]+\.php$~D', $path) === 1 && $path !== 'config/local.php', 'non-public dependency ' . $path);
        copyPublic($source, $root, $path); $seen[$path] = true;
        $contents = file_get_contents($source . '/' . $path);
        requireCheck($contents !== false, 'read dependency ' . $path);
        $tokens = token_get_all($contents);
        for ($i = 0, $n = count($tokens); $i < $n; ++$i) {
            if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_REQUIRE_ONCE) continue;
            $expression = '';
            for (++$i; $i < $n && $tokens[$i] !== ';'; ++$i) $expression .= is_array($tokens[$i]) ? $tokens[$i][1] : $tokens[$i];
            requireCheck($i < $n, 'unterminated require_once ' . $path);
            if (trim($expression) === '$modelPath' && $path === 'controllers/SpaceController.php') {
                $queue[] = 'models/RoomShiftAssignment.php'; continue;
            }
            requireCheck(preg_match("~^\\s*(dirname\\s*\\(\\s*__DIR__\\s*\\)|__DIR__)\\s*\\.\\s*'([^']+)'\\s*$~D", $expression, $m) === 1, 'unsupported require_once in ' . $path . ': ' . trim($expression));
            $base = $m[1] === '__DIR__' ? dirname($source . '/' . $path) : dirname(dirname($source . '/' . $path));
            $candidate = $base . $m[2];
            if ($path === 'config/bootstrap.php' && $m[2] === '/vendor/autoload.php') continue;
            $resolved = realpath($candidate);
            // Bootstrap's guarded optional includes are copied when present; absence is intentional.
            if ($resolved === false && $path === 'config/bootstrap.php' && str_contains($contents, 'if (is_file(' . trim($expression) . '))')) continue;
            requireCheck($resolved !== false && is_file($resolved) && !is_link($candidate), 'missing require_once in ' . $path . ': ' . $candidate);
            $sourceBase = str_replace('\\', '/', realpath($source));
            $resolved = str_replace('\\', '/', $resolved);
            requireCheck(str_starts_with($resolved, $sourceBase . '/'), 'dependency escapes source ' . $path);
            $queue[] = substr($resolved, strlen($sourceBase) + 1);
        }
    }
    requireCheck(isset($seen['models/PersonnelWebCredentials.php']), 'dependency closure incomplete');
}
function writeSynthetic(string $path, string $content): void {
    requireCheck(file_put_contents($path, $content) === strlen($content), 'synthetic write ' . $path);
}
function snapshotSql(PDO $db): string {
    $sql = "-- Synthetic snapshot of the owned seed_fixture before F1\nSET FOREIGN_KEY_CHECKS=0;\n";
    foreach ($db->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM) as $entry) {
        $table = $entry[0];
        requireCheck(preg_match('/^[a-zA-Z0-9_]+$/D', $table) === 1, 'table name');
        foreach ($db->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $columns = array_map(static fn($c) => '`'.$c.'`', array_keys($row));
            $values = array_map(static fn($v) => $v === null ? 'NULL' : $db->quote((string)$v), array_values($row));
            $sql .= 'INSERT INTO `'.$table.'` ('.implode(',', $columns).') VALUES ('.implode(',', $values).");\n";
        }
    }
    return $sql . "SET FOREIGN_KEY_CHECKS=1;\n";
}
function removeOwnedTree(string $root): void {
    requireCheck(!is_link($root) && is_dir($root), 'temp identity lost');
    // A residual factory-owned server directory must never be removed by this wrapper.
    $storage = $root . '/storage';
    foreach (glob($storage . '/seed-native-*') ?: [] as $_) throw new RuntimeException('factory residual; retain temp root');
    $base = realpath($root);
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $item) {
        requireCheck(!$item->isLink() && str_starts_with((string)$item->getRealPath(), $base . DIRECTORY_SEPARATOR), 'temp cleanup identity');
        requireCheck($item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname()), 'temp cleanup');
    }
    requireCheck(rmdir($root), 'temp root cleanup');
}

$usage = "Usage: php tests/pending-seed-contract.php [--prepare-only]\n";
$prepareOnly = count($argv) === 2 && $argv[1] === '--prepare-only';
if (count($argv) !== 1 && !$prepareOnly) { fwrite(STDERR, $usage); exit(2); }
$root = null; $ownedRoot = false; $failure = null;
try {
    if ($prepareOnly) {
        $p = proc_open([PHP_BINARY, __FILE__, '--mysqld=ignored'], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, null, null, ['bypass_shell'=>true]);
        requireCheck(is_resource($p), 'argument regression spawn'); fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $code = proc_close($p);
        requireCheck($code === 2 && $out === '' && $err === $usage, 'unsupported mysqld option must be rejected');
    }
    $source = dirname(__DIR__);
    $root = rtrim(sys_get_temp_dir(), '/\\') . '/sgiel-f1-' . bin2hex(random_bytes(16));
    requireCheck(mkdir($root, 0700), 'temp root');
    $ownedRoot = true;
    copyPhpClosure($source, $root, ['bin/seed-f1-ghibli40.php', 'lib/Seed/NativeMysqlFactory.php']);
    foreach (['database/schema.sql', 'database/migrations/039_liquidacion_ajuste.sql'] as $path) copyPublic($source, $root, $path);
    requireCheck(mkdir($root . '/vendor', 0700), 'mkdir vendor');
    writeSynthetic($root . '/vendor/autoload.php', "<?php // No external classes are used by this CLI.\n");
    requireCheck(mkdir($root . '/storage/backups', 0700, true), 'mkdir backups');
    $manifest = "[META]\ndirectora_existente_username=synthetic_director\n[PERSONAL_VOLUNTARIO]\nVOL-01|90000001|Synthetic|Volunteer|1980-01-01|0000000000|Cocina y Comedor|4200|2026-01-01|Activo|NULL|7419|NULL|NULL|NONE\n[JORNADAS_LABORALES]\n";
    for ($i = 1; $i <= 5; ++$i) $manifest .= sprintf("JOR-%02d|VOL-01|2026-11-%02d|08:00:00|13:00:00|Cerrada|synthetic\n", $i, 8 + $i);
    $manifest .= "[LIQUIDACIONES]\nLIQ-01|VOL-01|2026-11-09|2026-11-13|1500|Synthetic adjustment|JOR-01,JOR-02,JOR-03,JOR-04,JOR-05\n";
    $manifest .= <<<'FIXTURE'
[PERSONAL_VOLUNTARIO]
VOL-02|90000002|Synthetic|Auxiliary|1980-01-01|0000000001|Auxiliar de Sala|4000|2026-01-01|Activo|NULL|7420|NULL|NULL|NONE
[ESPACIOS_FORMATIVOS]
ESP-01|Synthetic Room|Salita Maternal|Manana|10|9|5|Activo
[ASIGNACIONES_CUSTODIA]
ASG-01|ESP-01|VOL-02|Manana|Titular|2026-11-23|2026-11-23|Cubierta
[TUTORES_RESPONSABLES]
TUT-01|90000003|Synthetic|Guardian|Madre|0000000002|Synthetic address|NULL|NULL
[INFANTES]
INF-01|TUT-01|90000004|Synthetic|Child|2023-01-01|2026-01-01|Activo|NULL|NULL|NULL|NULL
[MATRICULAS]
MAT-01|INF-01|ESP-01|2026|2026-01-01|Manana|Activa|NULL
[FICHAS_MEDICAS]
FM-01|INF-01|O|+|14|95|Ninguna|2026-01-01|Synthetic
[VACUNAS_INFANTE]
VAC-01|FM-01|Synthetic vaccine|Dose 1|Pendiente|2026-01-01|Synthetic clinic
[CERTIFICADOS_APTO_FISICO]
APT-01|FM-01|2026-01-01|2027-01-01|Apto|Synthetic Doctor (MP 1234)
[ESTUDIOS_CARDIOGRAMA]
CAR-01|FM-01|2026-01-01|Normal|Synthetic Doctor (MP 1234)|Synthetic advice
[ASISTENCIA_HOY]
ASI-01|MAT-01|VOL-02|2026-11-23|Manana|08:00:00|Presente|Synthetic
[POLIZAS_SEGURO_EBY]
POL-01|SYNTHETIC-01|Edilicio EBY|Synthetic insurer|2026-01-01|2027-01-01|Vigente
[RETIROS_ANTICIPADOS]
RET-01|ASI-01|ASG-01|2026-11-23 10:00:00|Registro|Synthetic departure
[AVISOS_INASISTENCIA]
AVI-01|VOL-02|2026-11-24|Manana|Inasistencia Total|Synthetic notice|Vigente
[REPORTES_MEMORIA]
REP-01|2025|eby_mensual_jardin|11|Aprobado Oficial|Synthetic approved|0|NULL
REP-02|2025|memoria_anual_dgpjrp|0|Borrador Preliminar|Synthetic reopened|1|Synthetic reason
[INCIDENCIAS_SEGUROS]
INC-01|POL-01|2026-11-23|NULL|incidente|Synthetic incident|Synthetic description|NULL|NULL
INC-02|POL-01|2026-11-24|2026-11-24|administrativo|Synthetic claim|Synthetic description 2|SYNTHETIC-CLAIM|2026-11-25
[ALERTAS_SISTEMA]
ALE-01|Sala Descubierta|Critica|Synthetic alert|0|2026-11-23 08:00:00
FIXTURE;
    writeSynthetic($root . '/database/datos_prueba_sgiel.txt', $manifest . "\n");
    if ($prepareOnly) {
        require_once $root . '/config/bootstrap.php';
        echo "PASS public dependency closure and bootstrap (no database)\n";
    } else {
    require_once $root . '/lib/Seed/NativeMysqlFactory.php';
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($root): void {
        $db = $owner->connection();
        sqlFile($db, $root . '/database/migrations/039_liquidacion_ajuste.sql');
        $db->exec("INSERT INTO rol(id_rol,nombre_rol,descripcion) VALUES (1,'Synthetic Director','fixture')");
        $db->exec("INSERT INTO usuario(id_rol,username,email,password_hash,activo) VALUES (1,'synthetic_director','director@example.invalid','synthetic',1)");
        $before = $db->query("SELECT * FROM usuario WHERE username='synthetic_director'")->fetch(PDO::FETCH_ASSOC);
        $backup = snapshotSql($owner->connection());
        requireCheck(str_contains($backup, "'synthetic_director'"), 'snapshot identity');
        requireCheck(file_put_contents($root . '/storage/backups/dump.sql', $backup) === strlen($backup), 'snapshot write');
        $port = (int)$owner->connection()->query('SELECT @@port')->fetchColumn();
        $password = bin2hex(random_bytes(24));
        $db->exec("CREATE USER 'seed_fixture_cli'@'127.0.0.1' IDENTIFIED BY '".$password."'");
        $db->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON seed_fixture.* TO 'seed_fixture_cli'@'127.0.0.1'");
        $config = ['SGIEL_DB_HOST'=>'127.0.0.1','SGIEL_DB_PORT'=>(string)$port,'SGIEL_DB_NAME'=>'seed_fixture','SGIEL_DB_USER'=>'seed_fixture_cli','SGIEL_DB_PASSWORD'=>$password];
        writeSynthetic($root . '/config/local.php', '<?php return ' . var_export($config, true) . ';');
        $env = NativeMysqlFactory::environment(static fn($key) => getenv($key));
        $p = proc_open([PHP_BINARY, $root . '/bin/seed-f1-ghibli40.php'], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, $root, $env, ['bypass_shell'=>true]);
        requireCheck(is_resource($p), 'CLI spawn'); fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $code = proc_close($p);
        $expected = ['usuarios'=>0,'personal_voluntario'=>2,'auxiliares_sala'=>0,'espacios_formativos'=>1,'asignaciones_custodia'=>1,'jornadas_laborales'=>5,'tutores_responsables'=>1,'infantes'=>1,'matriculas'=>1,'lista_espera_fifo'=>0,'fichas_medicas'=>1,'alergias_infante'=>0,'vacunas_infante'=>1,'certificados_apto_fisico'=>1,'estudios_cardiograma'=>1,'asistencias_hoy'=>1,'polizas_seguro'=>1,'liquidaciones'=>1,'retiros_anticipados'=>1,'avisos_inasistencia'=>1,'reportes_memoria'=>2,'incidencias_seguros'=>2,'alertas_sistema'=>1];
        $expectedOut = json_encode(['status'=>'success','summary'=>$expected], JSON_PRETTY_PRINT) . PHP_EOL;
        requireCheck($code === 0 && $out === $expectedOut && $err === '', 'CLI mismatch exit='.$code.' stdout='.json_encode($out).' stderr='.json_encode($err));
        $db = $owner->connection();
        requireCheck($db->query("SELECT * FROM usuario WHERE username='synthetic_director'")->fetch(PDO::FETCH_ASSOC) === $before, 'director changed');
        $liq = $db->query('SELECT total_horas_liquidadas,tarifa_hora_congelada,ajuste_monto,monto_total FROM liquidacion')->fetchAll(PDO::FETCH_ASSOC);
        requireCheck($liq === [['total_horas_liquidadas'=>'25.00','tarifa_hora_congelada'=>'4200.00','ajuste_monto'=>'1500.00','monto_total'=>'106500.00']], 'LIQ-01 totals');
        requireCheck((int)$db->query('SELECT COUNT(*) FROM liquidacion_jornada')->fetchColumn() === 5, 'LIQ-01 journeys');
        requireCheck((int)$db->query('SELECT COUNT(*) FROM personal_voluntario')->fetchColumn() === 2 && (int)$db->query('SELECT COUNT(*) FROM jornada')->fetchColumn() === 5, 'stored counts');
        $checks = [
            "SELECT COUNT(*) FROM retiro_infante r JOIN retiro_evento e ON e.id_retiro=r.id_retiro JOIN asistencia_infante a ON a.id_asistencia=r.id_asistencia JOIN asignacion_sala_turno s ON s.id_asignacion=r.id_asignacion JOIN usuario u ON u.id_usuario=r.id_usuario WHERE a.id_asignacion_custodia=s.id_asignacion AND u.username='synthetic_director' AND r.activo=1 AND e.tipo='Registro' AND e.motivo='Synthetic departure' AND e.id_usuario=u.id_usuario AND r.registrado_en='2026-11-23 10:00:00' AND e.registrado_en=r.registrado_en" => 1,
            "SELECT COUNT(*) FROM aviso_inasistencia a JOIN auxiliar_sala x ON x.id_auxiliar=a.id_auxiliar JOIN personal_voluntario v ON v.id_voluntario=x.id_voluntario WHERE v.dni='90000002' AND a.fecha_ausencia='2026-11-24' AND a.turno='Manana' AND a.tipo_novedad='Inasistencia Total' AND a.motivo='Synthetic notice' AND a.estado='Vigente'" => 1,
            "SELECT COUNT(*) FROM memoria_anual_ia m JOIN usuario u ON u.id_usuario=m.aprobado_por_directora WHERE m.texto_final_editado='Synthetic approved' AND m.estado_documento='Aprobado Oficial' AND m.declaracion_revision_humana=1 AND u.username='synthetic_director' AND m.fecha_hora_aprobacion='2025-12-15 10:00:00'" => 1,
            "SELECT COUNT(*) FROM annual_report_reopenings r JOIN memoria_anual_ia m ON m.id_memoria=r.report_id JOIN usuario u ON u.id_usuario=r.actor_id WHERE m.texto_final_editado='Synthetic reopened' AND m.aprobado_por_directora IS NULL AND m.fecha_hora_aprobacion IS NULL AND r.year=2025 AND r.version=1 AND r.reason='Synthetic reason' AND u.username='synthetic_director' AND JSON_UNQUOTE(JSON_EXTRACT(r.report_json,'$.estado_documento'))='Aprobado Oficial'" => 1,
            "SELECT COUNT(*) FROM insurance_incident i JOIN poliza_seguro p ON p.id_poliza=i.policy_id JOIN usuario u ON u.id_usuario=i.actor_id WHERE p.numero_poliza='SYNTHETIC-01' AND u.username='synthetic_director' AND i.title='Synthetic incident' AND i.event_date='2026-11-23' AND i.kind='incidente' AND i.description='Synthetic description' AND i.known_date IS NULL AND i.claim_reference IS NULL AND i.notification_date IS NULL" => 1,
            "SELECT COUNT(*) FROM insurance_incident i JOIN poliza_seguro p ON p.id_poliza=i.policy_id WHERE p.numero_poliza='SYNTHETIC-01' AND i.title='Synthetic claim' AND i.known_date='2026-11-24' AND i.claim_reference='SYNTHETIC-CLAIM' AND i.notification_date='2026-11-25' AND i.kind='administrativo'" => 1,
            "SELECT COUNT(*) FROM alerta_sistema WHERE tipo_alerta='Sala Descubierta' AND prioridad='Critica' AND mensaje='Synthetic alert' AND leida=0 AND fecha_creacion='2026-11-23 08:00:00'" => 1,
            "SELECT COUNT(*) FROM vacuna_infante v JOIN ficha_medica f ON f.id_ficha=v.id_ficha JOIN infante i ON i.id_infante=f.id_infante WHERE i.dni='90000004' AND v.nombre_vacuna='Synthetic vaccine' AND v.estado_vacunacion='Pendiente' AND v.fecha_aplicacion IS NULL" => 1,
            "SELECT COUNT(*) FROM apto_fisico a JOIN ficha_medica f ON f.id_ficha=a.id_ficha WHERE a.profesional_firmante='Synthetic Doctor' AND a.matricula_profesional='MP 1234' AND a.resultado='Apto'" => 1,
            "SELECT COUNT(*) FROM estudio_cardiograma c JOIN ficha_medica f ON f.id_ficha=c.id_ficha WHERE c.cardiologo_firmante='Synthetic Doctor' AND c.matricula_profesional='MP 1234' AND c.resultado='Normal' AND c.indicaciones_cuidado='Synthetic advice'" => 1,
        ];
        foreach ($checks as $sql => $count) requireCheck((int)$db->query($sql)->fetchColumn() === $count, 'state mismatch: ' . $sql);
        echo "PASS synthetic F1 CLI counts and LIQ-01\n";
    });
    }
} catch (Throwable $e) { $failure = $e->getMessage(); }
finally {
    if ($ownedRoot && $root !== null && is_dir($root)) {
        try { removeOwnedTree($root); } catch (Throwable $e) { $failure = ($failure ?? '') . ' cleanup: ' . $e->getMessage() . ' root=' . $root; }
    }
}
if ($failure !== null) { fwrite(STDERR, 'FAIL ' . $failure . "\n"); exit(1); }
