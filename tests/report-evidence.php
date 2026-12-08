<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/AnnualReportAI.php';
require dirname(__DIR__).'/models/Usuario.php';
require dirname(__DIR__).'/models/DirectorPolicy.php';
require dirname(__DIR__).'/models/ProtectedEvidence.php';
require dirname(__DIR__).'/models/ReportEvidence.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("PRAGMA foreign_keys=ON;
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,estado_documento TEXT, texto_final_editado TEXT);
CREATE TABLE annual_report_reopenings(id INTEGER PRIMARY KEY,report_id INTEGER);
CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY);
CREATE TABLE insurance_policy_attachment(id INTEGER PRIMARY KEY,policy_id INTEGER REFERENCES poliza_seguro,filename TEXT,mime TEXT,created_at TEXT,payload BLOB);
CREATE TABLE report_evidence(report_id INTEGER REFERENCES memoria_anual_ia,epoch INTEGER NOT NULL,attachment_id INTEGER REFERENCES insurance_policy_attachment,PRIMARY KEY(report_id,epoch,attachment_id));
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Admin'); INSERT INTO usuario VALUES(1,1,1),(2,1,1),(3,2,1),(4,1,0),(5,2,1);
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1); INSERT INTO memoria_anual_ia VALUES(1,'Borrador Preliminar','draft'),(2,'Aprobado Oficial','approved');
INSERT INTO poliza_seguro VALUES(1); INSERT INTO insurance_policy_attachment VALUES(1,1,'synthetic.pdf','application/pdf','2026-01-01',X'01'),(2,1,'other.pdf','application/pdf','2026-01-01',X'02');");
function check(bool $ok,string $name):void { if(!$ok) throw new RuntimeException('FAIL '.$name); echo "PASS $name\n"; }
function state(PDO $db):array { return [$db->query('SELECT * FROM report_evidence ORDER BY report_id,epoch,attachment_id')->fetchAll(),$db->query('SELECT * FROM log_auditoria')->fetchAll(),$db->query('SELECT * FROM sqlite_sequence')->fetchAll()]; }
function rejected(PDO $db,callable $call,string $type):void { $before=state($db); $e=null; try {$call();} catch(Throwable $x){$e=$x;} check($e instanceof $type && state($db)===$before,'reject '.$type); }
$m=new ReportEvidence($db); $s=$m->snapshot(1,1);
check($s['epoch']===0 && $s['selected']===[],'initial epoch empty');
check($m->snapshot(1,2)['selected']===[],'active admin without director personnel');
foreach ([3,4,5,99] as $actor) rejected($db,fn()=>$m->snapshot(1,$actor),UnexpectedValueException::class);
rejected($db,fn()=>$m->snapshot(99,1),OutOfBoundsException::class);
foreach ([[1,1],['1','1'],[[]],[0],[-1],[999]] as $ids) rejected($db,fn()=>$m->save(1,1,$ids,$s['report_token'],$s['selection_token']),InvalidArgumentException::class);
$m->save(1,1,[2,1],$s['report_token'],$s['selection_token']); $next=$m->snapshot(1,1);
check($next['selected']===[1,2] && $next['selection_token']!==$s['selection_token'],'selection sorted and token changes');
rejected($db,fn()=>$m->save(1,1,[1],$s['report_token'],$s['selection_token']),DomainException::class);
$db->exec("UPDATE memoria_anual_ia SET texto_final_editado='changed' WHERE id_memoria=1");
rejected($db,fn()=>$m->save(1,1,[],$next['report_token'],$next['selection_token']),DomainException::class);
$db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial' WHERE id_memoria=1"); $approved=$m->snapshot(1,1);
rejected($db,fn()=>$m->save(1,1,[],$approved['report_token'],$approved['selection_token']),DomainException::class);
$db->exec("INSERT INTO annual_report_reopenings VALUES(5,1); UPDATE memoria_anual_ia SET estado_documento='Borrador Preliminar' WHERE id_memoria=1"); $reopened=$m->snapshot(1,1);
check($reopened['epoch']===5 && $reopened['selected']===[] && (int)$db->query('SELECT COUNT(*) FROM report_evidence WHERE epoch=0')->fetchColumn()===2,'reopen starts empty and preserves history');
$m->save(1,1,[1],$reopened['report_token'],$reopened['selection_token']);
check((int)$db->query('SELECT COUNT(*) FROM report_evidence WHERE epoch=0')->fetchColumn()===2,'historical references unchanged');
$a=$db->query('SELECT detalle_cambio FROM log_auditoria')->fetchAll(PDO::FETCH_COLUMN);
check(!str_contains(json_encode($a),'synthetic.pdf'),'audit excludes filenames');
$db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'fail'); END"); $fresh=$m->snapshot(1,1);
rejected($db,fn()=>$m->save(1,1,[],$fresh['report_token'],$fresh['selection_token']),PDOException::class);
