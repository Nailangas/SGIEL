<?php
declare(strict_types=1);
// Parent-run only; the factory loads the public consolidated schema into a new database.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld='.MYSQLD]) {
    fwrite(STDERR, "Usage: php tests/mysql-fresh-install-disposable.php --isolated-only --mysqld=".MYSQLD."\n");
    exit(1);
}
$repo = dirname(__DIR__);
$mirror = null;
$failed = false;
try {
    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $candidate = $temp.'/mysql-fresh-install-'.bin2hex(random_bytes(16));
    if (!mkdir($candidate, 0700)) throw new RuntimeException('mirror_create');
    $mirror = $candidate;
    foreach (['lib', 'lib/Seed', 'database', 'storage'] as $dir) {
        if (!mkdir($mirror.'/'.$dir, 0700)) throw new RuntimeException('mirror_create');
    }
    foreach (['lib/Seed/NativeMysqlFactory.php', 'database/schema.sql'] as $source) {
        if (is_link($repo.'/'.$source) || !is_file($repo.'/'.$source) || !copy($repo.'/'.$source, $mirror.'/'.$source)) throw new RuntimeException('mirror_copy');
    }
    require $mirror.'/lib/Seed/NativeMysqlFactory.php';
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner): void {
        $db = $owner->connection();
        $columns = [
            'rol' => ['id_rol', 'nombre_rol'],
            'usuario' => ['id_usuario', 'id_rol', 'username', 'email', 'password_hash', 'activo', 'debe_cambiar_password'],
            'password_recovery_state' => ['id_usuario', 'revision', 'password_snapshot', 'attempts'],
            'memoria_anual_ia' => ['id_memoria', 'anio_ejercicio', 'estado_documento'],
            'annual_report_reopenings' => ['id', 'report_id', 'year', 'version', 'report_json', 'reason', 'actor_id', 'reopened_at'],
            'infante' => ['id_infante', 'id_tutor', 'estado_expediente', 'fecha_baja', 'motivo_baja'],
            'matricula' => ['id_matricula', 'id_infante', 'estado_matricula', 'motivo_baja'],
        ];
        $columnQuery = $db->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
        foreach ($columns as $table => $names) {
            foreach ($names as $name) {
                $columnQuery->execute([$table, $name]);
                if ((int)$columnQuery->fetchColumn() !== 1) throw new RuntimeException('missing_column '.$table.'.'.$name);
            }
            echo "COLUMNS $table ok\n";
        }
        $indexes = [
            ['usuario', 'username', 'username'], ['usuario', 'email', 'email'],
            ['annual_report_reopenings', 'annual_report_reopening_version', 'year,version'],
        ];
        $indexQuery = $db->prepare("SELECT GROUP_CONCAT(column_name ORDER BY seq_in_index SEPARATOR ',') FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=? AND non_unique=0 GROUP BY index_name");
        foreach ($indexes as [$table, $index, $expected]) {
            $indexQuery->execute([$table, $index]);
            if ($indexQuery->fetchColumn() !== $expected) throw new RuntimeException('missing_unique '.$table.'.'.$index);
            echo "UNIQUE $table.$index ok\n";
        }
        $foreignKeys = [
            ['usuario', 'id_rol', 'rol', 'id_rol'],
            ['password_recovery_state', 'id_usuario', 'usuario', 'id_usuario'],
            ['annual_report_reopenings', 'report_id', 'memoria_anual_ia', 'id_memoria'],
            ['annual_report_reopenings', 'actor_id', 'usuario', 'id_usuario'],
            ['infante', 'id_tutor', 'tutor_responsable', 'id_tutor'],
            ['matricula', 'id_infante', 'infante', 'id_infante'],
        ];
        $fkQuery = $db->prepare('SELECT COUNT(*) FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND table_name=? AND column_name=? AND referenced_table_name=? AND referenced_column_name=?');
        foreach ($foreignKeys as $fk) {
            $fkQuery->execute($fk);
            if ((int)$fkQuery->fetchColumn() !== 1) throw new RuntimeException('missing_foreign_key '.$fk[0].'.'.$fk[1]);
            echo 'FOREIGN_KEY '.$fk[0].'.'.$fk[1]." ok\n";
        }
        $triggerQuery = $db->prepare('SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema=DATABASE() AND trigger_name=? AND event_object_table=? AND action_timing=? AND event_manipulation=?');
        foreach (['UPDATE', 'DELETE'] as $event) {
            $triggerQuery->execute(['annual_report_reopenings_no_'.strtolower($event), 'annual_report_reopenings', 'BEFORE', $event]);
            if ((int)$triggerQuery->fetchColumn() !== 1) throw new RuntimeException('missing_reopening_trigger '.$event);
            echo "TRIGGER reopening_$event ok\n";
        }
        echo "FRESH_SCHEMA_CONTRACTS ok\n";
    });
} catch (Throwable $e) {
    fwrite(STDERR, 'FAILED '.get_class($e).' '.$e->getMessage()."\n");
    $failed = true;
} finally {
    if ($mirror !== null && is_dir($mirror) && !is_link($mirror)) {
        // Only the fixed files and empty directories we created; retain unknown contents.
        foreach (['lib/Seed/NativeMysqlFactory.php', 'database/schema.sql'] as $file) {
            $p = $mirror.'/'.$file;
            if (is_file($p) && !is_link($p) && !unlink($p)) $failed = true;
        }
        foreach (['lib/Seed', 'lib', 'database', 'storage', ''] as $dir) {
            $p = $mirror.($dir === '' ? '' : '/'.$dir);
            if (is_dir($p) && !is_link($p) && !@rmdir($p)) {
                fwrite(STDERR, "MIRROR_RETAINED $mirror\n");
                $failed = true;
                break;
            }
        }
    }
}
exit($failed ? 1 : 0);
