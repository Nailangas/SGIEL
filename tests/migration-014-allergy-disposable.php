<?php
declare(strict_types=1);
// Parent-run only: fixed historical schema and immutable audited migration.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld='.MYSQLD]) {
    fwrite(STDERR, "Usage: php tests/migration-014-allergy-disposable.php --isolated-only --mysqld=".MYSQLD."\n"); exit(1);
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
    $sql = $show('c11fe351f499f728b8b953e595ff2bcac0170c30:database/migrations/014_alergia_contract.sql','5f8ce19319933cdecf3602dc90c6d9ebeec254bd');
    $path = $repo.'/database/migrations/014_alergia_contract.sql';
    if (is_link($path) || !is_file($path) || file_get_contents($path) !== $sql) throw new RuntimeException('working_migration_mismatch');
    // Fixed blob only: separate the audited CREATE and CALL, not arbitrary SQL.
    if (!preg_match('/\A.*?DELIMITER \$\$\s+(CREATE PROCEDURE sgiel_migrate_014\(\).*?END)\$\$\s+DELIMITER ;\s+(CALL sgiel_migrate_014\(\));\s+(?:--[^\r\n]*(?:\r?\n|\z)\s*)+\z/s', $sql, $match)) throw new RuntimeException('migration_shape');
    $create = $match[1]; $call = $match[2];
    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror = $temp.'/migration-014-'.bin2hex(random_bytes(16));
    if (!mkdir($mirror,0700)) throw new RuntimeException('mirror_create');
    foreach (['lib','lib/Seed','database','storage'] as $dir) if (!mkdir($mirror.'/'.$dir,0700)) throw new RuntimeException('mirror_create');
    $factory = 'lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo.'/'.$factory) || !is_file($repo.'/'.$factory) || !copy($repo.'/'.$factory,$mirror.'/'.$factory)) throw new RuntimeException('mirror_copy');
    if (file_put_contents($mirror.'/database/schema.sql',$schema) !== strlen($schema)) throw new RuntimeException('mirror_schema');
    require $mirror.'/'.$factory;
    $phase = 'factory_setup';
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($create,$call,&$phase,$reportPdo): void {
      try {
        $phase = 'callback_connection'; $db = $owner->connection();
        $phase = 'seed';
        $db->exec("INSERT INTO tutor_responsable (id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES (1,'synthetic-t','Tutor','Ejemplo','Tutor','000','Ejemplo')");
        $db->exec("INSERT INTO infante (id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento) VALUES (1,1,'synthetic-i','Infante','Ejemplo','2020-01-01')");
        $db->exec("INSERT INTO ficha_medica (id_ficha,id_infante,grupo_sanguineo,factor_rh,peso_kg,talla_cm,ultima_actualizacion) VALUES (1,1,'O','+',20,110,'2024-01-01')");
        $db->exec("INSERT INTO alergia_infante (id_alergia,id_ficha,alergeno,severidad,menu_sustituto_indicado) VALUES (1,1,'A','Leve','Menu A'),(2,1,'B','Moderada','Menu B'),(3,1,'C','Severa Anafilaxia','Menu C')");
        $rows = static fn(): array => $db->query('SELECT * FROM alergia_infante ORDER BY id_alergia')->fetchAll(PDO::FETCH_ASSOC);
        $columns = static fn(): array => $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='alergia_infante' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
        $run = static function (string $sql) use ($db): void {
            $s = $db->query($sql); if ($s === false) throw new RuntimeException('migration_query');
            do { if ($s->columnCount() > 0) $s->fetchAll(PDO::FETCH_ASSOC); } while ($s->nextRowset());
            $s->closeCursor();
        };
        $reject = static function (callable $action, string $state, int $errno) use ($reportPdo, &$phase): void {
            try { $action(); } catch (PDOException $e) {
                if (($e->errorInfo[0] ?? null) === $state && (int)($e->errorInfo[1] ?? 0) === $errno) return;
                $reportPdo($e,$phase); throw new RuntimeException('unexpected_error');
            }
            throw new RuntimeException('expected_rejection');
        };
        $phase = 'baseline'; $oldRows = $rows(); $oldColumns = $columns();
        $names = array_column($oldColumns,'COLUMN_NAME'); $index = array_search('severidad',$names,true);
        if (count($oldRows)!==3 || in_array('activa',$names,true) || $index===false || [$oldColumns[$index]['COLUMN_TYPE'],$oldColumns[$index]['IS_NULLABLE'],$oldColumns[$index]['COLUMN_DEFAULT']] !== ["enum('Leve','Moderada','Severa Anafilaxia')",'NO',null]) throw new RuntimeException('baseline');
        $phase = 'create'; $run($create);
        try {
            $phase = 'guard_setup'; $db->exec('ALTER TABLE alergia_infante ADD COLUMN nivel_gravedad int NULL');
            $beforeRows = $rows(); $beforeColumns = $columns();
            $phase = 'guard_call'; $reject(static fn() => $run($call),'45000',1644);
            if ($rows() !== $beforeRows || $columns() !== $beforeColumns) throw new RuntimeException('guard_changed');
            $phase = 'guard_cleanup'; $db->exec('ALTER TABLE alergia_infante DROP COLUMN nivel_gravedad');
            if ($rows() !== $oldRows || $columns() !== $oldColumns) throw new RuntimeException('guard_cleanup_changed');
            echo "PRE_DDL_REJECTION ok\n";
            $phase = 'first_call'; $run($call);
            $phase = 'first_metadata'; $newColumns = $columns(); $names = array_column($newColumns,'COLUMN_NAME');
            $severity = array_search('severidad',$names,true); $active = array_search('activa',$names,true);
            if ($severity===false || $active===false || [$newColumns[$severity]['COLUMN_TYPE'],$newColumns[$severity]['IS_NULLABLE'],$newColumns[$severity]['COLUMN_DEFAULT']] !== ["enum('Leve','Moderada','Severa Anafilaxia','Severa')",'NO',null] || [$newColumns[$active]['COLUMN_TYPE'],$newColumns[$active]['IS_NULLABLE'],(string)$newColumns[$active]['COLUMN_DEFAULT']] !== ['tinyint(1)','NO','1']) throw new RuntimeException('metadata');
            $preservedColumns = array_values(array_filter($newColumns,static fn($c) => $c['COLUMN_NAME'] !== 'activa'));
            $preservedColumns[$severity] = $oldColumns[$severity];
            $preservedRows = $rows(); foreach ($preservedRows as &$row) { if ((string)$row['activa'] !== '1') throw new RuntimeException('default'); unset($row['activa']); } unset($row);
            $check = $db->query("SELECT tc.ENFORCED,cc.CHECK_CLAUSE FROM information_schema.table_constraints tc JOIN information_schema.check_constraints cc ON tc.CONSTRAINT_SCHEMA=cc.CONSTRAINT_SCHEMA AND tc.CONSTRAINT_NAME=cc.CONSTRAINT_NAME WHERE tc.TABLE_SCHEMA=DATABASE() AND tc.TABLE_NAME='alergia_infante' AND tc.CONSTRAINT_NAME='chk_alergia_activa' AND tc.CONSTRAINT_TYPE='CHECK'")->fetchAll(PDO::FETCH_ASSOC);
            if ($preservedColumns !== $oldColumns || $preservedRows !== $oldRows || count($check)!==1 || $check[0]['ENFORCED']!=='YES' || preg_replace('/[\s`()]/','',strtolower($check[0]['CHECK_CLAUSE'])) !== 'activain0,1') throw new RuntimeException('preservation_or_check');
            echo "FIRST_APPLICATION ok\n";
            $phase = 'valid_values'; $db->exec("UPDATE alergia_infante SET activa=0 WHERE id_alergia=1");
            $db->exec("UPDATE alergia_infante SET severidad='Severa', activa=1 WHERE id_alergia=2");
            $stable = $rows(); if ((string)$stable[0]['activa']!=='0' || (string)$stable[1]['activa']!=='1' || $stable[1]['severidad']!=='Severa') throw new RuntimeException('valid_values');
            foreach (['2'=>['HY000',3819],'-1'=>['HY000',3819],'NULL'=>['23000',1048]] as $value=>$error) {
                $phase = 'invalid_'.$value; $reject(static fn() => $db->exec("UPDATE alergia_infante SET activa=$value WHERE id_alergia=1"),$error[0],$error[1]);
                if ($rows() !== $stable || $columns() !== $newColumns) throw new RuntimeException('rejection_changed');
            }
            echo "BOUNDARIES_AND_REJECTIONS ok\n";
            $phase = 'repeat_create'; $reject(static fn() => $run($create),'42000',1304);
            if ($rows() !== $stable || $columns() !== $newColumns) throw new RuntimeException('repeat_changed');
            echo "WHOLE_REPEAT_REJECTION ok\n";
        } finally { $phase = 'routine_cleanup'; $db->exec('DROP PROCEDURE sgiel_migrate_014'); }
      } catch (PDOException $e) { $reportPdo($e,$phase); throw $e; }
    });
} catch (Throwable $e) { if ($e instanceof PDOException && $phase === 'factory_setup') $reportPdo($e,$phase); fwrite(STDERR,'FAILED '.get_class($e).' '.($e instanceof PDOException ? 'database_error' : $e->getMessage())."\n"); $failed = true; }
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
