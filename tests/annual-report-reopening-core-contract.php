<?php
declare(strict_types=1);
// Synthetic in-memory database, public domain API; no bootstrap or network.
$root = dirname(__DIR__);
$child = ($argv[1] ?? '') === '--preserve-child';
require $child ? $argv[2] : "$root/models/AnnualReportAI.php";
foreach (['DirectorPolicy', 'Usuario', 'ParametroSistema', 'LogAuditoria'] as $name) require "$root/models/$name.php";
function fixture(bool $history = true): PDO {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, username TEXT);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
        CREATE TABLE memoria_anual_ia (id_memoria INTEGER PRIMARY KEY, anio_ejercicio INTEGER UNIQUE, prompt_metricas_anonimas TEXT, borrador_generado_ollama TEXT, texto_final_editado TEXT, estado_documento TEXT, declaracion_revision_humana INTEGER, aprobado_por_directora INTEGER, fecha_hora_aprobacion TEXT, ruta_memoria_pdf TEXT, fecha_hora_descarte TEXT, descartado_por_directora INTEGER, motivo_descarte TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
        INSERT INTO rol VALUES (1,'Directora'),(2,'Personal Pedagogico'),(3,'SuperAdmin');
        INSERT INTO usuario VALUES (1,1,1,'director'),(2,2,1,'aux'),(3,1,0,'inactive'),(4,3,1,'admin'),(5,1,1,'inactive_personnel');
        INSERT INTO personal_voluntario VALUES (1,1,'Directora',1),(2,2,'Auxiliar',1),(3,3,'Directora',1),(4,4,'Auxiliar',1),(5,5,'Directora',0);
        INSERT INTO memoria_anual_ia VALUES (7,2026,'prompt','generated','official one','Aprobado Oficial',1,1,'2026-01-01 12:00:00','old.pdf',NULL,NULL,NULL);
        CREATE TABLE parametro_sistema (id INTEGER, ia_modelo TEXT, ia_timeout_segundos INTEGER, tarifa_hora TEXT);
        INSERT INTO parametro_sistema VALUES (1,'fixture',1,NULL);
        CREATE TABLE matricula (id_infante INTEGER, ciclo_lectivo INTEGER);
        CREATE TABLE jornada (horas_trabajadas REAL, fecha TEXT, estado_jornada TEXT);
        CREATE TABLE orden_comedor (total_presentes INTEGER, raciones_especiales_alergia INTEGER, fecha TEXT)");
    if ($history) $db->exec("CREATE TABLE annual_report_reopenings (id INTEGER PRIMARY KEY AUTOINCREMENT, report_id INTEGER NOT NULL, year INTEGER NOT NULL, version INTEGER NOT NULL, report_json TEXT NOT NULL, reason TEXT NOT NULL, actor_id INTEGER NOT NULL, reopened_at TEXT NOT NULL, UNIQUE(year,version));
        CREATE TRIGGER history_no_update BEFORE UPDATE ON annual_report_reopenings BEGIN SELECT RAISE(ABORT,'immutable'); END;
        CREATE TRIGGER history_no_delete BEFORE DELETE ON annual_report_reopenings BEGIN SELECT RAISE(ABORT,'immutable'); END");
    return $db;
}
$checks = 0;
function check(bool $ok, string $label): void { global $checks; ++$checks; if (!$ok) throw new RuntimeException($label); }
function audit(PDO $db): array { return (new LogAuditoria($db))->history([], 1, 100); }
function state(AnnualReportAI $model, PDO $db): array { return [$model->getReport(2026), $model->listReopenings(2026), audit($db)]; }
function reject(callable $action, string $label): void { try { $action(); } catch (DomainException|InvalidArgumentException|PDOException $e) { return; } throw new RuntimeException($label); }
try {
    if ($child) {
        $results=[];
        foreach ([2026,2027] as $year) {
            $db=fixture();
            $db->exec("UPDATE memoria_anual_ia SET estado_documento='Borrador Preliminar'");
            $calls=[];
            $m=new AnnualReportAI($db, function($payload,$timeout) use (&$calls) { $calls[]=[$payload,$timeout]; return ['{"response":"synthetic draft"}','']; });
            ob_start();
            try { $value=$m->generateDraftWithOllama($year, null, 1); $outcome=['return'=>$value]; }
            catch (Throwable $e) { $outcome=['exception'=>get_class($e),'message'=>$e->getMessage()]; }
            $output=ob_get_clean();
            $a=audit($db); foreach ($a['rows'] as &$row) unset($row['fecha_hora']); unset($row);
            $results[]=[$outcome,$output,$calls,$m->getReport($year),$a];
        }
        echo json_encode($results, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE); exit(0);
    }
    if (($argv[1] ?? '') === '--preserve-only') {
        if (($argv[2] ?? '') !== '--baseline' || empty($argv[3])) throw new InvalidArgumentException('Expected --baseline path');
        $outputs=[];
        foreach ([$argv[3], "$root/models/AnnualReportAI.php"] as $path) {
            $proc=proc_open([PHP_BINARY,__FILE__,'--preserve-child',$path], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
            if (!is_resource($proc)) throw new RuntimeException('Unable to start differential child');
            $stdout=stream_get_contents($pipes[1]); $stderr=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit=proc_close($proc);
            if ($exit!==0 || $stderr!=='') throw new RuntimeException("Differential child exit $exit: $stderr");
            $outputs[]=json_decode($stdout,true,512,JSON_THROW_ON_ERROR);
        }
        check($outputs[0]===$outputs[1], 'baseline and candidate public output differ');
        foreach ($outputs[1] as $result) check(($result[0]['return'] ?? null)==='synthetic draft' && count($result[2])===1 && $result[4]['total']===1,'generation succeeded with one transport and audit');
        echo "OK: $checks checks; 2 differential generation cases.\n"; exit(0);
    }
    $db=fixture(); $model=new AnnualReportAI($db); $old=$model->getReport(2026); $token=AnnualReportAI::discardSnapshot($old);
    $model->reopen(7,2026,1,true,' revisión ', $token);
    $history=$model->listReopenings(2026); $saved=$model->getReopening(2026,1);
    check(count($history)===1 && $saved!==null && json_decode($saved['report_json'],true,512,JSON_THROW_ON_ERROR)===$old && $saved['reason']==='revisión' && (int)$saved['actor_id']===1 && !empty($saved['reopened_at']), 'official snapshot and metadata');
    $draft=$model->getReport(2026);
    check($draft['estado_documento']==='Borrador Preliminar' && $draft['texto_final_editado']==='official one' && $draft['aprobado_por_directora']===null && $draft['fecha_hora_aprobacion']===null && (int)$draft['declaracion_revision_humana']===0, 'draft retained, approval cleared');
    check(audit($db)['total']===1 && !str_contains(audit($db)['rows'][0]['detalle_cambio'],'official one'), 'sanitized audit');
    $before=state($model,$db); reject(fn()=>$model->reopen(7,2026,1,true,'again',$token),'repeat accepted'); check(state($model,$db)===$before,'repeat unchanged');
    $model->saveDraft(7,2026,'official two',AnnualReportAI::discardSnapshot($draft),1); $model->approve(2026,'official two',1,true); $second=$model->getReport(2026);
    $model->reopen(7,2026,1,true,'second',AnnualReportAI::discardSnapshot($second));
    check(count($model->listReopenings(2026))===2 && $model->getReopening(2026,1)===$saved && json_decode($model->getReopening(2026,2)['report_json'],true)===$second,'two distinct stable official versions');
    check($model->getReopening(2026,99)===null,'missing historical version');
    foreach ([2,3,4,5] as $actor) { $db=fixture(); $m=new AnnualReportAI($db); $before=state($m,$db); reject(fn()=>$m->reopen(7,2026,$actor,true,'reason',AnnualReportAI::discardSnapshot($m->getReport(2026))),'unauthorized actor'); check(state($m,$db)===$before,'actor rejection unchanged'); }
    foreach ([[false,'reason','valid'],[true,'  ','valid'],[true,str_repeat('a',256),'valid'],[true,'reason','stale']] as [$confirm,$reason,$snapshot]) { $db=fixture(); $m=new AnnualReportAI($db); $before=state($m,$db); $token=$snapshot==='valid'?AnnualReportAI::discardSnapshot($m->getReport(2026)):$snapshot; reject(fn()=>$m->reopen(7,2026,1,$confirm,$reason,$token),'invalid request accepted'); check(state($m,$db)===$before,'invalid rejection unchanged'); }
    foreach (['a',str_repeat('á',255)] as $reason) { $db=fixture(); $m=new AnnualReportAI($db); $m->reopen(7,2026,1,true,$reason,AnnualReportAI::discardSnapshot($m->getReport(2026))); check($m->getReopening(2026,1)['reason']===$reason,'accepted reason boundary'); }
    foreach (['',str_repeat('á',256),"\xFF"] as $reason) { $db=fixture(); $m=new AnnualReportAI($db); $before=state($m,$db); reject(fn()=>$m->reopen(7,2026,1,true,$reason,AnnualReportAI::discardSnapshot($m->getReport(2026))),'invalid boundary accepted'); check(state($m,$db)===$before,'invalid boundary unchanged'); }
    foreach (['texto_final_editado','fecha_hora_aprobacion'] as $column) { $db=fixture(); $m=new AnnualReportAI($db); $token=AnnualReportAI::discardSnapshot($m->getReport(2026)); $db->prepare("UPDATE memoria_anual_ia SET $column=? WHERE id_memoria=7")->execute(['changed']); $before=state($m,$db); reject(fn()=>$m->reopen(7,2026,1,true,'reason',$token),'stale official accepted'); check(state($m,$db)===$before,'stale official unchanged '.$column); }
    foreach (['history','audit','cas'] as $failure) { $db=fixture(); $m=new AnnualReportAI($db); $before=state($m,$db); $sql=match($failure) {'history'=>"CREATE TRIGGER fail BEFORE INSERT ON annual_report_reopenings BEGIN SELECT RAISE(ABORT,'fail'); END",'audit'=>"CREATE TRIGGER fail BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'fail'); END",default=>"CREATE TRIGGER fail BEFORE UPDATE ON memoria_anual_ia BEGIN SELECT RAISE(IGNORE); END"}; $db->exec($sql); reject(fn()=>$m->reopen(7,2026,1,true,'reason',AnnualReportAI::discardSnapshot($m->getReport(2026))),'failure accepted'); check(state($m,$db)===$before && !$db->inTransaction(),'atomic rollback '.$failure); }
    $db=fixture(false); $m=new AnnualReportAI($db); $before=[$m->getReport(2026),audit($db)]; reject(fn()=>$m->reopen(7,2026,1,true,'reason',AnnualReportAI::discardSnapshot($m->getReport(2026))),'missing table accepted'); check([$m->getReport(2026),audit($db)]===$before,'missing history rollback');
    $db=fixture(); $calls=0; $m=new AnnualReportAI($db,function() use (&$calls) { ++$calls; return ['{"response":"new"}','']; }); $before=state($m,$db);
    reject(fn()=>$m->generateDraftWithOllama(2026),'official generation accepted'); reject(fn()=>$m->approve(2026,'overwrite',1,true),'official approval accepted'); check($calls===0 && state($m,$db)===$before,'official protected before transport and approval');
    $db=fixture(); $db->exec("UPDATE memoria_anual_ia SET estado_documento='Borrador Preliminar'"); $m=null; $m=new AnnualReportAI($db,function() use (&$m) { $m->approve(2026,'concurrent official',1,true); return ['{"response":"must not persist"}','']; });
    reject(fn()=>$m->generateDraftWithOllama(2026),'inflight approval overwritten'); check($m->getReport(2026)['texto_final_editado']==='concurrent official' && $m->getReport(2026)['estado_documento']==='Aprobado Oficial' && audit($db)['total']===1,'inflight approval preserved');
    $db=fixture(); $db->exec("UPDATE memoria_anual_ia SET estado_documento='Borrador Preliminar'"); $m=null; $afterSave=null; $m=new AnnualReportAI($db,function() use (&$m,$db,&$afterSave) { $m->saveDraft(7,2026,'concurrent edit',AnnualReportAI::discardSnapshot($m->getReport(2026)),1); $afterSave=state($m,$db); return ['{"response":"must not persist"}','']; });
    reject(fn()=>$m->generateDraftWithOllama(2026),'inflight edit overwritten'); check($afterSave!==null && state($m,$db)===$afterSave && $m->getReport(2026)['texto_final_editado']==='concurrent edit','inflight edit and audit preserved');
    $db=fixture(); $m=new AnnualReportAI($db); $m->reopen(7,2026,1,true,'reason',AnnualReportAI::discardSnapshot($m->getReport(2026))); foreach (['UPDATE annual_report_reopenings SET reason=\'x\'','DELETE FROM annual_report_reopenings'] as $sql) { reject(fn()=>$db->exec($sql),'immutable trigger absent'); } check(count($m->listReopenings(2026))===1,'trigger leaves history');
    $m->discard(7,2026,1,'discard',AnnualReportAI::discardSnapshot($m->getReport(2026))); check($m->getReport(2026)['estado_documento']==='Descartado','draft discard preserved');
    $ddl=file_get_contents($root.'/database/migrations/032_annual_report_reopenings.sql'); check(str_contains($ddl,'BEFORE UPDATE') && str_contains($ddl,'BEFORE DELETE') && str_contains($ddl,'UNIQUE') && str_contains($ddl,'FOREIGN KEY'),'MySQL DDL structural checks only');
    echo "OK: $checks checks; synthetic SQLite core.\n";
} catch (Throwable $e) { fwrite(STDERR, get_class($e).': '.$e->getMessage()."\n"); exit(1); }
