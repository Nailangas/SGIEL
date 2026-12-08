<?php
declare(strict_types=1);
foreach (['AnnualReportAI','Usuario','DirectorPolicy','ProtectedEvidence','ReportAttachment','LogAuditoria'] as $class) require dirname(__DIR__).'/models/'.$class.'.php';
require dirname(__DIR__).'/lib/Seed/NativeMysqlFactory.php';
function verify(bool $ok,string $label):void { if (!$ok) throw new RuntimeException($label); echo "PASS $label\n"; }
function waitProcess($p,float $deadline):int { do { $s=proc_get_status($p); if (!$s['running']) return $s['exitcode']; usleep(50000); } while (microtime(true)<$deadline); throw new RuntimeException('process_timeout'); }
function launch(array $cmd,string $dir,string $name,array $env) { $p=proc_open($cmd,[['pipe','r'],['file',$dir.'/'.$name.'.out','w'],['file',$dir.'/'.$name.'.err','w']],$pipes,null,$env,['bypass_shell'=>true]); if (!is_resource($p)) throw new RuntimeException('spawn'); fclose($pipes[0]); return $p; }
function rows(PDO $db,string $table):array { return $db->query('SELECT * FROM '.$table.' ORDER BY 1,2')->fetchAll(PDO::FETCH_ASSOC); }
function counter(PDO $db,string $table):int { $db->exec('SET SESSION information_schema_stats_expiry=0'); $q=$db->prepare('SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'); $q->execute([$table]); return (int)$q->fetchColumn(); }
function cleanupRoot(string $root,string $token):void {
    if (is_link($root) || is_link($root.'/owner') || !is_file($root.'/owner') || !hash_equals($token,(string)file_get_contents($root.'/owner'))) throw new RuntimeException('cleanup_identity');
    $items=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) if ($item->isLink() || !str_starts_with((string)$item->getRealPath(),(string)realpath($root).DIRECTORY_SEPARATOR)) throw new RuntimeException('cleanup_guard');
    foreach ($items as $item) { if ($item->getPathname()===$root.DIRECTORY_SEPARATOR.'owner') continue; if (!($item->isDir()?rmdir($item->getPathname()):unlink($item->getPathname()))) throw new RuntimeException('cleanup_remove'); }
    if (!unlink($root.'/owner') || !rmdir($root)) throw new RuntimeException('cleanup_remove');
}
function race(string $mode,string $root,int $port,int $server,array $env,array $snapshot,array &$workers,array $ids=[]):array {
    $barrier=$root.'/'.$mode; if (!mkdir($barrier,0700)) throw new RuntimeException('barrier_create');
    for ($i=0;$i<2;$i++) $workers[]=launch([PHP_BINARY,dirname(__DIR__).'/tests/fixtures/report-attachment-mysql-worker.php',(string)$port,$root,(string)$server,(string)$i,$mode,$snapshot['report_token'],$snapshot['selection_token'],...array_map('strval',$ids)],$barrier,'worker'.$i,$env);
    $deadline=microtime(true)+10;
    while (!is_file($barrier.'/ready0') || !is_file($barrier.'/ready1')) { foreach ($workers as $worker) if (!proc_get_status($worker)['running']) throw new RuntimeException('worker_start'); if (microtime(true)>$deadline) throw new RuntimeException('worker_ready_timeout'); usleep(20000); }
    if (file_put_contents($barrier.'/go','1')!==1) throw new RuntimeException('barrier');
    $codes=[]; foreach ($workers as $i=>$worker) { $codes[]=waitProcess($worker,microtime(true)+10); proc_close($worker); unset($workers[$i]); } sort($codes); return $codes;
}
$root=null; $token=''; $server=null; $init=null; $workers=[]; $db=null; $safe=true; $pid=0; $exit=1;
try {
    if ($argc!==2 || $argv[1]!=='--mysqld='.NativeMysqlFactory::BINARY || PHP_OS_FAMILY!=='Windows' || !extension_loaded('pdo_mysql') || !is_file(NativeMysqlFactory::BINARY) || is_link(NativeMysqlFactory::BINARY)) throw new RuntimeException('prerequisite');
    $env=NativeMysqlFactory::environment(static fn($key)=>getenv($key)); $base=realpath(sys_get_temp_dir()); $repo=realpath(dirname(__DIR__));
    if (!$base || !$repo || str_starts_with(strtolower(str_replace('\\','/',$base).'/'),strtolower(str_replace('\\','/',$repo).'/'))) throw new RuntimeException('temp_location');
    $root=$base.DIRECTORY_SEPARATOR.'attachment-mysql-'.bin2hex(random_bytes(12)); $token=bin2hex(random_bytes(24));
    if (!mkdir($root,0700) || file_put_contents($root.'/owner',$token)!==strlen($token) || !mkdir($root.'/data',0700) || !mkdir($root.'/tmp',0700)) throw new RuntimeException('temp_create');
    $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if (!$socket) throw new RuntimeException('port'); $address=stream_socket_get_name($socket,false); $port=(int)substr($address,strrpos($address,':')+1); fclose($socket); if ($port<1024 || $port===3306) throw new RuntimeException('port'); $serverId=random_int(100000,2000000000);
    $init=launch(NativeMysqlFactory::command($root,['--initialize-insecure']),$root,'init',$env); $code=waitProcess($init,microtime(true)+60); proc_close($init); $init=null; if ($code!==0) throw new RuntimeException('initialize');
    $server=launch(NativeMysqlFactory::serverCommand($root,['--bind-address=127.0.0.1','--port='.$port,'--mysqlx=OFF','--server-id='.$serverId,'--pid-file='.$root.'/owned.pid','--log-error='.$root.'/server.log']),$root,'server',$env); $pid=proc_get_status($server)['pid']; $deadline=microtime(true)+60;
    do {
        $s=proc_get_status($server); if (!$s['running'] || $s['pid']!==$pid) throw new RuntimeException('server_exit');
        if (is_file($root.'/owned.pid') && !is_link($root.'/owned.pid') && (int)trim((string)file_get_contents($root.'/owned.pid'))===$pid) { try { $db=new PDO('mysql:host=127.0.0.1;port='.$port.';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>1,PDO::ATTR_EMULATE_PREPARES=>false]); break; } catch (PDOException) {} }
        usleep(50000);
    } while (microtime(true)<$deadline);
    if (!$db) throw new RuntimeException('server_timeout');
    NativeMysqlFactory::identity($db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC),$port,$root,$serverId);
    $db->exec('CREATE DATABASE evidence_fixture CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci'); $db->exec('USE evidence_fixture');
    $schema=(string)file_get_contents(dirname(__DIR__).'/database/schema.sql');
    foreach (['rol','usuario','personal_voluntario','log_auditoria','memoria_anual_ia','annual_report_reopenings'] as $table) { if (!preg_match('/CREATE TABLE \x60'.preg_quote($table,'/').'\x60 \(.*?\) ENGINE=InnoDB[^;]*;/s',$schema,$m)) throw new RuntimeException('schema'); $db->exec($m[0]); }
    $db->exec("INSERT INTO rol (id_rol,nombre_rol,descripcion) VALUES (1,'SuperAdmin','test')");
    $db->exec("INSERT INTO usuario (id_usuario,id_rol,username,email,password_hash,activo) VALUES (1,1,'test','test@example.invalid','unused',1),(2,1,'other','other@example.invalid','unused',1)");
    $db->exec("INSERT INTO personal_voluntario (id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,activo) VALUES (1,'1','test','test','0','Directora','unused',1)");
    $db->exec("INSERT INTO memoria_anual_ia (id_memoria,anio_ejercicio,prompt_metricas_anonimas,borrador_generado_ollama,estado_documento) VALUES (1,2025,'synthetic','synthetic','Borrador Preliminar')");
    foreach (['043_report_attachments.sql','044_report_attachment_selection.sql'] as $file) { $sql=(string)file_get_contents(dirname(__DIR__).'/database/migrations/'.$file); $sql=preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$sql); $statements=array_values(array_filter(array_map('trim',explode(';',$sql)))); if (count($statements)!==(str_starts_with($file,'043')?3:2)) throw new RuntimeException('migration_shape'); foreach ($statements as $statement) $db->exec($statement); }
    // Context reads policy selection even when no policy attachments exist.
    $db->exec('CREATE TABLE report_evidence (report_id int NOT NULL, epoch bigint NOT NULL, attachment_id int NOT NULL, PRIMARY KEY(report_id,epoch,attachment_id)) ENGINE=InnoDB');
    echo "PASS actual_migrations\n";
    $model=new ReportAttachment($db); $snapshot=$model->selectionSnapshot(1,1); verify($snapshot['epoch']===0 && $snapshot['selected']===[],'initial_snapshot');
    $pdf="%PDF-1.4\nsynthetic\n%%EOF";
    $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII=',true);
    $jpg=base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABAP/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPxB//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPxB//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxB//9k=',true);
    foreach ([['a.pdf',$pdf,'application/pdf'],['a.png',$png,'image/png'],['a.jpg',$jpg,'image/jpeg']] as [$name,$bytes,$mime]) { $id=$model->store(1,1,$name,$bytes,$snapshot['report_token']); $row=$model->get(1,1,$id); verify($row['payload']===$bytes && $row['mime']===$mime,'blob_'.$mime); }
    foreach (["UPDATE report_attachment SET payload='changed' WHERE id=1","DELETE FROM report_attachment WHERE id=1"] as $sql) { $before=rows($db,'report_attachment'); $rejected=false; try { $db->exec($sql); } catch (PDOException $e) { $rejected=$e->getCode()==='45000'; } verify($rejected && rows($db,'report_attachment')===$before,'immutable'); }
    $before=rows($db,'report_attachment'); $audit=rows($db,'log_auditoria'); $next=counter($db,'report_attachment'); $denied=false; try { $model->store(1,2,'a.pdf',$pdf,$snapshot['report_token']); } catch (UnexpectedValueException) { $denied=true; } verify($denied && rows($db,'report_attachment')===$before && rows($db,'log_auditoria')===$audit && counter($db,'report_attachment')===$next,'unauthorized_no_effect');
    for ($i=3;$i<9;$i++) $model->store(1,1,'same.pdf',$pdf,$snapshot['report_token']);
    $old=rows($db,'report_attachment'); $audit=rows($db,'log_auditoria'); $next=counter($db,'report_attachment'); $auditNext=counter($db,'log_auditoria');
    verify(race('store',$root,$port,$serverId,$env,$snapshot,$workers)===[0,10],'cap_race_exits');
    $after=rows($db,'report_attachment'); $raceAudit=rows($db,'log_auditoria'); $afterCounter=counter($db,'report_attachment'); $afterAuditCounter=counter($db,'log_auditoria');
    $ok=count($after)===10 && array_slice($after,0,9)===$old && count($raceAudit)===count($audit)+1 && $afterCounter===$next+1 && $afterAuditCounter===$auditNext+1;
    if (!$ok) fwrite(STDERR,'DIAG cap_race '.json_encode(['rows_before'=>count($old),'rows_expected'=>10,'rows_actual'=>count($after),'old_rows_preserved'=>array_slice($after,0,9)===$old,'audit_before'=>count($audit),'audit_expected'=>count($audit)+1,'audit_actual'=>count($raceAudit),'attachment_counter_before'=>$next,'attachment_counter_expected'=>$next+1,'attachment_counter_actual'=>$afterCounter,'audit_counter_before'=>$auditNext,'audit_counter_expected'=>$auditNext+1,'audit_counter_actual'=>$afterAuditCounter,'max_attachment_id_before'=>(int)end($old)['id'],'max_attachment_id_after'=>(int)end($after)['id'],'max_audit_id_before'=>(int)end($audit)['id_log'],'max_audit_id_after'=>(int)end($raceAudit)['id_log']],JSON_THROW_ON_ERROR)."\n");
    verify($ok,'cap_race_state_no_gap');
    $auditAfter=rows($db,'log_auditoria'); $entry=end($auditAfter); verify($entry['accion']==='Adjuntar evidencia' && $entry['tabla_afectada']==='report_attachment' && (int)$entry['id_registro_afectado']===(int)$after[9]['id'] && json_decode($entry['detalle_cambio'],true)===['report_id'=>1,'epoch'=>$snapshot['epoch']],'cap_race_audit');
    verify($model->get(1,1,(int)$after[9]['id'])['payload']===$pdf,'race_bytes');
    // Synthetic approved state, not an approval workflow test.
    $db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial',declaracion_revision_humana=1,fecha_hora_aprobacion=NOW(),aprobado_por_directora=1 WHERE id_memoria=1");
    $approved=$model->selectionSnapshot(1,1); $before=rows($db,'report_attachment'); $audit=rows($db,'log_auditoria'); $next=counter($db,'report_attachment'); $denied=false;
    try { $model->store(1,1,'a.pdf',$pdf,$approved['report_token']); } catch (DomainException $e) { $denied=$e->getMessage()==='El informe o la selección cambió.'; }
    verify($denied && rows($db,'report_attachment')===$before && rows($db,'log_auditoria')===$audit && counter($db,'report_attachment')===$next,'approved_read_only');
    $selectedBefore=rows($db,'report_attachment_selection'); $auditNext=counter($db,'log_auditoria'); $denied=false;
    try { $model->saveSelection(1,1,[1],$approved['report_token'],$approved['selection_token']); } catch (DomainException $e) { $denied=$e->getMessage()==='El informe o la selección cambió.'; }
    verify($denied && rows($db,'report_attachment_selection')===$selectedBefore && rows($db,'log_auditoria')===$audit && counter($db,'log_auditoria')===$auditNext,'approved_selection_no_effect');
    $annual=new AnnualReportAI($db); $annual->reopen(1,2025,1,true,'synthetic',AnnualReportAI::discardSnapshot($annual->getDocumentById(1))); $fresh=$model->selectionSnapshot(1,1);
    verify($fresh['epoch']>0 && $fresh['selected']===[] && $model->listMetadata(1,1)===[] && rows($db,'report_attachment')===$before,'reopen_preserves_old_epoch');
    $staleAudit=rows($db,'log_auditoria'); $staleSelection=rows($db,'report_attachment_selection'); $staleNext=counter($db,'report_attachment'); $staleAuditNext=counter($db,'log_auditoria'); $outcome='accepted';
    try { $model->store(1,1,'a.pdf',$pdf,$snapshot['report_token']); } catch (Throwable $e) { $outcome=$e instanceof DomainException ? ($e->getMessage()==='El informe o la selección cambió.' ? 'expected_domain' : 'other_domain') : 'unexpected_exception'; }
    $unchanged=rows($db,'report_attachment')===$before && rows($db,'log_auditoria')===$staleAudit && rows($db,'report_attachment_selection')===$staleSelection && counter($db,'report_attachment')===$staleNext && counter($db,'log_auditoria')===$staleAuditNext;
    if ($outcome!=='expected_domain' || !$unchanged) fwrite(STDERR,'DIAG stale_epoch '.json_encode(['expected'=>'expected_domain','actual'=>$outcome,'state_unchanged'=>$unchanged,'report_tokens_equal'=>hash_equals($snapshot['report_token'],$fresh['report_token']),'epoch_changed'=>$snapshot['epoch']!==$fresh['epoch']],JSON_THROW_ON_ERROR)."\n");
    verify($outcome==='expected_domain' && $unchanged,'stale_epoch');
    $ids=[]; foreach ([1,2] as $unused) $ids[]=$model->store(1,1,'new.pdf',$pdf,$fresh['report_token']);
    $fresh=$model->selectionSnapshot(1,1); $attachments=rows($db,'report_attachment'); $selectedBefore=rows($db,'report_attachment_selection'); $audit=rows($db,'log_auditoria'); $attachmentNext=counter($db,'report_attachment'); $auditNext=counter($db,'log_auditoria');
    foreach ([[1,$fresh['epoch'],1],[1,0,$ids[0]],[999,$fresh['epoch'],$ids[0]]] as $bad) {
        $rejected=false; try { $q=$db->prepare('INSERT INTO report_attachment_selection(report_id,epoch,attachment_id) VALUES(?,?,?)'); $q->execute($bad); } catch (PDOException $e) { $rejected=$e->getCode()==='23000'; }
        verify($rejected && rows($db,'report_attachment_selection')===$selectedBefore && rows($db,'report_attachment')===$attachments && rows($db,'log_auditoria')===$audit && counter($db,'report_attachment')===$attachmentNext && counter($db,'log_auditoria')===$auditNext,'composite_fk_rejected_no_effect');
    }
    verify(race('select',$root,$port,$serverId,$env,$fresh,$workers,$ids)===[0,10],'selection_race_exits');
    $current=$model->selectionSnapshot(1,1); $selection=rows($db,'report_attachment_selection'); $afterAudit=rows($db,'log_auditoria');
    verify(count($current['selected'])===1 && in_array($current['selected'][0],$ids,true) && $current['epoch']===$fresh['epoch'] && count($selection)===count($selectedBefore)+1 && count($afterAudit)===count($audit)+1 && counter($db,'log_auditoria')===$auditNext+1 && counter($db,'report_attachment')===$attachmentNext && rows($db,'report_attachment')===$attachments,'selection_race_state');
    $entry=end($afterAudit); verify($entry['accion']==='Seleccionar evidencia' && $entry['tabla_afectada']==='report_attachment_selection' && (int)$entry['id_registro_afectado']===1 && json_decode($entry['detalle_cambio'],true)===['epoch'=>$fresh['epoch'],'count'=>1],'selection_race_audit');
    $denied=false; try { $model->saveSelection(1,1,[$ids[0]],$fresh['report_token'],$fresh['selection_token']); } catch (DomainException $e) { $denied=$e->getMessage()==='El informe o la selección cambió.'; }
    verify($denied && rows($db,'report_attachment_selection')===$selection && rows($db,'log_auditoria')===$afterAudit && counter($db,'log_auditoria')===$auditNext+1,'stale_selection_no_effect');
    $exit=0;
} catch (Throwable $e) { fwrite(STDERR,'FAIL '.get_class($e).' '.$e->getMessage()."\n"); }
finally {
    $model=null; $db=null;
    foreach ($workers as $worker) { $s=proc_get_status($worker); if ($s['running']) proc_terminate($worker); try { if ($s['running']) waitProcess($worker,microtime(true)+5); proc_close($worker); } catch (Throwable) { $safe=false; } }
    if (is_resource($init)) { $s=proc_get_status($init); if ($s['running']) proc_terminate($init); try { if ($s['running']) waitProcess($init,microtime(true)+10); proc_close($init); } catch (Throwable) { $safe=false; } }
    if (is_resource($server)) { $s=proc_get_status($server); if ($s['running']) { if ($s['pid']!==$pid || !$root || is_link($root.'/owned.pid') || !is_file($root.'/owned.pid') || (int)trim((string)file_get_contents($root.'/owned.pid'))!==$pid) $safe=false; else { proc_terminate($server); try { waitProcess($server,microtime(true)+10); } catch (Throwable) { $safe=false; } } } if ($safe) proc_close($server); }
    if ($root!==null && is_dir($root)) { try { if (!$safe) throw new RuntimeException('process_identity_or_running'); cleanupRoot($root,$token); echo "OWNED_CLEANUP yes\n"; } catch (Throwable) { fwrite(STDERR,"FAIL cleanup_residual $root\n"); $exit=1; } }
}
exit($exit);
