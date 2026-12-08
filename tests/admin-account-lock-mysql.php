<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli' || $argc!==2 || $argv[1]!=='--mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe' || PHP_OS_FAMILY!=='Windows' || !extension_loaded('pdo_mysql') || !is_file('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe') || is_link('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe')) { fwrite(STDERR,"FAIL prerequisite\n"); exit(1); }
function check(bool $ok,string $label):void { if(!$ok) throw new RuntimeException($label); echo "PASS $label\n"; }
function snapshot(PDO $db):array {
    $out=[]; foreach(['poliza_seguro','poliza_seguro_version','jornada','log_auditoria'] as $table) $out[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
    $db->exec('SET SESSION information_schema_stats_expiry=0');
    $out['counters']=$db->query("SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('poliza_seguro','poliza_seguro_version','jornada','log_auditoria') ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC); return $out;
}
function runCase(PDO $db,string $case):void {
    $identity=$db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC);
    $cap=['port'=>(int)$identity['port'],'dir'=>$identity['dir'],'pid'=>$identity['pid'],'server'=>(int)$identity['server'],'database'=>'seed_fixture','case'=>$case];
    $before=snapshot($db); $child=null; $pipes=[];
    try {
        $db->beginTransaction(); $db->query('SELECT id_usuario FROM usuario WHERE id_usuario=1 FOR UPDATE')->fetchAll();
        $env=NativeMysqlFactory::environment(static fn($k)=>getenv($k));
        $child=proc_open([PHP_BINARY,__DIR__.'/fixtures/admin-account-lock-worker.php'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,__DIR__,$env,['bypass_shell'=>true]);
        if(!is_resource($child)) throw new RuntimeException('worker_spawn');
        fwrite($pipes[0],json_encode($cap,JSON_THROW_ON_ERROR)."\n"); fflush($pipes[0]);
        stream_set_timeout($pipes[1],20); $line=fgets($pipes[1]); echo 'WORKER_READY '.json_encode($line)."\n";
        $ready=json_decode((string)$line,true,512,JSON_THROW_ON_ERROR); check(($ready['ready']??false)===true && is_int($ready['connection']??null),'worker identity and connection');
        fwrite($pipes[0],"GO\n"); fflush($pipes[0]); $deadline=microtime(true)+20; $waits=[];
        do { $waits=$db->query('SELECT DISTINCT t.PROCESSLIST_ID FROM performance_schema.data_lock_waits w JOIN performance_schema.threads t ON t.THREAD_ID=w.REQUESTING_THREAD_ID')->fetchAll(PDO::FETCH_COLUMN); if(in_array($ready['connection'],array_map('intval',$waits),true)) break; usleep(10000); } while(microtime(true)<$deadline);
        echo 'OBSERVED_WAITERS '.json_encode($waits)."\n"; check(in_array($ready['connection'],array_map('intval',$waits),true),'worker observed waiting');
        $db->exec('UPDATE usuario SET activo=0 WHERE id_usuario=1'); $db->commit();
        stream_set_timeout($pipes[1],20); $result=fgets($pipes[1]); echo 'WORKER_RESULT '.json_encode($result)."\n";
        $decoded=json_decode((string)$result,true,512,JSON_THROW_ON_ERROR);
        $message=$case==='insurance'?'Acceso denegado.':'Solo la Directora activa puede regularizar jornadas.';
        check($decoded===['result'=>'rejected','class'=>'UnexpectedValueException','message'=>$message],'exact inactive rejection');
        check(snapshot($db)===$before,'rows and counters unchanged');
        fclose($pipes[0]); unset($pipes[0]); stream_set_timeout($pipes[2],5); $err=stream_get_contents($pipes[2]); echo 'WORKER_STDERR '.json_encode($err)."\n";
        fclose($pipes[1]); fclose($pipes[2]); $pipes=[]; $code=proc_close($child); $child=null; echo "WORKER_EXIT $code\n"; check($code===0 && $err==='','worker exit and stderr');
        $db->exec('UPDATE usuario SET activo=1 WHERE id_usuario=1');
        if($case==='insurance') { $id=(new InsurancePolicy($db))->save(['numero_poliza'=>'SYN','compania_aseguradora'=>'Synthetic','tipo_cobertura'=>'Responsabilidad Civil','fecha_vigencia_desde'=>'2030-01-01','fecha_vencimiento'=>'2030-12-31'],1); check($id>0 && (int)$db->query('SELECT COUNT(*) FROM poliza_seguro')->fetchColumn()===1,'active insurance succeeds'); }
        else { (new KioskAttendance($db))->regularize(1,'10:00','synthetic',1); check($db->query('SELECT estado_jornada FROM jornada WHERE id_jornada=1')->fetchColumn()==='Regularizada','active kiosk succeeds'); }
        check(count(snapshot($db)['log_auditoria'])===count($before['log_auditoria'])+1,'active audit recorded');
    } finally {
        if($db->inTransaction()) $db->rollBack();
        if(is_resource($child)) { foreach($pipes as $pipe) if(is_resource($pipe)) fclose($pipe); $s=proc_get_status($child); if($s['running']) proc_terminate($child); echo 'FAILED_WORKER_EXIT '.proc_close($child)."\n"; }
    }
}
$root=null; $owner=bin2hex(random_bytes(24)); $exit=1;
try {
    $base=realpath(sys_get_temp_dir()); $repo=realpath(dirname(__DIR__));
    if(!$base || !$repo || str_starts_with(strtolower(str_replace('\\','/',$base).'/'),strtolower(str_replace('\\','/',$repo).'/'))) throw new RuntimeException('temp_location');
    $root=$base.'/account-mirror-'.bin2hex(random_bytes(12)); if(!mkdir($root,0700) || file_put_contents($root.'/owner',$owner)!==strlen($owner)) throw new RuntimeException('mirror_create');
    foreach(['lib','lib/Seed','database','storage'] as $dir) if(!mkdir($root.'/'.$dir,0700)) throw new RuntimeException('mirror_directory');
    foreach(['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) { $source=dirname(__DIR__).'/'.$file; if(is_link($source)||!is_file($source)||!copy($source,$root.'/'.$file)||hash_file('sha256',$source)!==hash_file('sha256',$root.'/'.$file)) throw new RuntimeException('mirror_copy'); }
    require $root.'/lib/Seed/NativeMysqlFactory.php'; require dirname(__DIR__).'/models/InsurancePolicy.php'; require dirname(__DIR__).'/models/KioskAttendance.php';
    NativeMysqlFactory::run(function(NativeMysqlFactory $factory):void {
        $db=$factory->connection();
        $db->exec("INSERT INTO rol(id_rol,nombre_rol,descripcion) VALUES(1,'SuperAdmin','synthetic')");
        $db->exec("INSERT INTO usuario(id_usuario,id_rol,username,email,password_hash,activo) VALUES(1,1,'synthetic','synthetic@example.invalid','unused',1)");
        $db->exec("INSERT INTO personal_voluntario(id_voluntario,id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,activo) VALUES(1,1,'1','synthetic','synthetic','0','Directora','unused',1)");
        $db->exec("INSERT INTO jornada(id_jornada,id_voluntario,fecha,hora_entrada,estado_jornada) VALUES(1,1,'2030-01-01','08:00:00','Inconclusa')");
        runCase($db,'insurance'); runCase($db,'kiosk');
    }); $exit=0;
} catch(Throwable $e) { fwrite(STDERR,'FAIL '.get_class($e).' '.$e->getMessage()."\n"); }
finally {
    if($root!==null && is_dir($root)) try {
        if(is_link($root)||is_link($root.'/owner')||!is_file($root.'/owner')||!hash_equals($owner,(string)file_get_contents($root.'/owner'))) throw new RuntimeException('mirror_identity');
        if(!is_dir($root.'/storage') || count(scandir($root.'/storage'))!==2) throw new RuntimeException('native_residual');
        $items=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
        foreach($items as $item) if($item->isLink()||!str_starts_with((string)$item->getRealPath(),(string)realpath($root).DIRECTORY_SEPARATOR)) throw new RuntimeException('mirror_guard');
        foreach($items as $item) { if($item->getPathname()===$root.DIRECTORY_SEPARATOR.'owner') continue; if(!($item->isDir()?rmdir($item->getPathname()):unlink($item->getPathname()))) throw new RuntimeException('mirror_remove'); }
        if(!unlink($root.'/owner')||!rmdir($root)) throw new RuntimeException('mirror_remove'); echo "MIRROR_CLEANUP yes\n";
    } catch(Throwable $e) { fwrite(STDERR,'FAIL mirror_residual '.$root.' '.$e->getMessage()."\n"); $exit=1; }
}
echo "LIMIT account-lock fail-closed ordering only; not two-writer stress\n"; exit($exit);
