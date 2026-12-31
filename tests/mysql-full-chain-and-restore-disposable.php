<?php
declare(strict_types=1);
// Full-chain 001-035 upgrade replay from authentic historical 22a1043 baseline +
// T5/S7 whole-database mysqldump backup, partial-DDL failure injection, full DB restore,
// exact table/view/trigger/row parity verification, and operational schema_migrations ledger proof.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
const MYSQLDUMP = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqldump.exe';
const MYSQL_CLI = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe';

if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld=' . MYSQLD]) {
    fwrite(STDERR, 'Usage: php tests/mysql-full-chain-and-restore-disposable.php --isolated-only --mysqld=' . MYSQLD . "\n");
    exit(1);
}

function splitSqlFull(string $sql): array
{
    $statements = [];
    $delimiter = ';';
    $buffer = '';
    $inSingle = false;
    $inDouble = false;
    $inBlockComment = false;

    foreach (preg_split('/\r?\n/', $sql) as $line) {
        if (!$inSingle && !$inDouble && !$inBlockComment && preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m)) {
            if (trim($buffer) !== '') {
                $statements[] = trim($buffer);
                $buffer = '';
            }
            $delimiter = $m[1];
            continue;
        }
        $len = strlen($line);
        $dLen = strlen($delimiter);
        for ($i = 0; $i < $len; $i++) {
            $ch = $line[$i];
            $next = $i + 1 < $len ? $line[$i + 1] : '';
            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }
            if (!$inSingle && !$inDouble) {
                if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($line[$i + 2]))) {
                    break;
                }
                if ($ch === '/' && $next === '*') {
                    $inBlockComment = true;
                    $i++;
                    continue;
                }
                if (substr($line, $i, $dLen) === $delimiter) {
                    if (trim($buffer) !== '') {
                        $statements[] = trim($buffer);
                    }
                    $buffer = '';
                    $i += $dLen - 1;
                    continue;
                }
            }
            if ($ch === "'" && !$inDouble) {
                if ($inSingle && $next === "'") {
                    $buffer .= "''";
                    $i++;
                    continue;
                }
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle) {
                if ($inDouble && $next === '"') {
                    $buffer .= '""';
                    $i++;
                    continue;
                }
                $inDouble = !$inDouble;
            } elseif ($ch === '\\' && ($inSingle || $inDouble) && $i + 1 < $len) {
                $buffer .= $ch . $next;
                $i++;
                continue;
            }
            $buffer .= $ch;
        }
        if ($buffer !== '') {
            $buffer .= "\n";
        }
    }
    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }
    return $statements;
}

function execSqlFull(PDO $db, string $sql): void
{
    foreach (splitSqlFull($sql) as $stmtSql) {
        $stmt = $db->query($stmtSql);
        if ($stmt === false) {
            throw new RuntimeException('sql_query_failed');
        }
        do {
            if ($stmt->columnCount() > 0) {
                $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } while ($stmt->nextRowset());
        $stmt->closeCursor();
    }
}

function captureWholeDatabaseState(PDO $db, string $schema): array
{
    $tables = $db->query("SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.tables WHERE TABLE_SCHEMA = " . $db->quote($schema) . " ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
    $triggers = $db->query("SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE, ACTION_TIMING FROM information_schema.triggers WHERE TRIGGER_SCHEMA = " . $db->quote($schema) . " ORDER BY TRIGGER_NAME")->fetchAll(PDO::FETCH_ASSOC);
    $routines = $db->query("SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.routines WHERE ROUTINE_SCHEMA = " . $db->quote($schema) . " ORDER BY ROUTINE_NAME")->fetchAll(PDO::FETCH_ASSOC);
    $rowsByTable = [];
    foreach ($tables as $t) {
        if ($t['TABLE_TYPE'] !== 'BASE TABLE') {
            continue;
        }
        $name = $t['TABLE_NAME'];
        $rows = $db->query('SELECT * FROM `' . str_replace('`', '``', $name) . '`')->fetchAll(PDO::FETCH_ASSOC);
        $rowsByTable[$name] = $rows;
    }
    return [
        'tables' => $tables,
        'triggers' => $triggers,
        'routines' => $routines,
        'rows' => $rowsByTable,
    ];
}

function runExternalCli(array $cmd, ?string $stdinFile, ?string $stdoutFile, array $env): void
{
    $descriptors = [
        0 => $stdinFile !== null ? ['file', $stdinFile, 'r'] : ['pipe', 'r'],
        1 => $stdoutFile !== null ? ['file', $stdoutFile, 'w'] : ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $p = proc_open($cmd, $descriptors, $pipes, dirname(MYSQLD), $env, ['bypass_shell' => true]);
    if (!is_resource($p)) {
        throw new RuntimeException('cli_spawn_failed');
    }
    if ($stdinFile === null && isset($pipes[0])) {
        fclose($pipes[0]);
    }
    if ($stdoutFile === null && isset($pipes[1])) {
        stream_get_contents($pipes[1]);
        fclose($pipes[1]);
    }
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $code = proc_close($p);
    if ($code !== 0) {
        throw new RuntimeException('cli_exit_' . $code . ': ' . trim((string)$err));
    }
}

$repo = dirname(__DIR__);
$mirror = null;
$dumpFile = null;
$failed = false;
$phase = 'provenance';

try {
    if (!is_file(MYSQLDUMP) || is_link(MYSQLDUMP) || !is_file(MYSQL_CLI) || is_link(MYSQL_CLI)) {
        throw new RuntimeException('missing_mysql_cli');
    }
    $gitShow = static function (string $object, string $expectedHash) use ($repo): string {
        $p = proc_open(['git', 'show', $object], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, $repo, null, ['bypass_shell' => true]);
        if (!is_resource($p)) throw new RuntimeException('git_spawn');
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        if (proc_close($p) !== 0 || !is_string($out) || !hash_equals($expectedHash, sha1('blob ' . strlen($out) . "\0" . $out))) {
            throw new RuntimeException('git_blob');
        }
        return $out;
    };

    $historicalSchema = $gitShow('22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql', '3e596158f33ccd5e3615d0313f88589cc24b47d2');
    $migrationPaths = glob($repo . '/database/migrations/*.sql') ?: [];
    sort($migrationPaths, SORT_STRING);
    if (count($migrationPaths) < 35) {
        throw new RuntimeException('expected_at_least_35_migrations_got_' . count($migrationPaths));
    }
    $migrations = [];
    foreach ($migrationPaths as $path) {
        if (is_link($path) || !is_file($path)) throw new RuntimeException('invalid_migration_file');
        $content = (string)file_get_contents($path);
        $migrations[basename($path)] = [
            'sql' => $content,
            'sha256' => hash('sha256', $content),
        ];
    }

    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror = $temp . '/full-chain-restore-' . bin2hex(random_bytes(16));
    if (!mkdir($mirror, 0700)) throw new RuntimeException('mirror_create');
    foreach (['lib', 'lib/Seed', 'database', 'storage'] as $dir) {
        if (!mkdir($mirror . '/' . $dir, 0700)) throw new RuntimeException('mirror_create');
    }
    $factory = 'lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo . '/' . $factory) || !is_file($repo . '/' . $factory) || !copy($repo . '/' . $factory, $mirror . '/' . $factory)) {
        throw new RuntimeException('mirror_copy');
    }
    if (file_put_contents($mirror . '/database/schema.sql', $historicalSchema) !== strlen($historicalSchema)) {
        throw new RuntimeException('mirror_schema');
    }
    $dumpFile = $mirror . '/whole-db-backup.sql';

    require $mirror . '/' . $factory;
    $env = NativeMysqlFactory::environment(static fn(string $k) => getenv($k));
    $phase = 'factory';

    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($migrations, $dumpFile, $env, &$phase): void {
        $db = $owner->connection();
        $port = (int)$db->query('SELECT @@port')->fetchColumn();
        if ($port < 1024 || $port === 3306) {
            throw new RuntimeException('invalid_owned_port');
        }

        // 1. Seed realistic pre-migration legacy data on authentic 22a1043 baseline
        $phase = 'seed_historical';
        $db->exec("INSERT INTO rol (id_rol, nombre_rol, descripcion) VALUES (1, 'SuperAdmin', 'Admin'), (2, 'Auxiliar de Sala', 'Auxiliar')");
        $db->exec("INSERT INTO usuario (id_usuario, id_rol, username, email, password_hash, activo) VALUES (1, 1, 'dir_chain', 'dir@example.invalid', 'hash1', 1), (2, 2, 'aux_chain', 'aux@example.invalid', 'hash2', 1)");
        $db->exec("INSERT INTO personal_voluntario (id_voluntario, id_usuario, dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje, activo) VALUES (1, 2, '20000010', 'Ana', 'Cadena', '5493764000010', 'Auxiliar de Sala', '1234', 1)");
        $db->exec("INSERT INTO auxiliar_sala (id_auxiliar, id_voluntario) VALUES (1, 1)");
        $db->exec("INSERT INTO espacio_formativo (id_espacio, nombre_espacio, tipo_espacio, turno, cupo_maximo, cupo_disponible) VALUES (1, 'Sala Sol', 'Salita Maternal', 'Manana', 20, 19)");
        $db->exec("INSERT INTO asignacion_sala_turno (id_asignacion, id_auxiliar, id_espacio, fecha_asignacion, turno, estado_cobertura, asignado_por_directora) VALUES (1, 1, 1, '2026-06-01', 'Manana', 'Activa', 1)");
        $db->exec("INSERT INTO tutor_responsable (id_tutor, dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio) VALUES (1, '30000010', 'Laura', 'Cadena', 'Madre', '5493764000011', 'Centro')");
        $db->exec("INSERT INTO infante (id_infante, id_tutor, dni, nombre, apellido, fecha_nacimiento) VALUES (1, 1, '40000010', 'Leo', 'Cadena', '2023-02-10')");
        $db->exec("INSERT INTO matricula (id_matricula, id_infante, id_espacio, ciclo_lectivo, fecha_alta, estado_matricula) VALUES (1, 1, 1, 2026, '2026-03-01', 'Vigente')");
        $db->exec("INSERT INTO asistencia_infante (id_asistencia, id_matricula, id_asignacion_custodia, fecha, estado_presentismo, hora_registro) VALUES (1, 1, 1, '2026-06-01', 'Presente', '08:15:00')");
        $db->exec("INSERT INTO ficha_medica (id_ficha, id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23, ultima_actualizacion) VALUES (1, 1, 'O', '+', 14.50, 95.00, 0, '2026-03-01')");
        $db->exec("INSERT INTO vacuna_infante (id_vacuna, id_ficha, nombre_vacuna, dosis, fecha_aplicacion) VALUES (1, 1, 'Triple Viral', '1ra dosis', '2025-05-01')");
        $db->exec("INSERT INTO alergia_infante (id_alergia, id_ficha, alergeno, severidad, menu_sustituto_indicado) VALUES (1, 1, 'Mani', 'Moderada', 'Sin frutos secos')");
        $db->exec("INSERT INTO apto_fisico (id_apto, id_ficha, fecha_emision, fecha_vencimiento, profesional_firmante, matricula_profesional, observaciones) VALUES (1, 1, '2026-03-01', '2027-03-01', 'Dr. Cadena', 'MP-5678', 'Apto')");
        $db->exec("INSERT INTO poliza_seguro (id_poliza, numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vigencia_desde, fecha_vencimiento, estado_poliza) VALUES (1, 'CHAIN-001', 'Aseguradora Chain', 'Edilicio EBY', '2026-01-01', '2026-12-31', 'Vigente')");
        $db->exec("INSERT INTO memoria_anual_ia (id_memoria, anio_ejercicio, prompt_metricas_anonimas, borrador_generado_ollama, estado_documento, declaracion_revision_humana, fecha_hora_aprobacion, aprobado_por_directora) VALUES (1, 2025, '{}', 'Borrador 2025', 'Aprobado Oficial', 1, '2026-05-01 12:00:00', 1)");
        $db->exec("INSERT INTO jornada (id_jornada, id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES (1, 1, '2026-06-01', '08:00:00', '12:00:00', 4.00, 'Cerrada')");
        $db->exec("INSERT INTO liquidacion (id_liquidacion, id_voluntario, fecha_desde, fecha_hasta, total_horas_liquidadas, tarifa_hora_congelada, monto_total, fecha_emision) VALUES (1, 1, '2026-06-01', '2026-06-07', 4.00, 1000.00, 4000.00, '2026-06-08 10:00:00')");

        // 2. Create operational schema_migrations ledger (T5/S7)
        $phase = 'ledger_create';
        $db->exec("CREATE TABLE `schema_migrations` (
            `version` varchar(120) NOT NULL,
            `checksum_sha256` char(64) NOT NULL,
            `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`version`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci");

        // 3. Replay ENTIRE 001..035 chain sequentially and record each in schema_migrations
        $insLedger = $db->prepare('INSERT INTO schema_migrations (version, checksum_sha256) VALUES (?, ?)');
        foreach ($migrations as $name => $meta) {
            $phase = 'replay_' . $name;
            execSqlFull($db, $meta['sql']);
            $insLedger->execute([$name, $meta['sha256']]);
        }
        // Clean up retained migration helper procedures left by 007/014/015/016/018 (operational hygiene)
        foreach (['sgiel_migrate_007', 'sgiel_migrate_014', 'sgiel_migrate_015', 'sgiel_migrate_016', 'sgiel_migrate_018'] as $proc) {
            $db->exec('DROP PROCEDURE IF EXISTS ' . $proc);
        }

        $expectedMigrations = count($migrations);
        if ((int)$db->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn() !== $expectedMigrations) {
            throw new RuntimeException('ledger_count_mismatch');
        }
        // Verify legacy data survived intact through all 35 migrations
        if ((int)$db->query("SELECT COUNT(*) FROM infante WHERE dni='40000010'")->fetchColumn() !== 1) throw new RuntimeException('chain_lost_infante');
        if ((int)$db->query("SELECT COUNT(*) FROM vacuna_infante WHERE id_vacuna=1 AND estado_vacunacion='Aplicada'")->fetchColumn() !== 1) throw new RuntimeException('chain_lost_vacuna');
        if ((int)$db->query("SELECT COUNT(*) FROM parametro_sistema WHERE id=1 AND ia_modelo='llama3.1:8b' AND vacante_horas=120")->fetchColumn() !== 1) throw new RuntimeException('chain_bad_settings');
        if ((int)$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE TABLE_SCHEMA='seed_fixture' AND TABLE_NAME='personal_voluntario' AND COLUMN_NAME='pin_hash'")->fetchColumn() !== 0) throw new RuntimeException('chain_orphan_pin_hash');
        echo "FULL_CHAIN_REPLAY ok ({$expectedMigrations}/{$expectedMigrations} migrations + ledger)\n";

        // 4. Capture complete pre-backup database snapshot (all tables, triggers, views, routines, rows)
        $phase = 'snapshot_pre_backup';
        $beforeBackup = captureWholeDatabaseState($db, 'seed_fixture');

        // 5. Execute REAL whole-database mysqldump backup against owned dynamic port
        $phase = 'mysqldump_backup';
        runExternalCli([
            MYSQLDUMP,
            '--no-defaults',
            '--host=127.0.0.1',
            '--port=' . $port,
            '--user=root',
            '--single-transaction',
            '--routines',
            '--triggers',
            '--events',
            '--set-gtid-purged=OFF',
            'seed_fixture',
        ], null, $dumpFile, $env);
        if (!is_file($dumpFile) || filesize($dumpFile) < 10000) {
            throw new RuntimeException('backup_file_invalid');
        }
        echo "WHOLE_DB_BACKUP ok (bytes=" . filesize($dumpFile) . ")\n";

        // 6. Simulate a partial-DDL failure (mid-migration DDL mutation + failed step; ROLLBACK cannot undo DDL)
        $phase = 'partial_ddl_failure';
        $db->beginTransaction();
        $db->exec('ALTER TABLE poliza_seguro ADD COLUMN broken_partial_col VARCHAR(50) NULL');
        $db->exec('DROP TABLE password_recovery_request');
        try {
            $db->exec('ALTER TABLE poliza_seguro ADD COLUMN broken_partial_col VARCHAR(50) NULL');
            throw new RuntimeException('expected_partial_ddl_fail');
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }
        // Confirm database is indeed corrupted after partial DDL despite rollback
        $hasBrokenCol = (int)$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE TABLE_SCHEMA='seed_fixture' AND TABLE_NAME='poliza_seguro' AND COLUMN_NAME='broken_partial_col'")->fetchColumn();
        $hasDroppedTbl = (int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE TABLE_SCHEMA='seed_fixture' AND TABLE_NAME='password_recovery_request'")->fetchColumn();
        if ($hasBrokenCol !== 1 || $hasDroppedTbl !== 0) {
            throw new RuntimeException('partial_ddl_not_observed');
        }
        echo "PARTIAL_DDL_FAILURE_OBSERVED ok\n";

        // 7. Full database recovery: drop corrupted DB, recreate empty DB, restore from mysqldump via mysql.exe
        $phase = 'whole_db_restore';
        $db->exec('DROP DATABASE seed_fixture');
        $db->exec('CREATE DATABASE seed_fixture CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');
        runExternalCli([
            MYSQL_CLI,
            '--no-defaults',
            '--host=127.0.0.1',
            '--port=' . $port,
            '--user=root',
            'seed_fixture',
        ], $dumpFile, null, $env);
        $db->exec('USE seed_fixture');

        // 8. Verify 100% whole-database parity (tables, views, triggers, routines, and every row of every table!)
        $phase = 'parity_check';
        $afterRestore = captureWholeDatabaseState($db, 'seed_fixture');
        if ($afterRestore['tables'] !== $beforeBackup['tables']) throw new RuntimeException('restore_tables_mismatch');
        if ($afterRestore['triggers'] !== $beforeBackup['triggers']) throw new RuntimeException('restore_triggers_mismatch');
        if ($afterRestore['routines'] !== $beforeBackup['routines']) throw new RuntimeException('restore_routines_mismatch');
        if ($afterRestore['rows'] !== $beforeBackup['rows']) throw new RuntimeException('restore_rows_mismatch');
        // Verify restored immutability trigger (029) still enforces RF-08 after restore!
        try {
            $db->exec('DELETE FROM log_auditoria');
            throw new RuntimeException('restored_trigger_did_not_fire');
        } catch (PDOException $e) {
            if (($e->errorInfo[0] ?? '') !== '45000' || (int)($e->errorInfo[1] ?? 0) !== 1644) {
                throw $e;
            }
        }
        echo 'WHOLE_DB_RESTORE_PARITY ok (tables=' . count($afterRestore['tables']) . ' triggers=' . count($afterRestore['triggers']) . ")\n";
    });
} catch (Throwable $e) {
    if ($e instanceof PDOException) {
        fwrite(STDERR, 'PDO phase=' . $phase . ' sqlstate=' . ($e->errorInfo[0] ?? 'unknown') . ' errno=' . ($e->errorInfo[1] ?? 'unknown') . "\n");
    }
    fwrite(STDERR, 'FAILED phase=' . $phase . ' ' . $e->getMessage() . "\n");
    $failed = true;
} finally {
    if ($dumpFile !== null && is_file($dumpFile) && !is_link($dumpFile) && !unlink($dumpFile)) {
        $failed = true;
    }
    if ($mirror !== null && is_dir($mirror) && !is_link($mirror)) {
        foreach (['lib/Seed/NativeMysqlFactory.php', 'database/schema.sql'] as $file) {
            $p = $mirror . '/' . $file;
            if (is_file($p) && !is_link($p) && !unlink($p)) $failed = true;
        }
        foreach (['lib/Seed', 'lib', 'database', 'storage', ''] as $dir) {
            $p = $mirror . ($dir === '' ? '' : '/' . $dir);
            if (is_dir($p) && !is_link($p) && !@rmdir($p)) {
                fwrite(STDERR, "MIRROR_RETAINED $mirror\n");
                $failed = true;
                break;
            }
        }
    }
}
exit($failed ? 1 : 0);
