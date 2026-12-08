<?php
declare(strict_types=1);
// Explicit opt-in, before any filesystem or process side effects.
if (PHP_SAPI !== 'cli' || $argc !== 2 || $argv[1] !== '--mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe' || PHP_OS_FAMILY !== 'Windows' || !extension_loaded('pdo_mysql') || !is_file('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe') || is_link('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe')) {
    fwrite(STDERR, "FAIL prerequisite\n"); exit(1);
}
function check(bool $ok,string $label):void { if (!$ok) throw new RuntimeException($label); echo "PASS $label\n"; }
function state(PDO $db):array {
    $out=[]; foreach (['insurance_incident','report_incident_selection','log_auditoria','memoria_anual_ia','annual_report_reopenings'] as $table) $out[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
    $db->exec('SET SESSION information_schema_stats_expiry=0');
    $out['counters']=$db->query("SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('insurance_incident','log_auditoria','annual_report_reopenings') ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
    return $out;
}
function rejected(PDO $db,callable $action,string $class,string $message,string $label):void {
    $before=state($db); $caught=null; try { $action(); } catch (Throwable $e) { $caught=$e; }
    check($caught instanceof $class && $caught->getMessage()===$message && state($db)===$before,$label);
}
$root=null; $owner=bin2hex(random_bytes(24)); $exit=1;
try {
    $base=realpath(sys_get_temp_dir()); $repo=realpath(dirname(__DIR__));
    if (!$base || !$repo || str_starts_with(strtolower(str_replace('\\','/',$base).'/'),strtolower(str_replace('\\','/',$repo).'/'))) throw new RuntimeException('temp_location');
    $root=$base.DIRECTORY_SEPARATOR.'incident-mirror-'.bin2hex(random_bytes(12));
    if (!mkdir($root,0700) || file_put_contents($root.'/owner',$owner)!==strlen($owner)) throw new RuntimeException('mirror_create');
    foreach (['lib','lib/Seed','models','database','storage'] as $dir) if (!mkdir($root.'/'.$dir,0700)) throw new RuntimeException('mirror_directory');
    foreach (['lib/Seed/NativeMysqlFactory.php','lib/ReportEvidenceContext.php','lib/EvidenceUpload.php','models/AdminAccessPolicy.php','models/InsuranceIncident.php','models/ReportIncidentSelection.php','models/AnnualReportAI.php','models/ProtectedEvidence.php','models/LogAuditoria.php','database/schema.sql'] as $file) {
        $source=dirname(__DIR__).'/'.$file; if (is_link($source) || !is_file($source) || !copy($source,$root.'/'.$file) || hash_file('sha256',$source)!==hash_file('sha256',$root.'/'.$file)) throw new RuntimeException('mirror_copy');
    }
    require $root.'/lib/Seed/NativeMysqlFactory.php';
    foreach (['AnnualReportAI','ProtectedEvidence','InsuranceIncident','ReportIncidentSelection','LogAuditoria'] as $name) require $root.'/models/'.$name.'.php';
    NativeMysqlFactory::run(function(NativeMysqlFactory $factory):void {
        $db=$factory->connection();
        $db->exec("INSERT INTO rol(id_rol,nombre_rol,descripcion) VALUES(1,'SuperAdmin','synthetic'),(2,'Pedagogico','synthetic')");
        $db->exec("INSERT INTO usuario(id_usuario,id_rol,username,email,password_hash,activo) VALUES(1,1,'synthetic','synthetic@example.invalid','unused',1),(2,2,'restricted','restricted@example.invalid','unused',1)");
        $db->exec("INSERT INTO personal_voluntario(id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,activo) VALUES(1,'1','synthetic','synthetic','0','Directora','unused',1)");
        $db->exec("INSERT INTO memoria_anual_ia(id_memoria,anio_ejercicio,prompt_metricas_anonimas,borrador_generado_ollama,estado_documento) VALUES(1,2025,'synthetic','synthetic','Borrador Preliminar')");
        $db->exec("INSERT INTO poliza_seguro(id_poliza,numero_poliza,compania_aseguradora,tipo_cobertura,fecha_vigencia_desde,fecha_vencimiento) VALUES(1,'synthetic','synthetic','Responsabilidad Civil','2025-01-01','2025-12-31')");
        $incidents=new InsuranceIncident($db); $id=$incidents->create(1,['event_date'=>'2025-01-03','kind'=>'administrativo','title'=>'PRIVATE_TITLE','description'=>'PRIVATE_DESCRIPTION','claim_reference'=>'PRIVATE_REFERENCE'],1);
        check(count($incidents->list(1,1))===1,'incident_public_create_list');
        $m=new ReportIncidentSelection($db); $s=$m->snapshot(1,1); check($s['selected']===[] && count($m->available(1,1))===1,'initial_public_selection');
        rejected($db,fn()=>$m->save(1,2,[$id],$s['report_token'],$s['selection_token']),UnexpectedValueException::class,'Acceso denegado.','unauthorized_preserves_state');
        rejected($db,fn()=>$m->save(1,1,[$id,$id],$s['report_token'],$s['selection_token']),InvalidArgumentException::class,'Selección inválida.','invalid_preserves_state');
        $m->save(1,1,[$id],$s['report_token'],$s['selection_token']); $selected=$m->snapshot(1,1);
        check($selected['selected']===[$id] && $selected['selection_token']!==$s['selection_token'],'selection_persisted');
        $expected='Se registra una novedad administrativa vinculada a la póliza de Responsabilidad Civil con fecha 2025-01-03. No consta fecha de notificación. Su inclusión no acredita cobertura ni denuncia.';
        check(count($selected['items'])===1 && $selected['items'][0]['institutional_summary']===$expected && !str_contains(json_encode($selected['items']), 'PRIVATE_') && !str_contains(json_encode($db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)),'PRIVATE_'),'minimized_snapshot_audit');
        rejected($db,fn()=>$m->save(1,1,[],$s['report_token'],$s['selection_token']),DomainException::class,'El informe o la selección cambió.','stale_selection_preserves_state');
        $db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial',declaracion_revision_humana=1,fecha_hora_aprobacion=NOW(),aprobado_por_directora=1 WHERE id_memoria=1");
        $approved=$m->snapshot(1,1); check($approved['selected']===[$id],'approved_readable');
        rejected($db,fn()=>$m->save(1,1,[],$approved['report_token'],$approved['selection_token']),DomainException::class,'El informe o la selección cambió.','approved_preserves_state');
        $annual=new AnnualReportAI($db); $annual->reopen(1,2025,1,true,'synthetic',AnnualReportAI::discardSnapshot($annual->getDocumentById(1)));
        $fresh=$m->snapshot(1,1); check($fresh['epoch']>0 && $fresh['selected']===[] && $fresh['report_token']!==$selected['report_token'],'public_reopen_new_epoch');
        rejected($db,fn()=>$m->save(1,1,[$id],$selected['report_token'],$fresh['selection_token']),DomainException::class,'El informe o la selección cambió.','stale_report_preserves_state');
        $old=$db->query('SELECT incident_id,institutional_summary FROM report_incident_selection WHERE epoch=0')->fetchAll(PDO::FETCH_ASSOC);
        check(count($old)===1 && (int)$old[0]['incident_id']===$id && $old[0]['institutional_summary']===$expected,'old_epoch_preserved');
    });
    $exit=0;
} catch (Throwable $e) { fwrite(STDERR,'FAIL '.get_class($e).' '.$e->getMessage()."\n"); }
finally {
    if ($root!==null && is_dir($root)) {
        try {
            if (is_link($root) || is_link($root.'/owner') || !is_file($root.'/owner') || !hash_equals($owner,(string)file_get_contents($root.'/owner'))) throw new RuntimeException('mirror_identity');
            $items=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($items as $item) if ($item->isLink() || !str_starts_with((string)$item->getRealPath(),(string)realpath($root).DIRECTORY_SEPARATOR)) throw new RuntimeException('mirror_guard');
            // A remaining factory root could contain a live process; never remove it.
            if (count(scandir($root.'/storage'))!==2) throw new RuntimeException('native_residual');
            foreach ($items as $item) { if ($item->getPathname()===$root.DIRECTORY_SEPARATOR.'owner') continue; if (!($item->isDir()?rmdir($item->getPathname()):unlink($item->getPathname()))) throw new RuntimeException('mirror_remove'); }
            if (!unlink($root.'/owner') || !rmdir($root)) throw new RuntimeException('mirror_remove'); echo "MIRROR_CLEANUP yes\n";
        } catch (Throwable $e) { fwrite(STDERR,'FAIL mirror_residual '.$root.' '.$e->getMessage()."\n"); $exit=1; }
    }
}
exit($exit);
