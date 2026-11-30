<?php
declare(strict_types=1);
// Native execution is reserved for the parent; every fixture is disposable.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv,1)!==['--isolated-only','--mysqld='.MYSQLD]) {
    fwrite(STDERR,"Usage: php tests/migration-018-matriculation-disposable.php --isolated-only --mysqld=".MYSQLD."\n"); exit(1);
}
$repo=dirname(__DIR__); $mirror=null; $failed=false; $phase='provenance';
try {
    $show=static function(string $object,string $hash) use ($repo): string {
        $p=proc_open(['git','show',$object],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,$repo,null,['bypass_shell'=>true]);
        if (!is_resource($p)) throw new RuntimeException('git_spawn');
        fclose($pipes[0]); $out=stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($p)!==0 || !is_string($out) || !hash_equals($hash,sha1('blob '.strlen($out)."\0".$out))) throw new RuntimeException('git_blob');
        return $out;
    };
    $schema=$show('22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql','3e596158f33ccd5e3615d0313f88589cc24b47d2');
    $sql=$show('a86ff34951a17fa5e2194c360858cc333f3dbda1:database/migrations/018_matricula_motivo_baja.sql','4d7f8c3c84eb3228b5ce697ad8b4413487260611');
    $path=$repo.'/database/migrations/018_matricula_motivo_baja.sql';
    if (is_link($path) || !is_file($path) || file_get_contents($path)!==$sql) throw new RuntimeException('working_migration_mismatch');
    if (!preg_match('/\A.*?DELIMITER \$\$\s+(CREATE PROCEDURE sgiel_migrate_018\(\).*?END)\$\$\s+DELIMITER ;\s+(CALL sgiel_migrate_018\(\));\s*\z/s',$sql,$m)) throw new RuntimeException('migration_shape');
    [$create,$call]=[$m[1],$m[2]];
    $temp=realpath(sys_get_temp_dir()); if ($temp===false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror=$temp.'/migration-018-'.bin2hex(random_bytes(16));
    if (!mkdir($mirror,0700)) throw new RuntimeException('mirror_create');
    foreach (['lib','lib/Seed','database','storage'] as $dir) if (!mkdir($mirror.'/'.$dir,0700)) throw new RuntimeException('mirror_create');
    $factory='lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo.'/'.$factory) || !is_file($repo.'/'.$factory) || !copy($repo.'/'.$factory,$mirror.'/'.$factory)) throw new RuntimeException('mirror_copy');
    if (file_put_contents($mirror.'/database/schema.sql',$schema)!==strlen($schema)) throw new RuntimeException('mirror_schema');
    require $mirror.'/'.$factory; $phase='factory';
    NativeMysqlFactory::run(static function(NativeMysqlFactory $owner) use ($create,$call,&$phase): void {
        $db=$owner->connection(); $created=false;
        $run=static function(string $sql) use ($db): void {
            $s=$db->query($sql); if ($s===false) throw new RuntimeException('query');
            do { if ($s->columnCount()>0) $s->fetchAll(PDO::FETCH_ASSOC); } while ($s->nextRowset());
            $s->closeCursor();
        };
        $reject=static function(callable $action,string $state,int $errno,string $message=''): void {
            try { $action(); } catch (PDOException $e) {
                if (($e->errorInfo[0]??null)===$state && (int)($e->errorInfo[1]??0)===$errno && ($message==='' || str_contains($e->getMessage(),$message))) return;
                fwrite(STDERR,'UNEXPECTED sqlstate='.($e->errorInfo[0]??'unknown').' errno='.($e->errorInfo[1]??'unknown')."\n"); throw $e;
            } throw new RuntimeException('expected_rejection');
        };
        $rows=static fn(): array=>$db->query('SELECT * FROM matricula ORDER BY id_matricula')->fetchAll(PDO::FETCH_ASSOC);
        $ddl=static fn(): string=>$db->query('SHOW CREATE TABLE matricula')->fetch(PDO::FETCH_NUM)[1];
        $metadata=static function() use ($db): array {
            $q=["SELECT COLUMN_NAME,ORDINAL_POSITION,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,CHARACTER_SET_NAME,COLLATION_NAME,GENERATION_EXPRESSION FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='matricula' ORDER BY ORDINAL_POSITION",
                "SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,EXPRESSION,INDEX_TYPE,COLLATION,IS_VISIBLE FROM information_schema.statistics WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='matricula' ORDER BY INDEX_NAME,SEQ_IN_INDEX",
                "SELECT k.CONSTRAINT_NAME,k.ORDINAL_POSITION,k.COLUMN_NAME,k.REFERENCED_TABLE_SCHEMA,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE FROM information_schema.key_column_usage k JOIN information_schema.referential_constraints r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME='matricula' AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY k.CONSTRAINT_NAME,k.ORDINAL_POSITION"];
            return array_map(static fn($sql)=>$db->query($sql)->fetchAll(PDO::FETCH_ASSOC),$q);
        };
        $routine=static fn(): int=>(int)$db->query("SELECT COUNT(*) FROM information_schema.routines WHERE ROUTINE_SCHEMA=DATABASE() AND ROUTINE_TYPE='PROCEDURE' AND ROUTINE_NAME='sgiel_migrate_018'")->fetchColumn();
        $snapshot=static fn(): array=>[$rows(),$ddl(),$metadata(),$routine()];
        try {
            $phase='fixture';
            $db->exec("INSERT INTO tutor_responsable (id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES (1,'100','Ana','Ejemplo','madre','000','Barrio')");
            $db->exec("INSERT INTO infante (id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento) VALUES (1,1,'101','Sol','Ejemplo','2019-04-03')");
            $db->exec("INSERT INTO espacio_formativo (id_espacio,nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible) VALUES (1,'Sala','Salita Maternal','Manana',20,19)");
            $db->exec("INSERT INTO matricula (id_matricula,id_infante,id_espacio,ciclo_lectivo,fecha_alta,estado_matricula) VALUES (7,1,1,2023,'2023-03-14','Suspendida')");
            $baseline=$snapshot(); if (count($baseline[0])!==1 || count($baseline[2][0])!==6 || $routine()!==0) throw new RuntimeException('baseline');
            $phase='guard'; $db->exec('ALTER TABLE matricula ADD COLUMN owned_extra INT NULL DEFAULT NULL');
            $variant=$snapshot(); $run($create); $created=true; $variant[3]=1;
            $reject(static fn()=>$run($call),'45000',1644,'018: unknown or already migrated column inventory; inspect first');
            if ($snapshot()!==$variant) throw new RuntimeException('guard_changed');
            $db->exec('DROP PROCEDURE sgiel_migrate_018'); $created=false;
            $db->exec('ALTER TABLE matricula DROP COLUMN owned_extra');
            if ($snapshot()!==$baseline) throw new RuntimeException('baseline_not_restored');
            echo "SYNTHETIC_GUARD_AND_RESTORE ok\n";
            $phase='first'; $run($create); $created=true; $run($call);
            $new=$snapshot(); $newCol=array_pop($new[2][0]); $newRows=$new[0];
            $anchor="\n  PRIMARY KEY (`id_matricula`),";
            $column="\n  `motivo_baja` varchar(255) DEFAULT NULL,";
            if (substr_count($baseline[1],$anchor)!==1 || str_contains($baseline[1],'`motivo_baja`') ||
                substr_count($new[1],$column)!==1 ||
                $new[1]!==str_replace($anchor,$column.$anchor,$baseline[1])) throw new RuntimeException('first_ddl_changed');
            foreach ($newRows as &$row) { if (!array_key_exists('motivo_baja',$row) || $row['motivo_baja']!==null) throw new RuntimeException('backfill'); unset($row['motivo_baja']); } unset($row);
            if ($newRows!==$baseline[0] || $new[2]!==$baseline[2] || $new[3]!==1 ||
                $newCol['COLUMN_NAME']!=='motivo_baja' || (int)$newCol['ORDINAL_POSITION']!==7 || $newCol['COLUMN_TYPE']!=='varchar(255)' ||
                $newCol['IS_NULLABLE']!=='YES' || $newCol['COLUMN_DEFAULT']!==null || $newCol['EXTRA']!=='') throw new RuntimeException('first_preservation_or_metadata');
            echo "FIRST_APPLICATION ok\n";
            $phase='boundaries';
            $update=$db->prepare('UPDATE matricula SET motivo_baja=? WHERE id_matricula=7');
            $value=str_repeat('x',255); $update->execute([$value]);
            if ($rows()[0]['motivo_baja']!==$value) throw new RuntimeException('valid_reason');
            $stable=$snapshot(); $reject(static fn()=>$update->execute([str_repeat('x',256)]),'22001',1406);
            if ($snapshot()!==$stable) throw new RuntimeException('overflow_changed');
            $update->execute([null]); if ($rows()[0]['motivo_baja']!==null) throw new RuntimeException('null_reason');
            echo "BOUNDARIES_AND_REJECTIONS ok\n";
            $phase='repeat'; $stable=$snapshot(); $reject(static fn()=>$run($create),'42000',1304);
            if ($snapshot()!==$stable) throw new RuntimeException('repeat_changed');
            echo "WHOLE_REPEAT_REJECTION ok\n";
        } finally {
            if ($created) try { $db->exec('DROP PROCEDURE sgiel_migrate_018'); } catch (Throwable $e) { fwrite(STDERR,"ROUTINE_CLEANUP_FAILED\n"); throw $e; }
        }
    });
} catch (Throwable $e) {
    if ($e instanceof PDOException) fwrite(STDERR,'PDO phase='.$phase.' sqlstate='.($e->errorInfo[0]??'unknown').' errno='.($e->errorInfo[1]??'unknown')."\n");
    fwrite(STDERR,'FAILED phase='.$phase.' '.($e instanceof PDOException?'database_error':$e->getMessage())."\n"); $failed=true;
} finally {
    if ($mirror!==null && is_dir($mirror) && !is_link($mirror)) {
        foreach (['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) { $p=$mirror.'/'.$file; if (is_file($p) && !is_link($p) && !unlink($p)) $failed=true; }
        foreach (['lib/Seed','lib','database','storage',''] as $dir) { $p=$mirror.($dir===''?'':'/'.$dir); if (is_dir($p) && !is_link($p) && !@rmdir($p)) { fwrite(STDERR,"MIRROR_RETAINED $mirror\n"); $failed=true; break; } }
    }
}
exit($failed?1:0);
