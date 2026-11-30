<?php
declare(strict_types=1);
// Native execution is reserved for the parent; every fixture is disposable.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv,1)!==['--isolated-only','--mysqld='.MYSQLD]) {
    fwrite(STDERR,"Usage: php tests/migration-017-enum-disposable.php --isolated-only --mysqld=".MYSQLD."\n"); exit(1);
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
    $sql03=$show('c11fe351f499f728b8b953e595ff2bcac0170c30:database/migrations/003_aviso_inasistencia.sql','ee3c8894e87775c3c858b32e782fff19b7ac7e87');
    $sql=$show('ff7996d55195c9d86527714ce3fc2dc3ca3ab139:database/migrations/017_repair_legacy_enum_encoding.sql','fceb8a4b4cefd8de8cb11b493bbed3fc926d0b13');
    foreach (['003_aviso_inasistencia.sql'=>$sql03,'017_repair_legacy_enum_encoding.sql'=>$sql] as $name=>$original) {
        $path=$repo.'/database/migrations/'.$name;
        if (is_link($path) || !is_file($path) || file_get_contents($path)!==$original) throw new RuntimeException('working_migration_mismatch_'.$name);
    }
    if (!preg_match('/\A.*?DELIMITER \$\$\s+(CREATE PROCEDURE sgiel_migrate_017\(\).*?END)\$\$\s+DELIMITER ;\s+(CALL sgiel_migrate_017\(\));\s*\z/s',$sql,$m)) throw new RuntimeException('migration_shape');
    [$create,$call]=[$m[1],$m[2]];
    if (!preg_match('/-- TESTABLE GUARD BEGIN(.*?)-- TESTABLE GUARD END/s',$sql,$guard)) throw new RuntimeException('guard_shape');
    preg_match_all("/BINARY (?:type_enum|state_enum)=BINARY '(enum\\((?:[^']|'')*\\))'/",$guard[1],$definitions);
    $defs=array_map(static fn($v)=>str_replace("''","'",$v),$definitions[1]);
    if (count($defs)!==4) throw new RuntimeException('guard_definitions');
    $labels=static function(string $definition): array {
        preg_match_all("/'([^']*)'/",$definition,$m); return $m[1];
    };
    [$legacyType,$legacyState,$canonicalType,$canonicalState]=array_map($labels,$defs);
    if (count($legacyType)!==2 || count($legacyState)!==3 || count($canonicalType)!==2 || count($canonicalState)!==3) throw new RuntimeException('enum_shape');
    $temp=realpath(sys_get_temp_dir()); if ($temp===false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror=$temp.'/migration-017-'.bin2hex(random_bytes(16));
    if (!mkdir($mirror,0700)) throw new RuntimeException('mirror_create');
    foreach (['lib','lib/Seed','database','storage'] as $dir) if (!mkdir($mirror.'/'.$dir,0700)) throw new RuntimeException('mirror_create');
    $factory='lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo.'/'.$factory) || !is_file($repo.'/'.$factory) || !copy($repo.'/'.$factory,$mirror.'/'.$factory)) throw new RuntimeException('mirror_copy');
    if (file_put_contents($mirror.'/database/schema.sql',$schema)!==strlen($schema)) throw new RuntimeException('mirror_schema');
    require $mirror.'/'.$factory;
    $phase='factory';
    NativeMysqlFactory::run(static function(NativeMysqlFactory $owner) use ($sql03,$create,$call,$defs,$legacyType,$legacyState,$canonicalType,$canonicalState,&$phase): void {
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
        $rows=static fn(): array=>$db->query('SELECT * FROM aviso_inasistencia ORDER BY id_aviso')->fetchAll(PDO::FETCH_ASSOC);
        $ddl=static fn(): string=>$db->query('SHOW CREATE TABLE aviso_inasistencia')->fetch(PDO::FETCH_NUM)[1];
        $metadata=static function() use ($db): array {
            $q=["SELECT COLUMN_NAME,ORDINAL_POSITION,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,CHARACTER_SET_NAME,COLLATION_NAME,GENERATION_EXPRESSION FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='aviso_inasistencia' ORDER BY ORDINAL_POSITION",
                "SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,EXPRESSION,INDEX_TYPE,COLLATION,IS_VISIBLE FROM information_schema.statistics WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='aviso_inasistencia' ORDER BY INDEX_NAME,SEQ_IN_INDEX",
                "SELECT k.CONSTRAINT_NAME,k.ORDINAL_POSITION,k.COLUMN_NAME,k.REFERENCED_TABLE_SCHEMA,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE FROM information_schema.key_column_usage k JOIN information_schema.referential_constraints r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME='aviso_inasistencia' AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY k.CONSTRAINT_NAME,k.ORDINAL_POSITION"];
            return array_map(static fn($sql)=>$db->query($sql)->fetchAll(PDO::FETCH_ASSOC),$q);
        };
        $routine=static fn(): int=>(int)$db->query("SELECT COUNT(*) FROM information_schema.routines WHERE ROUTINE_SCHEMA=DATABASE() AND ROUTINE_TYPE='PROCEDURE' AND ROUTINE_NAME='sgiel_migrate_017'")->fetchColumn();
        $alter=static function(string $type,string $state) use ($db): void {
            $db->exec("ALTER TABLE aviso_inasistencia MODIFY tipo_novedad $type CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NULL DEFAULT NULL, MODIFY estado $state CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'Vigente'");
        };
        try {
            $phase='003'; $run(preg_replace('/^--.*$/m','',$sql03));
            $db->exec("INSERT INTO personal_voluntario (id_voluntario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje) VALUES (1,'synthetic','Ana','Ejemplo','000','Auxiliar de Sala','1234')");
            $db->exec('INSERT INTO auxiliar_sala (id_auxiliar,id_voluntario) VALUES (1,1)');
            $insert=$db->prepare('INSERT INTO aviso_inasistencia (id_aviso,id_auxiliar,fecha_ausencia,turno,motivo,fecha_hora_aviso,tipo_novedad,observacion,estado,id_asignacion_original,id_auxiliar_original,id_alerta_cobertura,actualizado_en) VALUES (?,1,?,\'Manana\',?,?,?, ?,?, ?,?,?,?)');
            $seed=static function(int $id,?string $type,string $state) use ($insert): void {
                $insert->execute([$id,'2024-01-0'.$id,'reason-'.$id,'2024-02-0'.$id.' 03:04:05',$type,'observation-'.$id,$state,100+$id,200+$id,300+$id,'2024-03-0'.$id.' 06:07:08']);
            };
            $seed(1,$canonicalType[0],$canonicalState[0]);
            $baseline=[$rows(),$ddl(),$metadata()];
            if ($routine()!==0 || count($baseline[0])!==1) throw new RuntimeException('baseline');
            $phase='synthetic_guard';
            $alter(substr($defs[2],0,-1).",'unsupported')",$defs[3]);
            $variant=[$rows(),$ddl(),$metadata()]; $run($create); $created=true;
            $reject(static fn()=>$run($call),'45000',1644,'017: incompatible enum metadata');
            if ([$rows(),$ddl(),$metadata()]!==$variant || $routine()!==1) throw new RuntimeException('guard_changed');
            $db->exec('DROP PROCEDURE sgiel_migrate_017'); $created=false;
            // Rebuild only the owned fixture from its unmodified SHOW CREATE and captured rows.
            if ($owner->connection()!==$db || $db->query('SELECT DATABASE()')->fetchColumn()!=='seed_fixture' ||
                !str_starts_with($baseline[1],'CREATE TABLE `aviso_inasistencia` (') || $routine()!==0) throw new RuntimeException('restore_identity');
            $inbound=$db->query("SELECT COUNT(*) FROM information_schema.key_column_usage WHERE REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME='aviso_inasistencia'")->fetchColumn();
            if ((int)$inbound!==0) throw new RuntimeException('restore_inbound_fk');
            $columns=['id_aviso','id_auxiliar','fecha_ausencia','turno','motivo','fecha_hora_aviso','tipo_novedad','observacion','estado','id_asignacion_original','id_auxiliar_original','id_alerta_cobertura','actualizado_en'];
            foreach ($baseline[0] as $row) if (array_keys($row)!==$columns) throw new RuntimeException('restore_row_shape');
            $db->exec('DROP TABLE aviso_inasistencia');
            $db->exec($baseline[1]);
            $restoreInsert=$db->prepare('INSERT INTO aviso_inasistencia (`'.implode('`,`',$columns).'`) VALUES ('.implode(',',array_fill(0,count($columns),'?')).')');
            foreach ($baseline[0] as $row) $restoreInsert->execute(array_values($row));
            $restored=[$rows(),$ddl(),$metadata()]; $routineCount=$routine();
            if ($restored!==$baseline || $routineCount!==0) {
                fwrite(STDERR,'RESTORE rows_changed='.($restored[0]!==$baseline[0]?'yes':'no').' ddl_changed='.($restored[1]!==$baseline[1]?'yes':'no').' routine_count='.$routineCount."\n");
                if ($restored[1]!==$baseline[1]) {
                    foreach (['expected'=>$baseline[1],'actual'=>$restored[1]] as $side=>$definition) {
                        fwrite(STDERR,'RESTORE ddl_'.$side.'='.json_encode($definition,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                    }
                }
                foreach (['columns','indexes','foreign_keys'] as $i=>$component) {
                    if ($baseline[2][$i]!==$restored[2][$i]) {
                        fwrite(STDERR,'RESTORE '.$component.'_expected='.json_encode($baseline[2][$i],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                        fwrite(STDERR,'RESTORE '.$component.'_actual='.json_encode($restored[2][$i],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                    }
                }
                throw new RuntimeException('baseline_not_restored');
            }
            echo "SYNTHETIC_GUARD_AND_RESTORE ok\n";
            $phase='canonical'; $run($create); $created=true; $run($call);
            if ([$rows(),$ddl(),$metadata()]!==$baseline || $routine()!==1) throw new RuntimeException('canonical_changed');
            $reject(static fn()=>$run($create),'42000',1304);
            if ([$rows(),$ddl(),$metadata()]!==$baseline || $routine()!==1) throw new RuntimeException('canonical_repeat_changed');
            echo "AUTHENTIC_CANONICAL_AND_REPEAT ok\n";
            $db->exec('DROP PROCEDURE sgiel_migrate_017'); $created=false;
            $phase='synthetic_legacy'; $alter($defs[0],$defs[1]);
            $seed(2,$legacyType[1],$legacyState[0]);
            $seed(3,$legacyType[0],$legacyState[1]);
            $seed(4,null,$legacyState[2]);
            $before=$rows(); $oldMeta=$metadata(); $expected=$before;
            foreach ($expected as &$row) {
                if ($row['tipo_novedad']===$legacyType[1]) $row['tipo_novedad']=$canonicalType[1];
                if ($row['estado']===$legacyState[1]) $row['estado']=$canonicalState[1];
            } unset($row);
            $run($create); $created=true; $run($call);
            $newMeta=$metadata();
            foreach ($oldMeta[0] as &$column) {
                if ($column['COLUMN_NAME']==='tipo_novedad') $column['COLUMN_TYPE']=$defs[2];
                if ($column['COLUMN_NAME']==='estado') $column['COLUMN_TYPE']=$defs[3];
            } unset($column);
            if (count($before)!==4 || $rows()!==$expected || $newMeta!==$oldMeta || $routine()!==1) throw new RuntimeException('legacy_conversion_or_metadata');
            $stable=[$rows(),$ddl(),$metadata()];
            $reject(static fn()=>$run($create),'42000',1304);
            if ([$rows(),$ddl(),$metadata()]!==$stable || $routine()!==1) throw new RuntimeException('legacy_repeat_changed');
            echo "SYNTHETIC_LEGACY_CONVERSION_AND_REPEAT ok\n";
        } finally {
            if ($created) try { $db->exec('DROP PROCEDURE sgiel_migrate_017'); } catch (Throwable $e) { fwrite(STDERR,"ROUTINE_CLEANUP_FAILED\n"); throw $e; }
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
