<?php
declare(strict_types=1);
foreach (['AnnualReportAI','Usuario','DirectorPolicy','ProtectedEvidence','ReportEvidence','LogAuditoria'] as $class) require dirname(__DIR__).'/models/'.$class.'.php';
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
function state(PDO $db): array { return [$db->query('SELECT * FROM report_evidence ORDER BY report_id,epoch,attachment_id')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM log_auditoria ORDER BY id_log')->fetchAll(PDO::FETCH_ASSOC)]; }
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
    foreach (['rol','usuario','personal_voluntario','poliza_seguro','log_auditoria','memoria_anual_ia','annual_report_reopenings'] as $table) {
        if (!preg_match('/CREATE TABLE \x60'.preg_quote($table,'/').'\x60 \(.*?\) ENGINE=InnoDB[^;]*;/s',$schema,$match)) throw new RuntimeException('schema');
        $db->exec($match[0]);
    }
    $db->exec("INSERT INTO rol (id_rol,nombre_rol,descripcion) VALUES (1,'SuperAdmin','test')");
    $db->exec("INSERT INTO usuario (id_usuario,id_rol,username,email,password_hash,activo) VALUES (1,1,'test','test@example.invalid','unused',1)");
    $db->exec("INSERT INTO personal_voluntario (id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,activo) VALUES (1,'1','test','test','0','Directora','unused',1)");
    $db->exec("INSERT INTO poliza_seguro (id_poliza,numero_poliza,compania_aseguradora,tipo_cobertura,fecha_vigencia_desde,fecha_vencimiento) VALUES (1,'test','test','Edilicio EBY','2025-01-01','2026-01-01')");
    $db->exec("INSERT INTO memoria_anual_ia (id_memoria,anio_ejercicio,prompt_metricas_anonimas,borrador_generado_ollama,estado_documento) VALUES (1,2025,'synthetic','synthetic','Borrador Preliminar')");
    foreach (['041_protected_evidence_attachments.sql','042_report_evidence.sql'] as $file) {
        $sql=(string)file_get_contents(dirname(__DIR__).'/database/migrations/'.$file);
        $sql=preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$sql); $statements=array_values(array_filter(array_map('trim',explode(';',$sql))));
        if (count($statements)!==(str_starts_with($file,'041')?3:1)) throw new RuntimeException('migration_shape');
        foreach ($statements as $statement) $db->exec($statement);
    }
    $source=new ProtectedEvidence($db); $pdf="%PDF-1.4\nsynthetic\n%%EOF";
    verify($source->store(1,1,'one.pdf',$pdf)===1 && $source->store(1,1,'two.pdf',$pdf)===2,'fixture_attachments');
    $model=new ReportEvidence($db); $initial=$model->snapshot(1,1);
    verify($initial['epoch']===0 && $initial['selected']===[],'initial_epoch');
    $model->save(1,1,[1],$initial['report_token'],$initial['selection_token']); $selected=$model->snapshot(1,1);
    verify($selected['selected']===[1] && $selected['selection_token']!==$initial['selection_token'],'initial_selection');
    foreach (["INSERT INTO report_evidence VALUES (999,0,1)","INSERT INTO report_evidence VALUES (1,0,999)"] as $sql) {
        $rejected=false; try { $db->exec($sql); } catch (PDOException $e) { $rejected=$e->getCode()==='23000'; } verify($rejected,'foreign_key');
    }
    // Synthetic approval state; this does not exercise an approval workflow.
    $db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial',declaracion_revision_humana=1,fecha_hora_aprobacion=NOW(),aprobado_por_directora=1 WHERE id_memoria=1");
    $approved=$model->snapshot(1,1); $before=state($db); $conflict=null;
    try { $model->save(1,1,[2],$approved['report_token'],$approved['selection_token']); } catch (DomainException $e) { $conflict=$e; }
    verify($conflict && $conflict->getMessage()==='El informe o la selección cambió.' && state($db)===$before,'approved_read_only');
    $annual=new AnnualReportAI($db); $annual->reopen(1,2025,1,true,'synthetic',AnnualReportAI::discardSnapshot($annual->getDocumentById(1)));
    $fresh=$model->snapshot(1,1); $history=$db->query('SELECT * FROM report_evidence WHERE epoch=0')->fetchAll(PDO::FETCH_ASSOC);
    verify($fresh['epoch']>0 && $fresh['selected']===[] && count($history)===1 && (int)$history[0]['attachment_id']===1,'reopen_preserves_history');
    $before=state($db); $conflict=null;
    try { $model->save(1,1,[2],$selected['report_token'],$selected['selection_token']); } catch (DomainException $e) { $conflict=$e; }
    verify($conflict && $conflict->getMessage()==='El informe o la selección cambió.' && state($db)===$before,'stale_epoch_rejected');
    for ($i=0;$i<2;$i++) $workers[]=launch([PHP_BINARY,dirname(__DIR__).'/tests/fixtures/report-evidence-mysql-worker.php',(string)$port,$root,(string)$serverId,(string)$i,$fresh['report_token'],$fresh['selection_token']],$root,'worker'.$i,$env);
    $deadline=microtime(true)+30;
    while (!is_file($root.'/ready0') || !is_file($root.'/ready1')) { foreach ($workers as $worker) if (!proc_get_status($worker)['running']) throw new RuntimeException('worker_start'); if (microtime(true)>$deadline) throw new RuntimeException('worker_ready_timeout'); usleep(20000); }
    if (file_put_contents($root.'/go','1')!==1) throw new RuntimeException('barrier');
    $codes=[]; foreach ($workers as $i=>$worker) { $codes[]=waitProcess($worker,microtime(true)+30); proc_close($worker); unset($workers[$i]); }
    sort($codes); verify($codes===[0,10],'race_exit_codes');
    $after=state($db); $current=$model->snapshot(1,1);
    verify(count($after[1])===count($before[1])+1 && count($current['selected'])===1 && in_array($current['selected'][0],[1,2],true) && $current['epoch']===$fresh['epoch'],'race_one_audit_selection');
    verify($db->query('SELECT * FROM report_evidence WHERE epoch=0')->fetchAll(PDO::FETCH_ASSOC)===$history && $model->snapshot(1,1)===$current,'race_history_and_stable_read');
    $audit=end($after[1]); verify($audit['accion']==='Seleccionar evidencia' && $audit['tabla_afectada']==='report_evidence' && (int)$audit['id_registro_afectado']===1 && json_decode($audit['detalle_cambio'],true)===['epoch'=>$fresh['epoch'],'count'=>1],'race_audit');
    // Synthetic approval after the race tests the public guard, not direct-SQL immutability.
    $db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial',declaracion_revision_humana=1,fecha_hora_aprobacion=NOW(),aprobado_por_directora=1 WHERE id_memoria=1");
    $approved=$model->snapshot(1,1); $before=state($db); $conflict=null;
    foreach ([$current,$approved] as $candidate) {
        $conflict=null; try { $model->save(1,1,[],$candidate['report_token'],$candidate['selection_token']); } catch (DomainException $e) { $conflict=$e; }
        verify($conflict && $conflict->getMessage()==='El informe o la selección cambió.' && state($db)===$before && $approved['selected']===$current['selected'],'approved_after_race');
    }
    $model=null; $exit=0;
} catch (Throwable $e) { fwrite(STDERR,'FAIL '.($e instanceof RuntimeException && preg_match('/^[a-z_]+$/D',$e->getMessage()) ? $e->getMessage() : 'exception')."\n"); }
finally {
    $model=null; $source=null; $db=null;
    foreach ($workers as $worker) { $s=proc_get_status($worker); if ($s['running']) proc_terminate($worker); try { waitProcess($worker,microtime(true)+5); proc_close($worker); } catch (Throwable) { $safe=false; } }
    foreach ([$init,$server] as $process) if (is_resource($process)) { $s=proc_get_status($process); if ($s['running']) proc_terminate($process); try { if ($s['running']) waitProcess($process,microtime(true)+10); proc_close($process); } catch (Throwable) { $safe=false; } }
    if ($root!==null && is_dir($root)) { try { if (!$safe) throw new RuntimeException('process_still_running'); cleanupRoot($root,$token); echo "OWNED_CLEANUP yes\n"; } catch (Throwable) { fwrite(STDERR,"FAIL cleanup_residual\n"); $exit=1; } }
}
exit($exit);
