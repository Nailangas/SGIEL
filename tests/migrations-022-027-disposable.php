<?php
declare(strict_types=1);
// Isolated disposable MySQL 8.4.3 verification for migrations 022-027 in coherent groups:
// - Group 022-023: liquidation snapshot immutability + annual report discard
// - Group 024-025 & 027: alerts evolution chain (after 015+016 prerequisite) + jornada annulment
// - Group 026: password recovery auxiliary persistence
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld=' . MYSQLD]) {
    fwrite(STDERR, 'Usage: php tests/migrations-022-027-disposable.php --isolated-only --mysqld=' . MYSQLD . "\n");
    exit(1);
}

function splitSqlStatements(string $sql): array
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

function execSqlScript(PDO $db, string $sql): void
{
    foreach (splitSqlStatements($sql) as $stmtSql) {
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

$repo = dirname(__DIR__);
$mirror = null;
$failed = false;
$phase = 'provenance';

try {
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
    $migrationFiles = [
        '015' => '015_vacuna_contract.sql',
        '016' => '016_vaccine_pending_alert.sql',
        '022' => '022_liquidacion_jornadas.sql',
        '023' => '023_memoria_descarte.sql',
        '024' => '024_alerta_apto_vencido.sql',
        '025' => '025_alerta_omision_asistencia.sql',
        '026' => '026_password_recovery.sql',
        '027' => '027_alerta_jornada_regularizacion.sql',
    ];
    $migrations = [];
    foreach ($migrationFiles as $id => $file) {
        $p = $repo . '/database/migrations/' . $file;
        if (is_link($p) || !is_file($p)) throw new RuntimeException('missing_migration_' . $id);
        $migrations[$id] = (string)file_get_contents($p);
    }

    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror = $temp . '/migrations-022-027-' . bin2hex(random_bytes(16));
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

    require $mirror . '/' . $factory;
    $phase = 'factory';

    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($migrations, &$phase): void {
        $db = $owner->connection();
        $reject = static function (callable $action, string $state, int $errno, string $msgFragment = ''): void {
            try {
                $action();
            } catch (PDOException $e) {
                if (($e->errorInfo[0] ?? null) === $state && (int)($e->errorInfo[1] ?? 0) === $errno && ($msgFragment === '' || str_contains($e->getMessage(), $msgFragment))) {
                    return;
                }
                fwrite(STDERR, 'UNEXPECTED sqlstate=' . ($e->errorInfo[0] ?? 'unknown') . ' errno=' . ($e->errorInfo[1] ?? 'unknown') . ' msg=' . $e->getMessage() . "\n");
                throw $e;
            }
            throw new RuntimeException('expected_rejection');
        };

        // Seed synthetic legacy data on authentic 22a1043 baseline
        $phase = 'seed_legacy';
        $db->exec("INSERT INTO rol (id_rol, nombre_rol, descripcion) VALUES (1, 'SuperAdmin', 'Admin'), (2, 'Auxiliar de Sala', 'Auxiliar')");
        $db->exec("INSERT INTO usuario (id_usuario, id_rol, username, email, password_hash, activo) VALUES (1, 1, 'dir_syn', 'dir@example.invalid', 'hash1', 1), (2, 2, 'aux_syn', 'aux@example.invalid', 'hash2', 1)");
        $db->exec("INSERT INTO personal_voluntario (id_voluntario, id_usuario, dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje, activo) VALUES (1, 2, '20000001', 'Ana', 'Sintetica', '5493764000001', 'Auxiliar de Sala', '1234', 1)");
        $db->exec("INSERT INTO jornada (id_jornada, id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES (10, 1, '2026-05-01', '08:00:00', '12:00:00', 4.00, 'Cerrada'), (11, 1, '2026-05-10', '08:00:00', NULL, NULL, 'Inconclusa')");
        $db->exec("INSERT INTO liquidacion (id_liquidacion, id_voluntario, fecha_desde, fecha_hasta, total_horas_liquidadas, tarifa_hora_congelada, monto_total, fecha_emision) VALUES (100, 1, '2026-05-01', '2026-05-07', 4.00, 1000.00, 4000.00, '2026-05-08 10:00:00')");
        $db->exec("INSERT INTO memoria_anual_ia (id_memoria, anio_ejercicio, prompt_metricas_anonimas, borrador_generado_ollama, estado_documento, declaracion_revision_humana) VALUES (5, 2025, '{}', 'Borrador legado', 'Borrador Preliminar', 0)");
        $db->exec("INSERT INTO alerta_sistema (id_alerta, tipo_alerta, prioridad, mensaje, leida) VALUES (1, 'Vencimiento Seguro EBY', 'Critica', 'Alerta previa', 0)");

        // Prerequisites 015 + 016 for 024
        $phase = 'prereq_015_016';
        execSqlScript($db, $migrations['015']);
        execSqlScript($db, $migrations['016']);
        $db->exec('DROP PROCEDURE IF EXISTS sgiel_migrate_015');
        $db->exec('DROP PROCEDURE IF EXISTS sgiel_migrate_016');

        // === GROUP 022-023 ===
        $phase = '022_first';
        $liqBefore = $db->query('SELECT * FROM liquidacion ORDER BY id_liquidacion')->fetchAll(PDO::FETCH_ASSOC);
        $jorBefore = $db->query('SELECT * FROM jornada ORDER BY id_jornada')->fetchAll(PDO::FETCH_ASSOC);
        execSqlScript($db, $migrations['022']);
        if ((int)$db->query('SELECT COUNT(*) FROM liquidacion_jornada')->fetchColumn() !== 0) throw new RuntimeException('022_unexpected_backfill');
        if ($db->query('SELECT * FROM liquidacion ORDER BY id_liquidacion')->fetchAll(PDO::FETCH_ASSOC) !== $liqBefore) throw new RuntimeException('022_liq_changed');
        if ($db->query('SELECT * FROM jornada ORDER BY id_jornada')->fetchAll(PDO::FETCH_ASSOC) !== $jorBefore) throw new RuntimeException('022_jor_changed');
        $db->exec("INSERT INTO liquidacion_jornada (id_liquidacion, id_jornada, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES (100, 10, '2026-05-01', '08:00:00', '12:00:00', 4.00, 'Cerrada')");
        $reject(static fn() => $db->exec("INSERT INTO liquidacion_jornada (id_liquidacion, id_jornada, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES (100, 10, '2026-05-01', '08:00:00', '12:00:00', 4.00, 'Cerrada')"), '23000', 1062);
        $reject(static fn() => $db->exec("INSERT INTO liquidacion_jornada (id_liquidacion, id_jornada, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES (999, 11, '2026-05-02', '08:00:00', '12:00:00', 4.00, 'Cerrada')"), '23000', 1452);
        $reject(static fn() => $db->exec("UPDATE liquidacion_jornada SET horas_trabajadas = 5.00 WHERE id_jornada = 10"), '45000', 1644, 'Liquidation journey snapshots are immutable');
        $reject(static fn() => $db->exec("DELETE FROM liquidacion_jornada WHERE id_jornada = 10"), '45000', 1644, 'Liquidation journey snapshots are immutable');
        $reject(static fn() => execSqlScript($db, $migrations['022']), '42S01', 1050);
        echo "MIGRATION_022 ok\n";

        $phase = '023_first';
        $memBefore = $db->query('SELECT * FROM memoria_anual_ia ORDER BY id_memoria')->fetchAll(PDO::FETCH_ASSOC);
        execSqlScript($db, $migrations['023']);
        $memAfter = $db->query('SELECT * FROM memoria_anual_ia ORDER BY id_memoria')->fetchAll(PDO::FETCH_ASSOC);
        if (count($memAfter) !== 1 || $memAfter[0]['estado_documento'] !== 'Borrador Preliminar' || $memAfter[0]['fecha_hora_descarte'] !== null || $memAfter[0]['descartado_por_directora'] !== null || $memAfter[0]['motivo_descarte'] !== null) {
            throw new RuntimeException('023_row_preservation');
        }
        $db->exec("UPDATE memoria_anual_ia SET estado_documento='Descartado', fecha_hora_descarte='2026-06-01 10:00:00', descartado_por_directora=1, motivo_descarte='Reemplazado' WHERE id_memoria=5");
        $reject(static fn() => $db->exec("UPDATE memoria_anual_ia SET descartado_por_directora=999 WHERE id_memoria=5"), '23000', 1452);
        $reject(static fn() => execSqlScript($db, $migrations['023']), '42S21', 1060);
        echo "MIGRATION_023 ok\n";

        // === GROUP 024-025 & 027 ===
        $phase = '024_first';
        execSqlScript($db, $migrations['024']);
        if ((int)$db->query("SELECT COUNT(*) FROM alerta_sistema WHERE id_alerta=1 AND tipo_alerta='Vencimiento Seguro EBY' AND id_infante_apto IS NULL AND apto_pendiente IS NULL")->fetchColumn() !== 1) {
            throw new RuntimeException('024_legacy_preserved');
        }
        $db->exec("INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, leida, id_infante_apto) VALUES ('Apto Fisico Vencido', 'Media', 'Apto 77', 0, 77)");
        $reject(static fn() => $db->exec("INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, leida, id_infante_apto) VALUES ('Apto Fisico Vencido', 'Media', 'Apto 77 dup', 0, 77)"), '23000', 1062);
        $db->exec("UPDATE alerta_sistema SET leida=1 WHERE tipo_alerta='Apto Fisico Vencido' AND id_infante_apto=77");
        $db->exec("INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, leida, id_infante_apto) VALUES ('Apto Fisico Vencido', 'Media', 'Apto 77 nuevo', 0, 77)");
        $reject(static fn() => execSqlScript($db, $migrations['024']), '42S21', 1060);
        echo "MIGRATION_024 ok\n";

        $phase = '025_first';
        execSqlScript($db, $migrations['025']);
        $db->exec("INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, leida, id_espacio_alerta, fecha_alerta, turno_alerta) VALUES ('Carga de asistencia incompleta', 'Media', 'Omision sala 1', 0, 1, '2026-05-02', 'Manana')");
        $reject(static fn() => $db->exec("INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, leida, id_espacio_alerta, fecha_alerta, turno_alerta) VALUES ('Carga de asistencia incompleta', 'Media', 'Omision sala 1 dup', 0, 1, '2026-05-02', 'Manana')"), '23000', 1062);
        $db->exec("UPDATE alerta_sistema SET leida=1 WHERE tipo_alerta='Carga de asistencia incompleta' AND id_espacio_alerta=1");
        $db->exec("INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, leida, id_espacio_alerta, fecha_alerta, turno_alerta) VALUES ('Carga de asistencia incompleta', 'Media', 'Omision sala 1 reabierta', 0, 1, '2026-05-02', 'Manana')");
        $reject(static fn() => execSqlScript($db, $migrations['025']), '42S21', 1060);
        echo "MIGRATION_025 ok\n";

        // === GROUP 026 ===
        $phase = '026_first';
        execSqlScript($db, $migrations['026']);
        $hex = str_repeat('a', 64);
        $db->exec("INSERT INTO password_recovery_quota (scope, quota_key) VALUES ('a', '$hex'), ('i', '$hex')");
        $reject(static fn() => $db->exec("INSERT INTO password_recovery_quota (scope, quota_key) VALUES ('x', '$hex')"), 'HY000', 3819);
        $db->exec("INSERT INTO password_recovery_state (id_usuario, revision, password_snapshot, attempts) VALUES (1, 1, 'snap', 5)");
        $reject(static fn() => $db->exec("UPDATE password_recovery_state SET attempts = 6 WHERE id_usuario = 1"), 'HY000', 3819);
        $reject(static fn() => $db->exec("INSERT INTO password_recovery_state (id_usuario, attempts) VALUES (999, 0)"), '23000', 1452);
        $db->exec("INSERT INTO password_recovery_request (account_key, ip_key, requested_at) VALUES ('$hex', '$hex', 1700000000)");
        $reject(static fn() => execSqlScript($db, $migrations['026']), '42S01', 1050);
        echo "MIGRATION_026 ok\n";

        // === 027 ===
        $phase = '027_first';
        execSqlScript($db, $migrations['027']);
        if ((int)$db->query("SELECT COUNT(*) FROM alerta_sistema WHERE id_alerta=1 AND id_jornada IS NULL")->fetchColumn() !== 1) {
            throw new RuntimeException('027_no_backfill');
        }
        $db->exec("UPDATE jornada SET estado_jornada='Anulada' WHERE id_jornada=11");
        $db->exec("INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, leida, id_jornada) VALUES ('Jornada Inconclusa', 'Media', 'Jornada 11', 0, 11)");
        $reject(static fn() => $db->exec("INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, leida, id_jornada) VALUES ('Jornada Inconclusa', 'Media', 'Jornada 11 dup', 0, 11)"), '23000', 1062);
        $reject(static fn() => $db->exec("INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, leida, id_jornada) VALUES ('Jornada Inconclusa', 'Media', 'Jornada 999', 0, 999)"), '23000', 1452);
        $reject(static fn() => execSqlScript($db, $migrations['027']), '42S21', 1060);
        echo "MIGRATION_027 ok\n";
    });
} catch (Throwable $e) {
    if ($e instanceof PDOException) {
        fwrite(STDERR, 'PDO phase=' . $phase . ' sqlstate=' . ($e->errorInfo[0] ?? 'unknown') . ' errno=' . ($e->errorInfo[1] ?? 'unknown') . "\n");
    }
    fwrite(STDERR, 'FAILED phase=' . $phase . ' ' . $e->getMessage() . "\n");
    $failed = true;
} finally {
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
