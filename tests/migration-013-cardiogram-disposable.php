<?php
declare(strict_types=1);
// Parent-run only; fixed historical dependency fixture, not a migration chain.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld='.MYSQLD]) {
    fwrite(STDERR, "Usage: php tests/migration-013-cardiogram-disposable.php --isolated-only --mysqld=".MYSQLD."\n"); exit(1);
}
$repo = dirname(__DIR__); $mirror = null; $failed = false; $phase = 'pre_factory';
$reportPdo = static function (PDOException $e, string $phase): void {
    $state = $e->errorInfo[0] ?? $e->getCode(); $errno = $e->errorInfo[1] ?? null;
    $state = is_string($state) && preg_match('/\A[A-Z0-9]{5}\z/D', $state) ? $state : 'unknown';
    $errno = (is_int($errno) || (is_string($errno) && ctype_digit($errno))) ? (string)$errno : 'unknown';
    fwrite(STDERR, "PDO_DIAGNOSTIC phase=$phase sqlstate=$state errno=$errno\n");
};
try {
    $show = static function (string $object, string $hash) use ($repo): string {
        $p = proc_open(['git','show',$object], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, $repo, null, ['bypass_shell'=>true]);
        if (!is_resource($p)) throw new RuntimeException('git_spawn');
        fclose($pipes[0]); $out = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($p) !== 0 || !is_string($out) || !hash_equals($hash, sha1('blob '.strlen($out)."\0".$out))) throw new RuntimeException('git_blob');
        return $out;
    };
    $schema = $show('22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql','3e596158f33ccd5e3615d0313f88589cc24b47d2');
    $sql = $show('5a7034b1355e84c72600f49fc95188b036e8aa5d:database/migrations/013_cardiograma_profesional.sql','dca4ff39cb174f80efdf171418ab89ef83ec54b9');
    $path = $repo.'/database/migrations/013_cardiograma_profesional.sql';
    if (is_link($path) || !is_file($path) || file_get_contents($path) !== $sql) throw new RuntimeException('working_migration_mismatch');
    // Only the exact audited blob reaches this line: its eight terminators are line-final;
    // semicolons embedded in its quoted no-op messages are deliberately untouched.
    $parts = preg_split('/;\r?\n/', $sql);
    if (!is_array($parts) || count($parts) !== 9 || trim($parts[8]) !== '') throw new RuntimeException('migration_shape');
    array_pop($parts);
    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror = $temp.'/migration-013-'.bin2hex(random_bytes(16));
    if (!mkdir($mirror,0700)) throw new RuntimeException('mirror_create');
    foreach (['lib','lib/Seed','database','storage'] as $dir) if (!mkdir($mirror.'/'.$dir,0700)) throw new RuntimeException('mirror_create');
    $factory = 'lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo.'/'.$factory) || !is_file($repo.'/'.$factory) || !copy($repo.'/'.$factory,$mirror.'/'.$factory)) throw new RuntimeException('mirror_copy');
    if (file_put_contents($mirror.'/database/schema.sql',$schema) !== strlen($schema)) throw new RuntimeException('mirror_schema');
    require $mirror.'/'.$factory;
    $phase = 'factory_setup';
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($parts, &$phase, $reportPdo): void {
      try {
        $phase = 'callback_connection'; $db = $owner->connection();
        $phase = 'seed';
        $db->exec("INSERT INTO tutor_responsable (id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES (1,'synthetic-t','Tutor','Ejemplo','Tutor','000','Ejemplo')");
        $db->exec("INSERT INTO infante (id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento) VALUES (1,1,'synthetic-i','Infante','Ejemplo','2020-01-01')");
        $db->exec("INSERT INTO ficha_medica (id_ficha,id_infante,grupo_sanguineo,factor_rh,peso_kg,talla_cm,ultima_actualizacion) VALUES (1,1,'O','+',20,110,'2024-01-01')");
        $db->exec("INSERT INTO estudio_cardiograma (id_cardiograma,id_ficha,fecha_estudio,resultado_diagnostico,indicaciones_cuidado) VALUES (1,1,'2024-01-02','Requiere Seguimiento','Control sintetico')");
        $rows = static fn(): array => $db->query('SELECT * FROM estudio_cardiograma ORDER BY id_cardiograma')->fetchAll(PDO::FETCH_ASSOC);
        $columns = static fn(): array => $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='estudio_cardiograma' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
        $routines = static fn(): array => $db->query("SELECT ROUTINE_NAME,ROUTINE_TYPE FROM information_schema.routines WHERE routine_schema=DATABASE() ORDER BY ROUTINE_NAME,ROUTINE_TYPE")->fetchAll(PDO::FETCH_ASSOC);
        $apply = static function (string $run) use ($db,$parts,&$phase): void {
            foreach ($parts as $index=>$part) {
                $phase = $run.'_stmt_'.($index+1);
                $statement = $db->query($part);
                if ($statement === false) throw new RuntimeException('migration_query');
                do {
                    if ($statement->columnCount() > 0) $statement->fetchAll(PDO::FETCH_ASSOC);
                } while ($statement->nextRowset());
                $statement->closeCursor();
            }
        };
        $phase = 'before_metadata'; $oldRows = $rows(); $oldColumns = $columns(); $oldRoutines = $routines();
        if (count($oldRows)!==1 || !in_array('fecha_estudio',array_column($oldColumns,'COLUMN_NAME'),true) || array_intersect(['cardiologo_firmante','matricula_profesional'],array_column($oldColumns,'COLUMN_NAME'))) throw new RuntimeException('baseline');
        $apply('first');
        $phase = 'after_metadata'; $newColumns = $columns(); $newNames = array_column($newColumns,'COLUMN_NAME');
        foreach (['cardiologo_firmante'=>'varchar(100)','matricula_profesional'=>'varchar(40)'] as $name=>$type) {
            $index = array_search($name,$newNames,true);
            if ($index === false || [$newColumns[$index]['COLUMN_TYPE'],$newColumns[$index]['IS_NULLABLE'],$newColumns[$index]['COLUMN_DEFAULT']] !== [$type,'YES',null]) throw new RuntimeException('metadata_'.$name);
        }
        $preservedColumns = array_values(array_filter($newColumns,static fn($c) => !in_array($c['COLUMN_NAME'],['cardiologo_firmante','matricula_profesional'],true)));
        $preservedRows = $rows();
        if ($preservedColumns !== $oldColumns || count($preservedRows)!==1 || $preservedRows[0]['cardiologo_firmante']!==null || $preservedRows[0]['matricula_profesional']!==null) throw new RuntimeException('preservation');
        unset($preservedRows[0]['cardiologo_firmante'],$preservedRows[0]['matricula_profesional']);
        if ($preservedRows !== $oldRows || $routines() !== $oldRoutines) throw new RuntimeException('legacy_or_routines');
        $phase = 'signed_seed'; $db->exec("INSERT INTO estudio_cardiograma (id_cardiograma,id_ficha,fecha_estudio,resultado_diagnostico,indicaciones_cuidado,cardiologo_firmante,matricula_profesional) VALUES (2,1,'2024-02-03','Normal',NULL,'Dra. Ejemplo Sintetico','SYN-12345')");
        $stable = $rows();
        if (count($stable)!==2 || $stable[1]['cardiologo_firmante']!=='Dra. Ejemplo Sintetico' || $stable[1]['matricula_profesional']!=='SYN-12345') throw new RuntimeException('synthetic_insert');
        $apply('repeat');
        $phase = 'repeat_metadata'; if ($rows() !== $stable || $columns() !== $newColumns || $routines() !== $oldRoutines) throw new RuntimeException('repeat_changed');
        echo "FIRST_AND_REPEAT ok\n";
        // Derived boundary: remove only a test-created column, never alter the historical baseline.
        $phase = 'mixed_setup'; $db->exec('ALTER TABLE estudio_cardiograma DROP COLUMN matricula_profesional');
        $mixedRows = $rows(); $mixedColumns = $columns();
        $apply('mixed');
        $phase = 'mixed_metadata'; $restored = $rows();
        foreach ($restored as &$row) { if ($row['matricula_profesional'] !== null) throw new RuntimeException('mixed_default'); unset($row['matricula_profesional']); } unset($row);
        $mixedAfter = $columns(); $filtered = array_values(array_filter($mixedAfter,static fn($c) => $c['COLUMN_NAME'] !== 'matricula_profesional'));
        $index = array_search('matricula_profesional',array_column($mixedAfter,'COLUMN_NAME'),true);
        if ($restored !== $mixedRows || $filtered !== $mixedColumns || $index === false || [$mixedAfter[$index]['COLUMN_TYPE'],$mixedAfter[$index]['IS_NULLABLE'],$mixedAfter[$index]['COLUMN_DEFAULT']] !== ['varchar(40)','YES',null] || $routines() !== $oldRoutines) throw new RuntimeException('mixed_boundary');
        echo "MIXED_BOUNDARY ok\n";
      } catch (PDOException $e) { $reportPdo($e, $phase); throw $e; }
    });
} catch (Throwable $e) { if ($e instanceof PDOException && $phase === 'factory_setup') $reportPdo($e, $phase); fwrite(STDERR,'FAILED '.get_class($e).' '.($e instanceof PDOException ? 'database_error' : $e->getMessage())."\n"); $failed = true; }
finally {
    if ($mirror !== null && is_dir($mirror) && !is_link($mirror)) {
        foreach (['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) {
            $p = $mirror.'/'.$file; if (is_file($p) && !is_link($p) && !unlink($p)) $failed = true;
        }
        foreach (['lib/Seed','lib','database','storage',''] as $dir) {
            $p = $mirror.($dir === '' ? '' : '/'.$dir);
            if (is_dir($p) && !is_link($p) && !@rmdir($p)) { fwrite(STDERR,"MIRROR_RETAINED $mirror\n"); $failed = true; break; }
        }
    }
}
exit($failed ? 1 : 0);
