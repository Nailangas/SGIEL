<?php
declare(strict_types=1);
// Parent-run only. Historical baseline + 001; not a replay of 002–006.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld='.MYSQLD]) {
    fwrite(STDERR, "Usage: php tests/migration-007-vacante-72hs-disposable.php --isolated-only --mysqld=".MYSQLD."\n");
    exit(1);
}
$repo = dirname(__DIR__); $mirror = null; $failed = false;
try {
    $gitShow = static function (string $object) use ($repo): string {
        $p = proc_open(['git', 'show', $object], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, $repo, null, ['bypass_shell'=>true]);
        if (!is_resource($p)) throw new RuntimeException('git_spawn');
        fclose($pipes[0]); $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($p) !== 0 || !is_string($out) || $out === '') throw new RuntimeException('git_show');
        return $out;
    };
    $blob = static function (string $data, string $expected): void {
        if (!hash_equals($expected, sha1('blob '.strlen($data)."\0".$data))) throw new RuntimeException('blob_mismatch');
    };
    $schema = $gitShow('22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql');
    $one = $gitShow('b3f3864137e9e0b1fbee706c35e741317f3ab769:database/migrations/001_system_settings.sql');
    $seven = $gitShow('c11fe351f499f728b8b953e595ff2bcac0170c30:database/migrations/007_vacante_72hs.sql');
    $blob($schema, '3e596158f33ccd5e3615d0313f88589cc24b47d2');
    $blob($one, 'c16c02b40f97a83036c7b1b2e47f44fab79d6701');
    $blob($seven, 'efc67baf483ca98f48ee790d0cc379c5f20d8b5d');
    $path = $repo.'/database/migrations/007_vacante_72hs.sql';
    if (is_link($path) || !is_file($path) || file_get_contents($path) !== $seven) throw new RuntimeException('working_migration_mismatch');
    // Audited exact blob, exact delimiter layout; no generic SQL rewriting.
    if (!preg_match('~\A(?:--[^\n]*\n){4}DELIMITER //\n(CREATE PROCEDURE sgiel_migrate_vacante_72hs\(\)\nBEGIN\n.*?\nEND)//\nDELIMITER ;\n(CALL sgiel_migrate_vacante_72hs\(\));\n(DROP PROCEDURE sgiel_migrate_vacante_72hs);\n\z~sD', $seven, $parts)) throw new RuntimeException('migration_shape');
    $statements = array_map('trim', explode(';', trim($one)));
    if (count($statements) !== 3 || $statements[2] !== '' || !str_starts_with($statements[0], 'CREATE TABLE IF NOT EXISTS parametro_sistema') || !str_starts_with($statements[1], 'INSERT INTO parametro_sistema')) throw new RuntimeException('001_shape');
    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $candidate = $temp.'/migration-007-'.bin2hex(random_bytes(16));
    if (!mkdir($candidate, 0700)) throw new RuntimeException('mirror_create');
    $mirror = $candidate;
    foreach (['lib','lib/Seed','database','storage'] as $dir) if (!mkdir($mirror.'/'.$dir, 0700)) throw new RuntimeException('mirror_create');
    $factory = 'lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo.'/'.$factory) || !is_file($repo.'/'.$factory) || !copy($repo.'/'.$factory, $mirror.'/'.$factory)) throw new RuntimeException('mirror_copy');
    if (file_put_contents($mirror.'/database/schema.sql', $schema) !== strlen($schema)) throw new RuntimeException('mirror_schema');
    require $mirror.'/'.$factory;
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($statements, $parts, $mirror): void {
        $db = $owner->connection();
        foreach ([$statements[0], $statements[1]] as $sql) $db->exec($sql);
        $columns = static fn(): array => $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='lista_espera' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
        $beforeColumns = $columns(); $byName = array_column($beforeColumns, null, 'COLUMN_NAME');
        if (($byName['estado_espera']['COLUMN_TYPE'] ?? null) !== "enum('En Cola FIFO','Vacante Notificada','Confirmada','Expirada 120hs','Rechazada')" || ($byName['estado_espera']['IS_NULLABLE'] ?? null) !== 'NO' || ($byName['estado_espera']['COLUMN_DEFAULT'] ?? null) !== 'En Cola FIFO' || ($byName['fecha_hora_vencimiento_120hs']['COLUMN_TYPE'] ?? null) !== 'datetime' || ($byName['fecha_hora_vencimiento_120hs']['IS_NULLABLE'] ?? null) !== 'YES' || !array_key_exists('COLUMN_DEFAULT', $byName['fecha_hora_vencimiento_120hs']) || $byName['fecha_hora_vencimiento_120hs']['COLUMN_DEFAULT'] !== null || isset($byName['fecha_hora_vencimiento'])) throw new RuntimeException('baseline_columns');
        if ((int)$db->query('SELECT COUNT(*) FROM parametro_sistema WHERE id=1')->fetchColumn() !== 1 || (int)$db->query("SELECT COUNT(*) FROM lista_espera WHERE estado_espera='Vacante Notificada' AND fecha_hora_vencimiento_120hs IS NULL")->fetchColumn() !== 0) throw new RuntimeException('baseline_guard');
        $db->exec("UPDATE parametro_sistema SET vacante_horas=96 WHERE id=1");
        $db->exec("INSERT INTO tutor_responsable (dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES ('fixture','Synthetic','Fixture','Tutor','000','Synthetic')");
        $tutor = (int)$db->lastInsertId();
        $db->exec("INSERT INTO infante (id_tutor,dni,nombre,apellido,fecha_nacimiento) VALUES ($tutor,'fixture','Synthetic','Fixture','2020-01-01')");
        $child = (int)$db->lastInsertId();
        $db->exec("INSERT INTO espacio_formativo (nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible) VALUES ('Synthetic','Salita Maternal','Manana',10,10)");
        $space = (int)$db->lastInsertId();
        $insert = $db->prepare('INSERT INTO lista_espera (id_infante,id_espacio_solicitado,fecha_hora_inscripcion,estado_espera,fecha_hora_notificacion,fecha_hora_vencimiento_120hs,token_confirmacion_tutor) VALUES (?,?,?,?,?,?,?)');
        foreach (['En Cola FIFO','Vacante Notificada','Confirmada','Expirada 120hs','Rechazada'] as $i => $state) $insert->execute([$child,$space,'2020-01-01 00:00:0'.$i,$state,'2020-01-02 00:00:0'.$i,'2020-01-03 00:00:0'.$i,'fixture-'.$i]);
        $rows = static fn(): array => $db->query('SELECT * FROM lista_espera ORDER BY id_espera')->fetchAll(PDO::FETCH_ASSOC);
        $settings = static fn(): array => $db->query('SELECT * FROM parametro_sistema ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $ddl = static fn(): array => $db->query('SHOW CREATE TABLE lista_espera')->fetch(PDO::FETCH_NUM);
        $valid = $rows(); $config = $settings();
        if (count($valid) !== 5 || count($config) !== 1 || (int)$config[0]['vacante_horas'] !== 96) throw new RuntimeException('fixture');
        // Synthetic fixture only: retain and verify the baseline before any valid 007 call.
        $snapshot = ['ddl'=>$ddl(), 'rows'=>$valid, 'settings'=>$config];
        $json = json_encode($snapshot, JSON_THROW_ON_ERROR);
        $backup = $mirror.'/snapshot-007.json';
        if (is_link($backup) || file_exists($backup) || file_put_contents($backup, $json, LOCK_EX) !== strlen($json)) throw new RuntimeException('snapshot_write');
        $checksum = hash('sha256', $json);
        $readback = file_get_contents($backup);
        if (!is_string($readback) || !hash_equals($checksum, hash('sha256', $readback)) || json_decode($readback, true, 512, JSON_THROW_ON_ERROR) !== $snapshot) throw new RuntimeException('snapshot_verify');
        $db->exec("UPDATE lista_espera SET fecha_hora_vencimiento_120hs=NULL WHERE estado_espera='Vacante Notificada'");
        $bad = $rows(); $originalDdl = $ddl(); $created = false;
        $routine = static fn(): int => (int)$db->query("SELECT COUNT(*) FROM information_schema.routines WHERE routine_schema=DATABASE() AND routine_type='PROCEDURE' AND routine_name='sgiel_migrate_vacante_72hs'")->fetchColumn();
        if ($routine() !== 0) throw new RuntimeException('routine_before');
        $reject = static function (string $message) use ($db, $parts): void {
            try { $db->exec($parts[2]); } catch (PDOException $e) {
                if (($e->errorInfo[0] ?? null) === '45000' && ($e->errorInfo[1] ?? null) === 1644 && ($e->errorInfo[2] ?? null) === $message) return;
                throw new RuntimeException('unexpected_signal');
            }
            throw new RuntimeException('expected_signal');
        };
        try {
            $db->exec($parts[1]); $created = true;
            if ($routine() !== 1) throw new RuntimeException('routine_create');
            $reject('Resolver vencimientos NULL antes de migrar');
            if ($rows() !== $bad || $ddl() !== $originalDdl || $settings() !== $config) throw new RuntimeException('rejection_changed');
            echo "PRE_DDL_REJECTION ok (routine exists until cleanup)\n";
            $db->prepare('UPDATE lista_espera SET fecha_hora_vencimiento_120hs=? WHERE id_espera=?')->execute([$valid[1]['fecha_hora_vencimiento_120hs'], $valid[1]['id_espera']]);
            if ($rows() !== $valid) throw new RuntimeException('fixture_restore');
            $db->exec($parts[2]);
            $after = $rows(); $afterColumns = $columns(); $afterByName = array_column($afterColumns, null, 'COLUMN_NAME');
            if (($afterByName['estado_espera']['COLUMN_TYPE'] ?? null) !== "enum('En Cola FIFO','Vacante Notificada','Confirmada','Expirada','Rechazada')" || ($afterByName['estado_espera']['IS_NULLABLE'] ?? null) !== 'NO' || ($afterByName['estado_espera']['COLUMN_DEFAULT'] ?? null) !== 'En Cola FIFO' || ($afterByName['fecha_hora_vencimiento']['COLUMN_TYPE'] ?? null) !== 'datetime' || ($afterByName['fecha_hora_vencimiento']['IS_NULLABLE'] ?? null) !== 'YES' || !array_key_exists('COLUMN_DEFAULT', $afterByName['fecha_hora_vencimiento']) || $afterByName['fecha_hora_vencimiento']['COLUMN_DEFAULT'] !== null || isset($afterByName['fecha_hora_vencimiento_120hs'])) throw new RuntimeException('success_columns');
            if (count($after) !== count($valid)) throw new RuntimeException('success_count');
            foreach ($valid as $i => $row) {
                $row['fecha_hora_vencimiento'] = $row['fecha_hora_vencimiento_120hs']; unset($row['fecha_hora_vencimiento_120hs']);
                if ($row['estado_espera'] === 'Expirada 120hs') $row['estado_espera'] = 'Expirada';
                if ($row != $after[$i]) throw new RuntimeException('success_rows');
            }
            if (count($after) !== count($valid) || $settings() !== $config) throw new RuntimeException('success_preservation');
            $db->exec($parts[3]); $created = false;
            if ($routine() !== 0) throw new RuntimeException('routine_drop');
            echo "FIRST_APPLICATION ok\n";
            $afterDdl = $ddl();
            $db->exec($parts[1]); $created = true;
            if ($routine() !== 1) throw new RuntimeException('routine_recreate');
            $reject('Estado inesperado: detener migracion y revisar respaldo');
            if ($rows() !== $after || $settings() !== $config || $ddl() !== $afterDdl) throw new RuntimeException('repeat_changed');
            $db->exec($parts[3]); $created = false;
            if ($routine() !== 0) throw new RuntimeException('routine_repeat_drop');
            echo "NON_REENTRANT_REJECTION ok\n";

            // The owner revalidates process and server identity before destructive fixture DDL.
            $restore = static function () use ($owner, $db, $backup, $checksum, $snapshot, $rows, $settings, $ddl): void {
                if ($owner->connection() !== $db || $db->query('SELECT DATABASE()')->fetchColumn() !== 'seed_fixture') throw new RuntimeException('restore_identity');
                $references = (int)$db->query("SELECT COUNT(*) FROM information_schema.key_column_usage WHERE referenced_table_schema=DATABASE() AND referenced_table_name='lista_espera'")->fetchColumn();
                if ($references !== 0 || (int)$db->query('SELECT @@SESSION.foreign_key_checks')->fetchColumn() !== 1) throw new RuntimeException('restore_references');
                if (is_link($backup) || !is_file($backup)) throw new RuntimeException('snapshot_missing');
                $bytes = file_get_contents($backup);
                if (!is_string($bytes) || !hash_equals($checksum, hash('sha256', $bytes))) throw new RuntimeException('snapshot_checksum');
                $saved = json_decode($bytes, true, 512, JSON_THROW_ON_ERROR);
                if ($saved !== $snapshot || ($saved['ddl'][0] ?? null) !== 'lista_espera' || !str_starts_with($saved['ddl'][1] ?? '', 'CREATE TABLE `lista_espera`')) throw new RuntimeException('snapshot_invalid');
                if ($settings() !== $saved['settings']) throw new RuntimeException('restore_settings_changed');
                $db->exec('DROP TABLE lista_espera');
                $db->exec($saved['ddl'][1]);
                $names = array_keys($saved['rows'][0]);
                foreach ($names as $name) if (!preg_match('/^[a-zA-Z0-9_]+$/D', $name)) throw new RuntimeException('snapshot_column');
                $insert = $db->prepare('INSERT INTO lista_espera (`'.implode('`,`', $names).'`) VALUES ('.implode(',', array_fill(0, count($names), '?')).')');
                foreach ($saved['rows'] as $row) {
                    if (array_keys($row) !== $names) throw new RuntimeException('snapshot_rows');
                    $insert->execute(array_values($row));
                }
                if ($ddl() !== $saved['ddl'] || $rows() !== $saved['rows'] || $settings() !== $saved['settings']) throw new RuntimeException('restore_parity');
            };
            $restore();
            $anchor = "    ALTER TABLE lista_espera MODIFY estado_espera ENUM('En Cola FIFO','Vacante Notificada','Confirmada','Expirada 120hs','Expirada 72hs','Expirada','Rechazada') NOT NULL DEFAULT 'En Cola FIFO';";
            if (substr_count($parts[1], $anchor) !== 1) throw new RuntimeException('injection_anchor');
            $instrumentedCopy = str_replace($anchor, $anchor."\n    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fixture injected after first DDL';", $parts[1]);
            $db->exec($instrumentedCopy); $created = true;
            $db->beginTransaction();
            $reject('fixture injected after first DDL');
            // MySQL DDL implicitly commits; issue ROLLBACK without asserting a transaction survives.
            $db->exec('ROLLBACK');
            $intermediate = array_column($columns(), null, 'COLUMN_NAME');
            if (($intermediate['estado_espera']['COLUMN_TYPE'] ?? null) !== "enum('En Cola FIFO','Vacante Notificada','Confirmada','Expirada 120hs','Expirada 72hs','Expirada','Rechazada')" || !isset($intermediate['fecha_hora_vencimiento_120hs']) || isset($intermediate['fecha_hora_vencimiento']) || $rows() !== $valid || $settings() !== $config || $routine() !== 1 || $ddl() === $snapshot['ddl']) throw new RuntimeException('injected_state');
            echo "INSTRUMENTED_COPY_PARTIAL_DDL ok\n";
            $db->exec($parts[3]); $created = false;
            $restore();
            if ($routine() !== 0) throw new RuntimeException('restore_routine');
            echo "SNAPSHOT_RESTORE ok\n";
            $db->exec($parts[1]); $created = true;
            $db->exec($parts[2]);
            if ($rows() !== $after || $settings() !== $config || $columns() !== $afterColumns || $ddl() !== $afterDdl) throw new RuntimeException('restored_original_result');
            $db->exec($parts[3]); $created = false;
            if ($routine() !== 0) throw new RuntimeException('restored_original_routine');
            echo "ORIGINAL_AFTER_RESTORE ok\n";
        } finally {
            if ($created) $db->exec($parts[3]);
        }
    });
} catch (Throwable $e) {
    fwrite(STDERR, 'FAILED '.get_class($e).' '.$e->getMessage()."\n"); $failed = true;
} finally {
    if ($mirror !== null && is_dir($mirror) && !is_link($mirror)) {
        foreach (['lib/Seed/NativeMysqlFactory.php','database/schema.sql','snapshot-007.json'] as $file) {
            $p = $mirror.'/'.$file;
            if (is_file($p) && !is_link($p) && !unlink($p)) $failed = true;
        }
        foreach (['lib/Seed','lib','database','storage',''] as $dir) {
            $p = $mirror.($dir === '' ? '' : '/'.$dir);
            if (is_dir($p) && !is_link($p) && !@rmdir($p)) { fwrite(STDERR, "MIRROR_RETAINED $mirror\n"); $failed = true; break; }
        }
    }
}
exit($failed ? 1 : 0);
