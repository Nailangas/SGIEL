<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/AnnualReportAI.php';
require dirname(__DIR__).'/models/Usuario.php';
require dirname(__DIR__).'/models/DirectorPolicy.php';
require dirname(__DIR__).'/models/ProtectedEvidence.php';
require dirname(__DIR__).'/models/ReportEvidence.php';
require dirname(__DIR__).'/models/ReportAttachment.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("PRAGMA foreign_keys=ON;
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,estado_documento TEXT,texto_final_editado TEXT);
CREATE TABLE annual_report_reopenings(id INTEGER PRIMARY KEY,report_id INTEGER);
CREATE TABLE insurance_policy_attachment(id INTEGER PRIMARY KEY,policy_id INTEGER);
CREATE TABLE report_evidence(report_id INTEGER,epoch INTEGER,attachment_id INTEGER);
CREATE TABLE report_attachment(id INTEGER PRIMARY KEY AUTOINCREMENT,report_id INTEGER REFERENCES memoria_anual_ia,epoch INTEGER,actor_id INTEGER REFERENCES usuario,filename TEXT,mime TEXT,payload BLOB,created_at TEXT);
CREATE TABLE report_attachment_selection(report_id INTEGER,epoch INTEGER,attachment_id INTEGER,PRIMARY KEY(report_id,epoch,attachment_id),FOREIGN KEY(report_id,epoch,attachment_id) REFERENCES report_attachment(report_id,epoch,id));
CREATE UNIQUE INDEX attachment_identity ON report_attachment(report_id,epoch,id);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
CREATE TRIGGER immutable_update BEFORE UPDATE ON report_attachment BEGIN SELECT RAISE(ABORT,'immutable'); END;
CREATE TRIGGER immutable_delete BEFORE DELETE ON report_attachment BEGIN SELECT RAISE(ABORT,'immutable'); END;
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Admin'); INSERT INTO usuario VALUES(1,1,1),(2,1,1),(3,2,1); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1);
INSERT INTO memoria_anual_ia VALUES(1,'Borrador Preliminar','draft'),(2,'Aprobado Oficial','approved'),(3,'Borrador Preliminar','other');");
function check(bool $ok,string $name):void { if(!$ok) throw new RuntimeException('FAIL '.$name); echo "PASS $name\n"; }
function state(PDO $db):array { return array_map(fn($t)=>$db->query("SELECT * FROM $t")->fetchAll(PDO::FETCH_ASSOC),['report_attachment','report_attachment_selection','report_evidence','log_auditoria','sqlite_sequence']); }
function reject(PDO $db,callable $f,string $class):void { $before=state($db); $e=null; try {$f();} catch(Throwable $x) {$e=$x;} check($e instanceof $class && state($db)===$before,'reject '.$class); }
$m=new ReportAttachment($db); check($m->listMetadata(1,2)===[],'active admin without director personnel'); $s=(new ReportEvidence($db))->snapshot(1,1); $pdf="%PDF-1.4\nSynthetic evidence\n%%EOF";
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII=',true);
$jpg=base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABAP/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPxB//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPxB//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxB//9k=',true);
// Header-only fixtures exercise metadata boundaries, not complete image decoding.
function imageDimensions(string $bytes,int $w,int $h,bool $png):string {
    if ($png) {
        $bytes=substr_replace($bytes,pack('NN',$w,$h),16,8);
        return substr_replace($bytes,pack('N',crc32(substr($bytes,12,17))),29,4);
    }
    $pos=strpos($bytes,"\xff\xc0");
    if ($pos===false) throw new RuntimeException('Missing JPEG SOF');
    return substr_replace($bytes,pack('nn',$h,$w),$pos+5,4);
}
foreach ([[$png,true,'png'],[$jpg,false,'jpg']] as [$fixture,$isPng,$ext]) {
    foreach ([[12000,1],[1,12000],[8000,8000]] as [$w,$h]) {
        check(EvidenceUpload::validate('x.'.$ext,imageDimensions($fixture,$w,$h,$isPng))==='image/'.($isPng?'png':'jpeg'),"report helper boundary $ext $w x $h");
    }
    foreach ([[12001,1],[1,12001],[7262,8813],[8001,8000]] as [$w,$h]) {
        $before=state($db); $error=null;
        try { $m->store(1,1,'large.'.$ext,imageDimensions($fixture,$w,$h,$isPng),$s['report_token']); } catch (Throwable $e) { $error=$e; }
        check($error instanceof InvalidArgumentException && $error->getMessage()==='La imagen supera el límite de 12000 píxeles por lado o 64000000 píxeles.' && state($db)===$before && !$db->inTransaction(),"report image limit $ext $w x $h leaves state unchanged");
    }
}
foreach ([3,99] as $actor) reject($db,fn()=>$m->store(1,$actor,'a.pdf',$pdf,$s['report_token']),UnexpectedValueException::class);
reject($db,fn()=>$m->store(99,1,'a.pdf',$pdf,$s['report_token']),OutOfBoundsException::class);
reject($db,fn()=>$m->store(2,1,'a.pdf',$pdf,$s['report_token']),DomainException::class);
reject($db,fn()=>$m->store(1,1,'a.pdf',$pdf,'stale'),DomainException::class);
foreach ([['a.pdf',''],['a.pdf',str_repeat('x',5242881)],['a.jpg',$pdf]] as [$name,$bytes]) reject($db,fn()=>$m->store(1,1,$name,$bytes,$s['report_token']),InvalidArgumentException::class);
foreach ([['a.pdf',$pdf,'application/pdf'],['a.png',$png,'image/png'],['a.jpg',$jpg,'image/jpeg']] as [$name,$bytes,$mime]) { $id=$m->store(1,1,$name,$bytes,$s['report_token']); $row=$m->get(1,1,$id); check($row['payload']===$bytes && $row['mime']===$mime && $row['filename']===$name,'roundtrip '.$mime); }
check(count($m->listMetadata(1,1))===3 && !array_key_exists('payload',$m->listMetadata(1,1)[0]),'metadata excludes payload');
$selection=$m->selectionSnapshot(1,1); check($selection['selected']===[],'direct selection initially empty');
$m->saveSelection(1,1,[2,1],$selection['report_token'],$selection['selection_token']);
$current=$m->selectionSnapshot(1,1); check($current['selected']===[1,2] && $current['selection_token']!==$selection['selection_token'],'selection sorted and token changes');
reject($db,fn()=>$m->saveSelection(1,1,[1],$selection['report_token'],$selection['selection_token']),DomainException::class);
foreach ([[1,1],[999],['bad'],[[]]] as $bad) reject($db,fn()=>$m->saveSelection(1,1,$bad,$current['report_token'],$current['selection_token']),InvalidArgumentException::class);
reject($db,fn()=>$m->saveSelection(1,3,[],$current['report_token'],$current['selection_token']),UnexpectedValueException::class);
$db->beginTransaction(); reject($db,fn()=>$m->saveSelection(1,1,[],$current['report_token'],$current['selection_token']),LogicException::class); $db->rollBack();
$m->saveSelection(1,1,[],$current['report_token'],$current['selection_token']); check($m->selectionSnapshot(1,1)['selected']===[],'explicitly clear selection');
reject($db,fn()=>$m->get(3,1,1),OutOfBoundsException::class);
foreach (['UPDATE report_attachment SET filename=\'x\' WHERE id=1','DELETE FROM report_attachment WHERE id=1'] as $sql) reject($db,fn()=>$db->exec($sql),PDOException::class);
for($i=3;$i<10;$i++) $m->store(1,1,'a.pdf',$pdf,$s['report_token']);
reject($db,fn()=>$m->store(1,1,'a.pdf',$pdf,$s['report_token']),OverflowException::class);
$audit=json_encode($db->query('SELECT * FROM log_auditoria')->fetchAll()); check(!str_contains($audit,'a.pdf') && !str_contains($audit,'Synthetic evidence'),'audit excludes filename and payload');
foreach ([3,99] as $actor) { reject($db,fn()=>$m->get(1,$actor,1),UnexpectedValueException::class); reject($db,fn()=>$m->listMetadata(1,$actor),UnexpectedValueException::class); }
$db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial' WHERE id_memoria=1"); check($m->get(1,1,1)['payload']===$pdf && count($m->listMetadata(1,1))===10,'approved report readable');
$db->exec("UPDATE memoria_anual_ia SET estado_documento='Borrador Preliminar' WHERE id_memoria=1");
$other=(new ReportEvidence($db))->snapshot(3,1); $boundary=$pdf.str_repeat(' ',5242880-strlen($pdf)); $boundaryId=$m->store(3,1,'boundary.pdf',$boundary,$other['report_token']); check($m->get(3,1,$boundaryId)['payload']===$boundary,'5 MiB accepted');
$beforeRow=$db->query('SELECT * FROM memoria_anual_ia WHERE id_memoria=1')->fetch(PDO::FETCH_ASSOC);
$oldPolicy=(new ReportEvidence($db))->snapshot(1,1); $oldDirect=$m->selectionSnapshot(1,1);
$db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial' WHERE id_memoria=1; INSERT INTO annual_report_reopenings VALUES(5,1); UPDATE memoria_anual_ia SET estado_documento='Borrador Preliminar' WHERE id_memoria=1"); $s=(new ReportEvidence($db))->snapshot(1,1);
check($beforeRow===$db->query('SELECT * FROM memoria_anual_ia WHERE id_memoria=1')->fetch(PDO::FETCH_ASSOC) && $oldPolicy['epoch']!==$s['epoch'] && $oldPolicy['report_token']!==$s['report_token'],'same report row reopen changes token');
reject($db,fn()=>$m->store(1,1,'a.pdf',$pdf,$oldPolicy['report_token']),DomainException::class);
reject($db,fn()=>(new ReportEvidence($db))->save(1,1,[],$oldPolicy['report_token'],$s['selection_token']),DomainException::class);
$newDirect=$m->selectionSnapshot(1,1);
reject($db,fn()=>$m->saveSelection(1,1,[],$oldDirect['report_token'],$newDirect['selection_token']),DomainException::class);
check($m->listMetadata(1,1)===[],'new epoch empty'); reject($db,fn()=>$m->get(1,1,1),OutOfBoundsException::class);
$empty=$m->selectionSnapshot(1,1); check($empty['selected']===[],'new epoch selection empty');
reject($db,fn()=>$m->saveSelection(1,1,[1],$empty['report_token'],$empty['selection_token']),InvalidArgumentException::class);
reject($db,fn()=>$m->saveSelection(1,1,[$boundaryId],$empty['report_token'],$empty['selection_token']),InvalidArgumentException::class);
$db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'injected'); END");
reject($db,fn()=>$m->store(1,1,'a.pdf',$pdf,$s['report_token']),PDOException::class);
