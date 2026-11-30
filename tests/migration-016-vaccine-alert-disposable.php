<?php
declare(strict_types=1);
// Parent-owned native execution only; the guard variant is synthetic.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv,1) !== ['--isolated-only','--mysqld='.MYSQLD]) {
    fwrite(STDERR,"Usage: php tests/migration-016-vaccine-alert-disposable.php --isolated-only --mysqld=".MYSQLD."\n"); exit(1);
}
$repo=dirname(__DIR__); $mirror=null; $failed=false; $phase='initial';
try {
    $show=static function(string $object,string $hash) use ($repo): string {
        $p=proc_open(['git','show',$object],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,$repo,null,['bypass_shell'=>true]);
        if (!is_resource($p)) throw new RuntimeException('git_spawn');
        fclose($pipes[0]); $out=stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($p)!==0 || !is_string($out) || !hash_equals($hash,sha1('blob '.strlen($out)."\0".$out))) throw new RuntimeException('git_blob');
        return $out;
    };
    $schema=$show('22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql','3e596158f33ccd5e3615d0313f88589cc24b47d2');
    $sql15=$show('c11fe351f499f728b8b953e595ff2bcac0170c30:database/migrations/015_vacuna_contract.sql','0ddf91dffe6b3c10d4e74697ec6a8d95282c0372');
    $sql16=$show('ff7996d55195c9d86527714ce3fc2dc3ca3ab139:database/migrations/016_vaccine_pending_alert.sql','181cf8e48db6f156195feb728bb8c8547dbdab66');
    foreach (['015_vacuna_contract.sql'=>$sql15,'016_vaccine_pending_alert.sql'=>$sql16] as $name=>$sql) {
        $path=$repo.'/database/migrations/'.$name;
        if (is_link($path) || !is_file($path) || file_get_contents($path)!==$sql) throw new RuntimeException('working_migration_mismatch_'.$name);
    }
    $parse=static function(string $sql,string $id): array {
        $pattern='/\A.*?DELIMITER \$\$\s+(CREATE PROCEDURE sgiel_migrate_'.$id.'\(\).*?END)\$\$\s+DELIMITER ;\s+(CALL sgiel_migrate_'.$id.'\(\));\s*(?:--[^\r\n]*(?:\r?\n|\z)\s*)*\z/s';
        if (!preg_match($pattern,$sql,$m)) throw new RuntimeException('migration_shape_'.$id);
        return [$m[1],$m[2]];
    };
    [$create15,$call15]=$parse($sql15,'015'); [$create16,$call16]=$parse($sql16,'016');
    $temp=realpath(sys_get_temp_dir()); if ($temp===false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror=$temp.'/migration-016-'.bin2hex(random_bytes(16));
    if (!mkdir($mirror,0700)) throw new RuntimeException('mirror_create');
    foreach (['lib','lib/Seed','database','storage'] as $dir) if (!mkdir($mirror.'/'.$dir,0700)) throw new RuntimeException('mirror_create');
    $factory='lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo.'/'.$factory) || !is_file($repo.'/'.$factory) || !copy($repo.'/'.$factory,$mirror.'/'.$factory)) throw new RuntimeException('mirror_copy');
    if (file_put_contents($mirror.'/database/schema.sql',$schema)!==strlen($schema)) throw new RuntimeException('mirror_schema');
    require $mirror.'/'.$factory;
    $phase='factory';
    NativeMysqlFactory::run(static function(NativeMysqlFactory $owner) use ($create15,$call15,$create16,$call16,&$phase): void {
        $db=$owner->connection(); $created15=false; $created16=false;
        $run=static function(string $sql) use ($db): void {
            $s=$db->query($sql); if ($s===false) throw new RuntimeException('query');
            do { if ($s->columnCount()>0) $s->fetchAll(PDO::FETCH_ASSOC); } while ($s->nextRowset());
            $s->closeCursor();
        };
        $reject=static function(callable $action,string $state,int $errno): void {
            try { $action(); } catch (PDOException $e) {
                if (($e->errorInfo[0]??null)===$state && (int)($e->errorInfo[1]??0)===$errno) return;
                fwrite(STDERR,'UNEXPECTED sqlstate='.($e->errorInfo[0]??'unknown').' errno='.($e->errorInfo[1]??'unknown')."\n"); throw $e;
            }
            throw new RuntimeException('expected_rejection');
        };
        $snapshot=static function() use ($db): array {
            $out=[]; foreach (['vacuna_infante'=>'id_vacuna','alerta_sistema'=>'id_alerta'] as $table=>$id) {
                $out[$table]=[$db->query('SHOW CREATE TABLE '.$table)->fetch(PDO::FETCH_NUM)[1],$db->query('SELECT * FROM '.$table.' ORDER BY '.$id)->fetchAll(PDO::FETCH_ASSOC)];
            } return $out;
        };
        $metadata=static function() use ($db): array {
            $columns=$db->query("SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,CHARACTER_SET_NAME,COLLATION_NAME,GENERATION_EXPRESSION FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('vacuna_infante','alerta_sistema') ORDER BY TABLE_NAME,ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
            $indexes=$db->query("SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,EXPRESSION,INDEX_TYPE,COLLATION,IS_VISIBLE FROM information_schema.statistics WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('vacuna_infante','alerta_sistema') ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX")->fetchAll(PDO::FETCH_ASSOC);
            $fks=$db->query("SELECT k.TABLE_SCHEMA,k.TABLE_NAME,k.CONSTRAINT_NAME,k.ORDINAL_POSITION,k.COLUMN_NAME,k.REFERENCED_TABLE_SCHEMA,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE FROM information_schema.key_column_usage k JOIN information_schema.referential_constraints r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME IN ('vacuna_infante','alerta_sistema') AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY k.TABLE_NAME,k.CONSTRAINT_NAME,k.ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
            $checks=$db->query("SELECT t.TABLE_NAME,t.CONSTRAINT_NAME,t.ENFORCED,c.CHECK_CLAUSE FROM information_schema.table_constraints t JOIN information_schema.check_constraints c ON c.CONSTRAINT_SCHEMA=t.CONSTRAINT_SCHEMA AND c.CONSTRAINT_NAME=t.CONSTRAINT_NAME WHERE t.TABLE_SCHEMA=DATABASE() AND t.TABLE_NAME IN ('vacuna_infante','alerta_sistema') AND t.CONSTRAINT_TYPE='CHECK' ORDER BY t.TABLE_NAME,t.CONSTRAINT_NAME")->fetchAll(PDO::FETCH_ASSOC);
            return [$columns,$indexes,$fks,$checks];
        };
        $routines=static fn(): array => $db->query("SELECT ROUTINE_NAME FROM information_schema.routines WHERE ROUTINE_SCHEMA=DATABASE() AND ROUTINE_TYPE='PROCEDURE' AND ROUTINE_NAME IN ('sgiel_migrate_015','sgiel_migrate_016') ORDER BY ROUTINE_NAME")->fetchAll(PDO::FETCH_COLUMN);
        try {
            $phase='seed';
            $db->exec("INSERT INTO tutor_responsable (id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES (1,'synthetic-t','Tutor','Ejemplo','Tutor','000','Ejemplo')");
            $db->exec("INSERT INTO infante (id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento) VALUES (1,1,'synthetic-i','Infante','Ejemplo','2020-01-01')");
            $db->exec("INSERT INTO ficha_medica (id_ficha,id_infante,grupo_sanguineo,factor_rh,peso_kg,talla_cm,ultima_actualizacion) VALUES (1,1,'O','+',20,110,'2024-01-01')");
            $db->exec("INSERT INTO vacuna_infante (id_vacuna,id_ficha,nombre_vacuna,dosis,fecha_aplicacion) VALUES (1,1,'Vacuna A','Primera','2021-01-02'),(2,1,'Vacuna B','Primera','2022-03-04')");
            $db->exec("INSERT INTO alerta_sistema (id_alerta,tipo_alerta,prioridad,mensaje,enlace_whatsapp_uri,leida,fecha_creacion) VALUES (1,'Sala Descubierta','Media','Sintetica',NULL,0,'2024-01-01 00:00:00'),(2,'Alergia Comedor','Baja','Otra',NULL,0,'2024-01-02 00:00:00')");
            $phase='apply_015'; $run($create15); $created15=true; $run($call15);
            $db->exec("UPDATE vacuna_infante SET estado_vacunacion='Pendiente',fecha_aplicacion=NULL WHERE id_vacuna=2");
            $baseline=$snapshot(); $oldMetadata=$metadata();
            if ($routines()!==['sgiel_migrate_015']) throw new RuntimeException('baseline_routines');
            $phase='guard_variant'; $db->exec('ALTER TABLE alerta_sistema ADD COLUMN synthetic_extra int NULL'); $variant=$snapshot();
            $run($create16); $created16=true;
            $reject(static fn()=>$run($call16),'45000',1644);
            if ($snapshot()!==$variant) throw new RuntimeException('guard_changed');
            $db->exec('DROP PROCEDURE sgiel_migrate_016'); $created16=false;
            $db->exec('ALTER TABLE alerta_sistema DROP COLUMN synthetic_extra');
            if ($snapshot()!==$baseline || $metadata()!==$oldMetadata || $routines()!==['sgiel_migrate_015']) throw new RuntimeException('baseline_not_restored');
            echo "SYNTHETIC_GUARD_AND_RESTORE ok\n";
            $phase='first_application'; $run($create16); $created16=true; $run($call16);
            $current=$snapshot(); $newMetadata=$metadata();
            $oldColumns=$oldMetadata[0]; $newColumns=$newMetadata[0];
            $newColumns=array_values(array_filter($newColumns,static fn($c)=>!($c['TABLE_NAME']==='vacuna_infante' && $c['COLUMN_NAME']==='id_alerta_pendiente')));
            // 016 changes the alert enum; compare all other metadata byte-for-byte.
            foreach ($oldColumns as &$column) if ($column['TABLE_NAME']==='alerta_sistema' && $column['COLUMN_NAME']==='tipo_alerta') $column['COLUMN_TYPE']=$typesExpected="enum('Sala Descubierta','Alergia Comedor','Vencimiento Seguro EBY','Inasistencia Reiterada Infante','Vacante FIFO Expirada','Jornada Inconclusa','Dosis Pendiente')"; unset($column);
            if ($newColumns!==$oldColumns) throw new RuntimeException('existing_columns_changed');
            $ordinal=$db->query("SELECT ORDINAL_POSITION FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vacuna_infante' AND COLUMN_NAME='id_alerta_pendiente'")->fetchColumn();
            if ((int)$ordinal!==9) throw new RuntimeException('new_column_position');
            $newIndexes=array_values(array_filter($newMetadata[1],static fn($i)=>!($i['TABLE_NAME']==='vacuna_infante' && $i['INDEX_NAME']==='uk_vacuna_alerta_pendiente')));
            $newFks=array_values(array_filter($newMetadata[2],static fn($f)=>!($f['TABLE_NAME']==='vacuna_infante' && $f['CONSTRAINT_NAME']==='fk_vacuna_alerta_pendiente')));
            if ($newIndexes!==$oldMetadata[1] || $newFks!==$oldMetadata[2] || $newMetadata[3]!==$oldMetadata[3]) throw new RuntimeException('existing_constraints_changed');
            if ($routines()!==['sgiel_migrate_015','sgiel_migrate_016']) throw new RuntimeException('retained_routines');
            $oldVaccines=$baseline['vacuna_infante'][1]; $newVaccines=$current['vacuna_infante'][1];
            foreach ($newVaccines as &$row) { if ($row['id_alerta_pendiente']!==null) throw new RuntimeException('backfill'); unset($row['id_alerta_pendiente']); } unset($row);
            if ($newVaccines!==$oldVaccines || $current['alerta_sistema'][1]!==$baseline['alerta_sistema'][1]) throw new RuntimeException('rows_changed');
            $columns=$db->query("SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name IN ('vacuna_infante','alerta_sistema') ORDER BY TABLE_NAME,ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
            $expectedExtra=['TABLE_NAME'=>'vacuna_infante','COLUMN_NAME'=>'id_alerta_pendiente','COLUMN_TYPE'=>'int','IS_NULLABLE'=>'YES','COLUMN_DEFAULT'=>null,'EXTRA'=>''];
            $extra=array_values(array_filter($columns,static fn($c)=>$c['COLUMN_NAME']==='id_alerta_pendiente'));
            $types=array_values(array_filter($columns,static fn($c)=>$c['TABLE_NAME']==='alerta_sistema' && $c['COLUMN_NAME']==='tipo_alerta'));
            if (count($columns)!==16 || $extra!==[$expectedExtra] || count($types)!==1 || $types[0]['COLUMN_TYPE']!=="enum('Sala Descubierta','Alergia Comedor','Vencimiento Seguro EBY','Inasistencia Reiterada Infante','Vacante FIFO Expirada','Jornada Inconclusa','Dosis Pendiente')" || $types[0]['IS_NULLABLE']!=='NO' || $types[0]['COLUMN_DEFAULT']!==null || $types[0]['EXTRA']!=='') throw new RuntimeException('columns');
            $indexes=$db->query("SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,EXPRESSION FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='vacuna_infante' AND index_name='uk_vacuna_alerta_pendiente'")->fetchAll(PDO::FETCH_NUM);
            if (count($indexes)!==1 || $indexes[0][0]!=='uk_vacuna_alerta_pendiente' || (int)$indexes[0][1]!==0 || (int)$indexes[0][2]!==1 || array_slice($indexes[0],3)!==['id_alerta_pendiente',null,null]) throw new RuntimeException('index');
            $addedIndexes=array_values(array_filter($newMetadata[1],static fn($i)=>$i['TABLE_NAME']==='vacuna_infante' && $i['INDEX_NAME']==='uk_vacuna_alerta_pendiente'));
            if (count($addedIndexes)!==1 || $addedIndexes[0]['INDEX_TYPE']!=='BTREE' || $addedIndexes[0]['COLLATION']!=='A' || $addedIndexes[0]['IS_VISIBLE']!=='YES') throw new RuntimeException('index_metadata');
            $fk=$db->query("SELECT k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE FROM information_schema.key_column_usage k JOIN information_schema.referential_constraints r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME='vacuna_infante' AND k.CONSTRAINT_NAME='fk_vacuna_alerta_pendiente'")->fetchAll(PDO::FETCH_NUM);
            if ($fk!==[['id_alerta_pendiente','alerta_sistema','id_alerta','NO ACTION','NO ACTION']]) throw new RuntimeException('fk');
            $addedFks=array_values(array_filter($newMetadata[2],static fn($f)=>$f['TABLE_NAME']==='vacuna_infante' && $f['CONSTRAINT_NAME']==='fk_vacuna_alerta_pendiente'));
            $database=$db->query('SELECT DATABASE()')->fetchColumn();
            if (count($addedFks)!==1 || $addedFks[0]['TABLE_SCHEMA']!==$database || $addedFks[0]['REFERENCED_TABLE_SCHEMA']!==$database || (int)$addedFks[0]['ORDINAL_POSITION']!==1) throw new RuntimeException('fk_schema');
            $check=$db->query("SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema=DATABASE() AND table_name='vacuna_infante' AND constraint_name='chk_vacuna_estado_fecha' AND constraint_type='CHECK' AND enforced='YES'")->fetchColumn();
            if ((int)$check!==1) throw new RuntimeException('check');
            echo "AUDITED_REVISED_016_FIRST_APPLICATION ok\n";
            $phase='valid_links';
            $db->exec("INSERT INTO alerta_sistema (id_alerta,tipo_alerta,prioridad,mensaje,fecha_creacion) VALUES (3,'Dosis Pendiente','Media','Pendiente','2024-02-01 00:00:00')");
            $db->exec('UPDATE vacuna_infante SET id_alerta_pendiente=3 WHERE id_vacuna=2');
            $db->exec('UPDATE vacuna_infante SET id_alerta_pendiente=1 WHERE id_vacuna=1');
            $stable=$snapshot();
            if ((int)$stable['vacuna_infante'][1][0]['id_alerta_pendiente']!==1 || (int)$stable['vacuna_infante'][1][1]['id_alerta_pendiente']!==3) throw new RuntimeException('valid_links');
            foreach ([['UPDATE vacuna_infante SET id_alerta_pendiente=999 WHERE id_vacuna=2','23000',1452],['UPDATE vacuna_infante SET id_alerta_pendiente=1 WHERE id_vacuna=2','23000',1062],['UPDATE vacuna_infante SET fecha_aplicacion=NULL WHERE id_vacuna=1','HY000',3819]] as [$sql,$state,$errno]) {
                $phase='reject_'.$errno; $reject(static fn()=>$db->exec($sql),$state,$errno);
                if ($snapshot()!==$stable) throw new RuntimeException('rejection_changed');
            }
            echo "LINKS_AND_REJECTIONS ok\n";
            $phase='repeat'; $reject(static fn()=>$run($create16),'42000',1304);
            if ($snapshot()!==$stable) throw new RuntimeException('repeat_changed');
            echo "WHOLE_REPEAT_REJECTION ok\n";
        } finally {
            $cleanupFailed=false;
            foreach (['016'=>$created16,'015'=>$created15] as $id=>$created) {
                if ($created) try { $db->exec('DROP PROCEDURE sgiel_migrate_'.$id); } catch (Throwable $e) { $cleanupFailed=true; }
            }
            if ($cleanupFailed) { fwrite(STDERR,"ROUTINE_CLEANUP_FAILED\n"); throw new RuntimeException('routine_cleanup'); }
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
