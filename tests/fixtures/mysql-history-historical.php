<?php
declare(strict_types=1);
// Invoked only by the strict historical-only dispatch; never accepts a database or origin.
if (basename($argv[0] ?? '') !== 'mysql-history-native.php' || array_slice($argv, 1) !== ['--historical-only', '--mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe']) {
    fwrite(STDERR, "Invalid historical-only entry.\n");
    return 1;
}
$repo = dirname(__DIR__, 2);
$mirror = null;
$failed = false;
try {
    $git = static function (string $object, string $blob) use ($repo): string {
        $p = proc_open(['git', 'show', $object], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, $repo, null, ['bypass_shell'=>true]);
        if (!is_resource($p)) throw new RuntimeException('git_spawn');
        fclose($pipes[0]); $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($p) !== 0 || !is_string($out) || sha1('blob '.strlen($out)."\0".$out) !== $blob) throw new RuntimeException('git_blob '.$object);
        return $out;
    };
    $schema = $git('22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql', '3e596158f33ccd5e3615d0313f88589cc24b47d2');
    $migrations = [];
    foreach ([['019_asistencia_custodia_historica.sql','6ff38c7cb7c7c4aeb07658f49e6b2e2823abbf76'],['020_poliza_seguro_versiones.sql','1ed8195a44f112ad168e91fd4bc56ad8a3d636d9'],['021_asignacion_custodia_versiones.sql','a3d1e2ba94f3cc6fba09a9b5b934cb0cfd2495cd']] as [$file,$blob]) {
        $path = $repo.'/database/migrations/'.$file;
        if (is_link($path) || !is_file($path)) throw new RuntimeException('migration_path '.$file);
        $sql = file_get_contents($path);
        if (!is_string($sql) || sha1('blob '.strlen($sql)."\0".$sql) !== $blob) throw new RuntimeException('migration_blob '.$file);
        $migrations[] = $sql;
    }
    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $candidate = $temp.'/mysql-history-historical-'.bin2hex(random_bytes(16));
    if (!mkdir($candidate, 0700)) throw new RuntimeException('mirror_create');
    $mirror = $candidate;
    foreach (['lib','lib/Seed','database','storage'] as $dir) if (!mkdir($mirror.'/'.$dir, 0700)) throw new RuntimeException('mirror_create');
    $factory = 'lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo.'/'.$factory) || !is_file($repo.'/'.$factory) || !copy($repo.'/'.$factory, $mirror.'/'.$factory)) throw new RuntimeException('mirror_copy');
    if (file_put_contents($mirror.'/database/schema.sql', $schema) !== strlen($schema)) throw new RuntimeException('mirror_schema');
    require $mirror.'/'.$factory;
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($migrations): void {
        $db = $owner->connection();
        $insert = static function (string $sql) use ($db): int { $db->exec($sql); return (int)$db->lastInsertId(); };
        $role = $insert("INSERT INTO rol (nombre_rol,descripcion) VALUES ('Synthetic history','Synthetic')");
        $user = $insert("INSERT INTO usuario (id_rol,username,email,password_hash) VALUES ($role,'synthetic-history','history@example.invalid','synthetic')");
        $tutor = $insert("INSERT INTO tutor_responsable (dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES ('synthetic','Synthetic','Fixture','Tutor','000','Synthetic')");
        $child = $insert("INSERT INTO infante (id_tutor,dni,nombre,apellido,fecha_nacimiento) VALUES ($tutor,'synthetic','Synthetic','Fixture','2020-01-01')");
        $space = $insert("INSERT INTO espacio_formativo (nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible) VALUES ('Synthetic','Salita Maternal','Manana',10,10)");
        $enrolment = $insert("INSERT INTO matricula (id_infante,id_espacio,ciclo_lectivo,fecha_alta) VALUES ($child,$space,2030,'2030-01-01')");
        $volunteer = $insert("INSERT INTO personal_voluntario (id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje) VALUES ($user,'synthetic','Synthetic','Fixture','000','Auxiliar de Sala','1234')");
        $aux = $insert("INSERT INTO auxiliar_sala (id_voluntario) VALUES ($volunteer)");
        $assignment = $insert("INSERT INTO asignacion_sala_turno (id_auxiliar,id_espacio,fecha_asignacion,turno,asignado_por_directora) VALUES ($aux,$space,'2030-01-01','Manana',$user)");
        $attendance = $insert("INSERT INTO asistencia_infante (id_matricula,id_asignacion_custodia,fecha,estado_presentismo,hora_registro) VALUES ($enrolment,$assignment,'2030-01-01','Presente','10:00:00')");
        $policy = $insert("INSERT INTO poliza_seguro (numero_poliza,compania_aseguradora,tipo_cobertura,fecha_vigencia_desde,fecha_vencimiento) VALUES ('Synthetic','Synthetic','Edilicio EBY','2030-01-01','2030-12-31')");
        $parents = ['rol','usuario','tutor_responsable','infante','espacio_formativo','matricula','personal_voluntario','auxiliar_sala','asignacion_sala_turno','asistencia_infante','poliza_seguro'];
        $history = ['asistencia_evento','poliza_seguro_version','asignacion_custodia_version'];
        $snapshot = static function (array $tables) use ($db): array {
            $result = [];
            foreach ($tables as $table) $result[$table] = [$db->query("SELECT * FROM `$table` ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC), $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1]];
            return $result;
        };
        foreach ($history as $table) {
            $q = $db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?'); $q->execute([$table]);
            if ((int)$q->fetchColumn() !== 0) throw new RuntimeException('history_present '.$table);
        }
        $before = $snapshot($parents);
        // Same audited line delimiter protocol as the factory; drain every result set.
        foreach ($migrations as $sql) {
            $pending = ''; $delimiter = ';';
            foreach (explode("\n", $sql) as $line) {
                if (preg_match('/^DELIMITER (\S+)\r?$/', $line, $m)) { if (trim($pending) !== '') throw new RuntimeException('delimiter_pending'); $delimiter = $m[1]; continue; }
                if ($pending === '' && (trim($line) === '' || str_starts_with(ltrim($line), '--'))) continue;
                $pending .= $line."\n";
                if (str_ends_with(rtrim($pending), $delimiter)) {
                    $stmt = $db->query(substr(rtrim($pending), 0, -strlen($delimiter)));
                    do { $stmt->fetchAll(PDO::FETCH_ASSOC); } while ($stmt->nextRowset());
                    $stmt->closeCursor(); $pending = '';
                }
            }
            if (trim($pending) !== '') throw new RuntimeException('unterminated_sql');
        }
        if ($snapshot($parents) !== $before) throw new RuntimeException('parent_preservation');
        foreach ($history as $table) if ((int)$db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn() !== 0) throw new RuntimeException('backfill '.$table);
        echo "HISTORICAL_PARENTS_AND_NO_BACKFILL ok\n";
        $db->exec("INSERT INTO asistencia_evento (id_asistencia,id_usuario,fecha,hora_registro,estado_presentismo,id_asignacion,id_auxiliar,id_espacio,fecha_asignacion,turno,estado_cobertura) VALUES ($attendance,$user,'2030-01-01','10:00:00','Presente',$assignment,$aux,$space,'2030-01-01','Manana','Activa')");
        $db->exec("INSERT INTO poliza_seguro_version (id_poliza,version,id_usuario,operacion,origen_anterior,anterior,posterior,capturado_en) VALUES ($policy,1,$user,'Actualizar','Baseline','{}','{}','2030-01-01 10:00:00')");
        $db->exec("INSERT INTO asignacion_custodia_version (id_asignacion,version,id_usuario,origen_anterior,anterior,posterior,capturado_en) VALUES ($assignment,1,$user,'Desconocido','{}','{}','2030-01-01 10:00:00')");
        $valid = $snapshot(array_merge($parents, $history));
        foreach ($history as $table) if (count($valid[$table][0]) !== 1) throw new RuntimeException('append '.$table);
        echo "HISTORICAL_VALID_APPEND ok\n";
        foreach ($history as $table) foreach (["UPDATE `$table` SET id_usuario=id_usuario", "DELETE FROM `$table`"] as $sql) {
            $rejected = false;
            try { $db->exec($sql); } catch (PDOException $e) {
                if (($e->errorInfo[0] ?? '') !== '45000' || (int)($e->errorInfo[1] ?? 0) !== 1644) throw $e;
                $rejected = true;
            }
            if (!$rejected || $snapshot(array_merge($parents, $history)) !== $valid) throw new RuntimeException('immutability '.$table);
        }
        echo "HISTORICAL_IMMUTABILITY ok\n";
        echo "LIMIT: FK rejection, metadata, JSON and unique/version boundaries, repeat and recovery are not exercised; failed INSERT auto-increment gaps are not assessed. Not a full migration chain.\n";
    });
} catch (Throwable $e) {
    fwrite(STDERR, 'FAILED '.get_class($e).' '.$e->getMessage()."\n");
    $failed = true;
} finally {
    if ($mirror !== null && is_dir($mirror) && !is_link($mirror)) {
        foreach (['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) {
            $path = $mirror.'/'.$file;
            if (is_file($path) && !is_link($path) && !unlink($path)) $failed = true;
        }
        foreach (['lib/Seed','lib','database','storage',''] as $dir) {
            $path = $mirror.($dir === '' ? '' : '/'.$dir);
            if (is_dir($path) && !is_link($path) && !@rmdir($path)) { fwrite(STDERR, "MIRROR_RETAINED $mirror\n"); $failed = true; break; }
        }
    }
}
return $failed ? 1 : 0;
