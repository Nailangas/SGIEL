<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/ProtectedEvidence.php';
require dirname(__DIR__).'/lib/Seed/NativeMysqlFactory.php';

function verify(bool $ok, string $label): void { if (!$ok) throw new RuntimeException($label); echo "PASS $label\n"; }
function waitProcess($proc, float $deadline): int {
    do { $s=proc_get_status($proc); if (!$s['running']) return $s['exitcode']; usleep(50000); } while (microtime(true)<$deadline);
    throw new RuntimeException('process_timeout');
}
function launch(array $command, string $root, string $label, array $env) {
    $p=proc_open($command,[['pipe','r'],['file',$root.'/'.$label.'.out','w'],['file',$root.'/'.$label.'.err','w']],$pipes,null,$env,['bypass_shell'=>true]);
    if (!is_resource($p)) throw new RuntimeException('spawn'); fclose($pipes[0]); return $p;
}
function snapshot(PDO $db): array {
    $result=[];
    foreach (['rol','usuario','poliza_seguro','insurance_policy_attachment','log_auditoria'] as $table) $result[$table]=$db->query("SELECT * FROM `$table` ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    return $result;
}
function rejected(PDO $db, callable $call, string $class, string $label): void {
    $before=snapshot($db); $error=null; try { $call(); } catch (Throwable $e) { $error=$e; }
    verify($error instanceof $class && !$db->inTransaction() && snapshot($db)===$before,$label);
}
function cleanupRoot(string $root, string $token): void {
    if (is_link($root) || is_link($root.'/owner') || !is_file($root.'/owner') || !hash_equals($token,(string)file_get_contents($root.'/owner'))) throw new RuntimeException('cleanup_identity');
    $items=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) if ($item->isLink() || !str_starts_with((string)$item->getRealPath(),(string)realpath($root).DIRECTORY_SEPARATOR)) throw new RuntimeException('cleanup_guard');
    foreach ($items as $item) { if ($item->getPathname()===$root.DIRECTORY_SEPARATOR.'owner') continue; if (!($item->isDir()?rmdir($item->getPathname()):unlink($item->getPathname()))) throw new RuntimeException('cleanup_remove'); }
    if (!unlink($root.'/owner') || !rmdir($root)) throw new RuntimeException('cleanup_remove');
}

$root=null; $server=null; $init=null; $workers=[]; $db=null; $safe=true; $exit=1;
try {
    if ($argc!==2 || $argv[1]!=='--mysqld='.NativeMysqlFactory::BINARY || PHP_OS_FAMILY!=='Windows' || !extension_loaded('pdo_mysql') || !is_file(NativeMysqlFactory::BINARY) || is_link(NativeMysqlFactory::BINARY)) throw new RuntimeException('prerequisite');
    $env=NativeMysqlFactory::environment(static fn($key)=>getenv($key));
    $base=realpath(sys_get_temp_dir()); $repo=realpath(dirname(__DIR__));
    if (!$base || !$repo || str_starts_with(strtolower(str_replace('\\','/',$base).'/'),strtolower(str_replace('\\','/',$repo).'/'))) throw new RuntimeException('temp_location');
    $root=$base.DIRECTORY_SEPARATOR.'evidence-mysql-'.bin2hex(random_bytes(12)); $token=bin2hex(random_bytes(24));
    if (!mkdir($root,0700) || file_put_contents($root.'/owner',$token)!==strlen($token) || !mkdir($root.'/data',0700) || !mkdir($root.'/tmp',0700)) throw new RuntimeException('temp_create');
    $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$errstr); if (!$socket) throw new RuntimeException('port');
    $address=stream_socket_get_name($socket,false); $port=(int)substr($address,strrpos($address,':')+1); fclose($socket);
    if ($port<1024 || $port===3306) throw new RuntimeException('port'); $serverId=random_int(100000,2000000000);
    $init=launch(NativeMysqlFactory::command($root,['--initialize-insecure']),$root,'init',$env);
    $code=waitProcess($init,microtime(true)+60); proc_close($init); $init=null; if ($code!==0) throw new RuntimeException('initialize');
    $server=launch(NativeMysqlFactory::serverCommand($root,['--bind-address=127.0.0.1','--port='.$port,'--mysqlx=OFF','--server-id='.$serverId,'--pid-file='.$root.'/owned.pid','--log-error='.$root.'/server.log']),$root,'server',$env);
    $pid=proc_get_status($server)['pid']; $deadline=microtime(true)+60;
    do {
        $state=proc_get_status($server); if (!$state['running'] || $state['pid']!==$pid) throw new RuntimeException('server_exit');
        if (is_file($root.'/owned.pid') && !is_link($root.'/owned.pid') && (int)trim((string)file_get_contents($root.'/owned.pid'))===$pid) {
            try { $db=new PDO('mysql:host=127.0.0.1;port='.$port.';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>1,PDO::ATTR_EMULATE_PREPARES=>false]); break; } catch (PDOException) {}
        }
        usleep(50000);
    } while (microtime(true)<$deadline);
    if (!$db) throw new RuntimeException('server_timeout');
    NativeMysqlFactory::identity($db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC),$port,$root,$serverId);
    $db->exec('CREATE DATABASE evidence_fixture CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci'); $db->exec('USE evidence_fixture');
    $schema=(string)file_get_contents(dirname(__DIR__).'/database/schema.sql');
    foreach (['rol','usuario','poliza_seguro','log_auditoria'] as $table) {
        if (!preg_match('/CREATE TABLE `'.preg_quote($table,'/').'` \(.*?\) ENGINE=InnoDB[^;]*;/s',$schema,$match)) throw new RuntimeException('schema');
        $db->exec($match[0]);
    }
    $db->exec("INSERT INTO rol (id_rol,nombre_rol,descripcion) VALUES (1,'SuperAdmin','test'),(2,'Other','test')");
    $db->exec("INSERT INTO usuario (id_usuario,id_rol,username,email,password_hash,activo) VALUES (1,1,'test1','test1@example.invalid','unused',1),(2,2,'test2','test2@example.invalid','unused',1),(3,1,'test3','test3@example.invalid','unused',0)");
    $db->exec("INSERT INTO poliza_seguro (id_poliza,numero_poliza,compania_aseguradora,tipo_cobertura,fecha_vigencia_desde,fecha_vencimiento) VALUES (1,'test1','test','Edilicio EBY','2025-01-01','2026-01-01'),(2,'test2','test','Edilicio EBY','2025-01-01','2026-01-01')");
    $migration=(string)file_get_contents(dirname(__DIR__).'/database/migrations/041_protected_evidence_attachments.sql');
    $migration=preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$migration); $statements=array_values(array_filter(array_map('trim',explode(';',$migration))));
    if (count($statements)!==3) throw new RuntimeException('migration_shape'); foreach ($statements as $statement) $db->exec($statement);
    $model=new ProtectedEvidence($db); $pdf="%PDF-1.4\nsynthetic\n%%EOF";
    $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII=',true);
    $jpg=base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABAP/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPxB//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPxB//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxB//9k=',true);
    foreach ([['a.pdf',$pdf,'application/pdf'],['a.png',$png,'image/png'],['a.jpg',$jpg,'image/jpeg']] as [$name,$bytes,$mime]) {
        $id=$model->store(1,1,$name,$bytes); $row=$model->get(1,1,$id);
        verify($row['payload']===$bytes && $row['mime']===$mime && $row['filename']===$name && (int)$row['policy_id']===1 && (int)$row['actor_id']===1,'blob_roundtrip');
    }
    verify((int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===3,'audit_initial');
    foreach ([2,3,999] as $actor) rejected($db,fn()=>$model->store(1,$actor,'a.pdf',$pdf),UnexpectedValueException::class,'denied_actor');
    rejected($db,fn()=>$model->store(999,1,'a.pdf',$pdf),OutOfBoundsException::class,'missing_policy');
    foreach ([[999,1],[1,999]] as [$policy,$actor]) rejected($db,function() use ($db,$policy,$actor,$pdf) { $q=$db->prepare("INSERT INTO insurance_policy_attachment (policy_id,actor_id,filename,mime,payload,created_at) VALUES (?,?, 'a.pdf','application/pdf',?,NOW())"); $q->execute([$policy,$actor,$pdf]); },PDOException::class,'foreign_key');
    foreach (["UPDATE insurance_policy_attachment SET filename='x' WHERE id=1",'DELETE FROM insurance_policy_attachment WHERE id=1'] as $sql) rejected($db,fn()=>$db->exec($sql),PDOException::class,'immutable');
    $db->exec("CREATE TRIGGER fail_test_audit BEFORE INSERT ON log_auditoria FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test'");
    rejected($db,fn()=>$model->store(2,1,'a.pdf',$pdf),PDOException::class,'audit_rollback'); $db->exec('DROP TRIGGER fail_test_audit');
    for ($i=3;$i<14;$i++) $model->store(1,1,'a.pdf',$pdf);
    $before=snapshot($db); verify(count($before['insurance_policy_attachment'])===14 && count($before['log_auditoria'])===14,'race_initial');
    for ($i=0;$i<2;$i++) $workers[]=launch([PHP_BINARY,dirname(__DIR__).'/tests/fixtures/protected-evidence-mysql-worker.php',(string)$port,$root,(string)$serverId,(string)$i],$root,'worker'.$i,$env);
    $deadline=microtime(true)+30;
    while (!is_file($root.'/ready0') || !is_file($root.'/ready1')) { foreach ($workers as $worker) if (!proc_get_status($worker)['running']) throw new RuntimeException('worker_start'); if (microtime(true)>$deadline) throw new RuntimeException('worker_ready_timeout'); usleep(20000); }
    if (file_put_contents($root.'/go','1')!==1) throw new RuntimeException('barrier');
    $codes=[]; foreach ($workers as $i=>$worker) { $codes[]=waitProcess($worker,microtime(true)+30); proc_close($worker); unset($workers[$i]); }
    sort($codes); verify($codes===[0,10],'race_exit_codes');
    $after=snapshot($db); verify(count($after['insurance_policy_attachment'])===15 && count($after['log_auditoria'])===15,'race_counts');
    verify(array_slice($after['insurance_policy_attachment'],0,14)===$before['insurance_policy_attachment'] && array_slice($after['log_auditoria'],0,14)===$before['log_auditoria'] && $after['rol']===$before['rol'] && $after['usuario']===$before['usuario'] && $after['poliza_seguro']===$before['poliza_seguro'],'race_preserves_rows');
    $attachment=$after['insurance_policy_attachment'][14]; $audit=$after['log_auditoria'][14];
    verify((int)$attachment['policy_id']===1 && (int)$attachment['actor_id']===1 && $attachment['payload']===$pdf && (int)$audit['id_usuario']===1 && (int)$audit['id_registro_afectado']===(int)$attachment['id'] && $audit['accion']==='Adjuntar evidencia' && $audit['tabla_afectada']==='insurance_policy_attachment' && json_decode($audit['detalle_cambio'],true)===['policy_id'=>1],'race_new_rows');
    rejected($db,fn()=>$model->store(1,1,'a.pdf',$pdf),OverflowException::class,'full_policy');
    $model=null; $exit=0;
} catch (Throwable $e) { fwrite(STDERR,'FAIL '.($e instanceof RuntimeException && preg_match('/^[a-z_]+$/D',$e->getMessage()) ? $e->getMessage() : 'exception')."\n"); }
finally {
    $model=null; $db=null;
    foreach ($workers as $worker) { $s=proc_get_status($worker); if ($s['running']) proc_terminate($worker); try { waitProcess($worker,microtime(true)+5); proc_close($worker); } catch (Throwable) { $safe=false; } }
    foreach ([$init,$server] as $process) if (is_resource($process)) { $s=proc_get_status($process); if ($s['running']) proc_terminate($process); try { if ($s['running']) waitProcess($process,microtime(true)+10); proc_close($process); } catch (Throwable) { $safe=false; } }
    if ($root!==null && is_dir($root)) { try { if (!$safe) throw new RuntimeException('process_still_running'); cleanupRoot($root,$token); echo "OWNED_CLEANUP yes\n"; } catch (Throwable) { fwrite(STDERR,"FAIL cleanup_residual\n"); $exit=1; } }
}
exit($exit);
