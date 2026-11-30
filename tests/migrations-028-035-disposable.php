<?php
declare(strict_types=1);
// Isolated disposable MySQL 8.4.3 verification for migrations 028-035 on authentic 22a1043 + 001-027 chain:
// - Group 028-031: extended technical sheets + view, audit no-delete trigger, calibration & orphan pin_hash drop, idempotent audit backfill
// - Group 032-035: annual report reopenings, infant departures + triggers, Level-1 secretary AI columns/checks, default Ollama model
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld=' . MYSQLD]) {
    fwrite(STDERR, 'Usage: php tests/migrations-028-035-disposable.php --isolated-only --mysqld=' . MYSQLD . "\n");
    exit(1);
}

function splitSqlStatements028(string $sql): array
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

function execSqlScript028(PDO $db, string $sql): void
{
    foreach (splitSqlStatements028($sql) as $stmtSql) {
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
    $allFiles = glob($repo . '/database/migrations/*.sql') ?: [];
    sort($allFiles, SORT_STRING);
    $migrations = [];
    foreach ($allFiles as $path) {
        if (is_link($path) || !is_file($path)) throw new RuntimeException('invalid_migration_file');
        $num = substr(basename($path), 0, 3);
        $migrations[$num] = (string)file_get_contents($path);
    }
    for ($i = 1; $i <= 35; $i++) {
        $k = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
        if (!isset($migrations[$k])) throw new RuntimeException('missing_migration_' . $k);
    }

    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror = $temp . '/migrations-028-035-' . bin2hex(random_bytes(16));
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

        // Replay prerequisite chain 001..027 cleanly on authentic 22a1043 baseline
        for ($i = 1; $i <= 27; $i++) {
            $k = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
            $phase = 'prereq_' . $k;
            execSqlScript028($db, $migrations[$k]);
        }
        // Clean up retained helper routines from earlier migrations if any
        foreach (['sgiel_migrate_007', 'sgiel_migrate_014', 'sgiel_migrate_015', 'sgiel_migrate_016', 'sgiel_migrate_018'] as $proc) {
            $db->exec('DROP PROCEDURE IF EXISTS ' . $proc);
        }

        // Seed synthetic legacy records across entities before 028-035
        $phase = 'seed_populated';
        $db->exec("INSERT INTO rol (id_rol, nombre_rol, descripcion) VALUES (1, 'SuperAdmin', 'Admin'), (2, 'Auxiliar de Sala', 'Auxiliar')");
        $db->exec("INSERT INTO usuario (id_usuario, id_rol, username, email, password_hash, activo) VALUES (1, 1, 'dir_syn', 'dir@example.invalid', 'hash1', 1), (2, 2, 'aux_syn', 'aux@example.invalid', 'hash2', 1)");
        $db->exec("INSERT INTO personal_voluntario (id_voluntario, id_usuario, dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje, activo) VALUES (1, 2, '20000001', 'Ana', 'Sintetica', '5493764000001', 'Auxiliar de Sala', '1234', 1)");
        $db->exec("INSERT INTO auxiliar_sala (id_auxiliar, id_voluntario) VALUES (1, 1)");
        $db->exec("INSERT INTO espacio_formativo (id_espacio, nombre_espacio, tipo_espacio, turno, cupo_maximo, cupo_disponible) VALUES (1, 'Sala Sol', 'Salita Maternal', 'Manana', 20, 19)");
        $db->exec("INSERT INTO asignacion_sala_turno (id_asignacion, id_auxiliar, id_espacio, fecha_asignacion, turno, estado_cobertura, asignado_por_directora) VALUES (1, 1, 1, '2026-06-01', 'Manana', 'Activa', 1)");
        $db->exec("INSERT INTO tutor_responsable (id_tutor, dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio) VALUES (1, '30000001', 'Laura', 'Tutora', 'Madre', '5493764000000', 'Centro')");
        $db->exec("INSERT INTO infante (id_infante, id_tutor, dni, nombre, apellido, fecha_nacimiento) VALUES (1, 1, '40000001', 'Leo', 'Infante', '2023-02-10')");
        $db->exec("INSERT INTO matricula (id_matricula, id_infante, id_espacio, ciclo_lectivo, fecha_alta, estado_matricula) VALUES (1, 1, 1, 2026, '2026-03-01', 'Vigente')");
        $db->exec("INSERT INTO asistencia_infante (id_asistencia, id_matricula, id_asignacion_custodia, fecha, estado_presentismo, hora_registro) VALUES (1, 1, 1, '2026-06-01', 'Presente', '08:15:00')");
        $db->exec("INSERT INTO ficha_medica (id_ficha, id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23, ultima_actualizacion) VALUES (1, 1, 'O', '+', 14.50, 95.00, 0, '2026-03-01')");
        $db->exec("INSERT INTO apto_fisico (id_apto, id_ficha, fecha_emision, fecha_vencimiento, profesional_firmante, matricula_profesional, observaciones) VALUES (1, 1, '2026-03-01', '2027-03-01', 'Dr. Sintetico', 'MP-1234', 'Apto sin restricciones')");
        $db->exec("INSERT INTO poliza_seguro (id_poliza, numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vigencia_desde, fecha_vencimiento, estado_poliza) VALUES (1, 'SYN-001', 'Aseguradora Syn', 'Edilicio EBY', '2026-01-01', '2026-12-31', 'Vigente')");
        $db->exec("INSERT INTO memoria_anual_ia (id_memoria, anio_ejercicio, prompt_metricas_anonimas, borrador_generado_ollama, estado_documento, declaracion_revision_humana, fecha_hora_aprobacion, aprobado_por_directora) VALUES (1, 2025, '{}', 'Borrador 2025', 'Aprobado Oficial', 1, '2026-05-01 12:00:00', 1)");
        $db->exec("INSERT INTO jornada (id_jornada, id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES (1, 1, '2026-06-01', '08:00:00', '12:00:00', 4.00, 'Cerrada')");

        // === 028 ===
        $phase = '028_first_and_repeat';
        execSqlScript028($db, $migrations['028']);
        $viewRow = $db->query('SELECT * FROM certificado_apto_fisico WHERE id_certificado = 1')->fetch(PDO::FETCH_ASSOC);
        if (!$viewRow || $viewRow['resultado'] !== 'Apto sin restricciones' || $viewRow['medico_firmante'] !== 'Dr. Sintetico (MP-1234)') {
            throw new RuntimeException('028_view_contract');
        }
        $hasPinHash = (int)$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='personal_voluntario' AND COLUMN_NAME='pin_hash'")->fetchColumn();
        if ($hasPinHash !== 1) throw new RuntimeException('028_expected_pin_hash');
        // Repeat 028 (idempotent)
        execSqlScript028($db, $migrations['028']);
        echo "MIGRATION_028 ok\n";

        // === 029 ===
        $phase = '029_first_and_repeat';
        execSqlScript028($db, $migrations['029']);
        $db->exec("INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (1, 'Seed Check', 'usuario', 1, '{}', '127.0.0.1')");
        $reject(static fn() => $db->exec('DELETE FROM log_auditoria'), '45000', 1644, 'Prohibido eliminar registros de auditoría');
        // Repeat 029 (idempotent DROP TRIGGER IF EXISTS + CREATE)
        execSqlScript028($db, $migrations['029']);
        $reject(static fn() => $db->exec('DELETE FROM log_auditoria'), '45000', 1644, 'Prohibido eliminar registros de auditoría');
        echo "MIGRATION_029 ok\n";

        // === 030 ===
        $phase = '030_first_and_repeat';
        execSqlScript028($db, $migrations['030']);
        $ps = $db->query('SELECT vacante_horas, alerta_seguro_dias, ia_timeout_segundos FROM parametro_sistema WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
        if ((int)$ps['vacante_horas'] !== 120 || (int)$ps['alerta_seguro_dias'] !== 15 || (int)$ps['ia_timeout_segundos'] !== 15) {
            throw new RuntimeException('030_calibration_values');
        }
        $hasPinHashAfter = (int)$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='personal_voluntario' AND COLUMN_NAME='pin_hash'")->fetchColumn();
        if ($hasPinHashAfter !== 0) throw new RuntimeException('030_pin_hash_not_dropped');
        // Repeat 030 (idempotent)
        execSqlScript028($db, $migrations['030']);
        echo "MIGRATION_030 ok\n";

        // === 031 ===
        $phase = '031_first_and_repeat';
        $beforeCount = (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
        execSqlScript028($db, $migrations['031']);
        $afterFirst = (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
        if ($afterFirst <= $beforeCount) throw new RuntimeException('031_no_rows_synced');
        // Repeat 031 must be 100% idempotent (0 duplicates inserted)
        execSqlScript028($db, $migrations['031']);
        $afterSecond = (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
        if ($afterSecond !== $afterFirst) throw new RuntimeException('031_not_idempotent');
        echo "MIGRATION_031 ok (synced=" . ($afterFirst - $beforeCount) . " repeat_delta=0)\n";

        // === 032 ===
        $phase = '032_first_and_repeat';
        execSqlScript028($db, $migrations['032']);
        $db->exec("INSERT INTO annual_report_reopenings (report_id, year, version, report_json, reason, actor_id, reopened_at) VALUES (1, 2025, 1, '{\"estado\":\"Aprobado Oficial\"}', 'Correccion formal', 1, '2026-06-02 10:00:00')");
        $reject(static fn() => $db->exec("INSERT INTO annual_report_reopenings (report_id, year, version, report_json, reason, actor_id, reopened_at) VALUES (1, 2025, 1, '{}', 'Dup', 1, '2026-06-02 10:05:00')"), '23000', 1062);
        $reject(static fn() => $db->exec("INSERT INTO annual_report_reopenings (report_id, year, version, report_json, reason, actor_id, reopened_at) VALUES (999, 2025, 2, '{}', 'Bad FK', 1, '2026-06-02 10:05:00')"), '23000', 1452);
        $reject(static fn() => $db->exec("UPDATE annual_report_reopenings SET reason='Tampered' WHERE id=1"), '45000', 1644, 'History is immutable');
        $reject(static fn() => $db->exec("DELETE FROM annual_report_reopenings WHERE id=1"), '45000', 1644, 'History is immutable');
        $reject(static fn() => execSqlScript028($db, $migrations['032']), '42S01', 1050);
        echo "MIGRATION_032 ok\n";

        // === 033 ===
        $phase = '033_first_and_repeat';
        execSqlScript028($db, $migrations['033']);
        $db->exec("INSERT INTO retiro_infante (id_asistencia, id_asignacion, id_usuario, registrado_en, activo) VALUES (1, 1, 1, '2026-06-01 12:15:00', 1)");
        $reject(static fn() => $db->exec("INSERT INTO retiro_infante (id_asistencia, id_asignacion, id_usuario, registrado_en, activo) VALUES (1, 1, 1, '2026-06-01 12:20:00', 1)"), '23000', 1062);
        $reject(static fn() => $db->exec("UPDATE retiro_infante SET activo = 0 WHERE id_retiro = 1"), 'HY000', 3819);
        $reject(static fn() => $db->exec("DELETE FROM retiro_infante WHERE id_retiro = 1"), '45000', 1644, 'Departures cannot be deleted');
        // Annul (activo=NULL) while verifying retiro_no_rewrite prevents rewriting id_usuario / registrado_en
        $db->exec("UPDATE retiro_infante SET activo = NULL, id_usuario = 2, registrado_en = '2099-01-01 00:00:00' WHERE id_retiro = 1");
        $retiroRow = $db->query('SELECT id_usuario, registrado_en, activo FROM retiro_infante WHERE id_retiro = 1')->fetch(PDO::FETCH_ASSOC);
        if ((int)$retiroRow['id_usuario'] !== 1 || $retiroRow['registrado_en'] !== '2026-06-01 12:15:00' || $retiroRow['activo'] !== null) {
            throw new RuntimeException('033_no_rewrite_failed');
        }
        // After annulment (NULL), a new active departure for the same attendance is allowed
        $db->exec("INSERT INTO retiro_infante (id_asistencia, id_asignacion, id_usuario, registrado_en, activo) VALUES (1, 1, 1, '2026-06-01 12:30:00', 1)");
        $db->exec("INSERT INTO retiro_evento (id_retiro, id_usuario, tipo, registrado_en, motivo) VALUES (1, 1, 'Anulacion', '2026-06-01 12:25:00', 'Error de carga')");
        $reject(static fn() => $db->exec("UPDATE retiro_evento SET motivo = 'Editado' WHERE id_evento = 1"), '45000', 1644, 'Departure events are immutable');
        $reject(static fn() => $db->exec("DELETE FROM retiro_evento WHERE id_evento = 1"), '45000', 1644, 'Departure events are immutable');
        $reject(static fn() => execSqlScript028($db, $migrations['033']), '42S01', 1050);
        echo "MIGRATION_033 ok\n";

        // === 034 ===
        $phase = '034_first_and_repeat';
        execSqlScript028($db, $migrations['034']);
        $mem = $db->query('SELECT tipo_plantilla, periodo_mes, incluir_ddjj_polizas, incluir_cuadros_estadisticos, generado_fallback FROM memoria_anual_ia WHERE id_memoria = 1')->fetch(PDO::FETCH_ASSOC);
        if ($mem['tipo_plantilla'] !== 'memoria_anual_dgpjrp' || (int)$mem['periodo_mes'] !== 0 || (int)$mem['incluir_ddjj_polizas'] !== 1 || (int)$mem['incluir_cuadros_estadisticos'] !== 0 || (int)$mem['generado_fallback'] !== 0) {
            throw new RuntimeException('034_defaults_mismatch');
        }
        $reject(static fn() => $db->exec('UPDATE memoria_anual_ia SET periodo_mes = 13 WHERE id_memoria = 1'), 'HY000', 3819);
        $reject(static fn() => $db->exec('UPDATE memoria_anual_ia SET incluir_ddjj_polizas = 2 WHERE id_memoria = 1'), 'HY000', 3819);
        // Repeat 034 (idempotent dynamic SQL with SELECT 1 draining)
        execSqlScript028($db, $migrations['034']);
        echo "MIGRATION_034 ok\n";

        // === 035 ===
        $phase = '035_first_and_repeat';
        $before35 = $db->query('SELECT ia_modelo, version FROM parametro_sistema WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
        if ($before35['ia_modelo'] !== 'llama3') throw new RuntimeException('035_unexpected_legacy_model');
        execSqlScript028($db, $migrations['035']);
        $after35 = $db->query('SELECT ia_modelo, version FROM parametro_sistema WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
        if ($after35['ia_modelo'] !== 'llama3.1:8b' || (int)$after35['version'] !== (int)$before35['version'] + 1) {
            throw new RuntimeException('035_upgrade_failed');
        }
        // Repeat 035: idempotent, must NOT increment version again
        execSqlScript028($db, $migrations['035']);
        $repeat35 = $db->query('SELECT ia_modelo, version FROM parametro_sistema WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
        if ($repeat35 !== $after35) throw new RuntimeException('035_repeat_mutated_version');
        echo "MIGRATION_035 ok\n";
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
