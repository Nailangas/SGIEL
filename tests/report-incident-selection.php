<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/AnnualReportAI.php';
require dirname(__DIR__).'/models/ProtectedEvidence.php';
require dirname(__DIR__).'/models/ReportIncidentSelection.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("PRAGMA foreign_keys=ON;
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,estado_documento TEXT,texto_final_editado TEXT);
CREATE TABLE annual_report_reopenings(id INTEGER PRIMARY KEY,report_id INTEGER);
CREATE TABLE insurance_policy_attachment(id INTEGER PRIMARY KEY,policy_id INTEGER);
CREATE TABLE report_evidence(report_id INTEGER,epoch INTEGER,attachment_id INTEGER);
CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY,tipo_cobertura TEXT);
CREATE TABLE insurance_incident(id INTEGER PRIMARY KEY,policy_id INTEGER,event_date TEXT,kind TEXT,title TEXT,description TEXT,claim_reference TEXT,notification_date TEXT);
CREATE TABLE report_incident_selection(report_id INTEGER REFERENCES memoria_anual_ia(id_memoria),epoch INTEGER,incident_id INTEGER REFERENCES insurance_incident(id),selection_order INTEGER,institutional_summary TEXT NOT NULL,PRIMARY KEY(report_id,epoch,incident_id),UNIQUE(report_id,epoch,selection_order));
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Admin'),(3,'Pedagogico');
INSERT INTO usuario VALUES(1,1,1),(2,1,1),(3,2,1),(4,3,1),(5,1,0);
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1);
INSERT INTO memoria_anual_ia VALUES(1,'Borrador Preliminar','draft');
INSERT INTO poliza_seguro VALUES(1,'Responsabilidad Civil'),(2,'Edilicio EBY');
INSERT INTO insurance_incident VALUES(1,1,'2025-01-03','administrativo','Ana Perez','Ana Perez','Ana Perez',NULL),(2,2,'2025-02-04','incidente','Juan Lopez','Juan Lopez','Juan Lopez','2025-02-05');");
function check(bool $ok,string $label):void { if(!$ok) throw new RuntimeException('FAIL '.$label); echo "PASS $label\n"; }
function state(PDO $db):array { return array_map(fn($t)=>$db->query("SELECT * FROM $t")->fetchAll(PDO::FETCH_ASSOC),['report_incident_selection','log_auditoria','sqlite_sequence']); }
function reject(PDO $db,callable $f,string $class):void { $before=state($db); $e=null; try {$f();}catch(Throwable $x){$e=$x;} check($e instanceof $class && state($db)===$before,'reject '.$class); }
$m=new ReportIncidentSelection($db);
$s=$m->snapshot(1,1); check($s['selected']===[],'initial selection');
check(count($m->available(1,2))===2,'both admins can list');
foreach([3,4,5,99] as $actor) reject($db,fn()=>$m->snapshot(1,$actor),UnexpectedValueException::class);
$m->save(1,2,[2,1],$s['report_token'],$s['selection_token']);
$n=$m->snapshot(1,1); check($n['selected']===[1,2] && $n['selection_token']!==$s['selection_token'],'sorted selection and changed token');
$rows=$db->query('SELECT * FROM report_incident_selection ORDER BY selection_order')->fetchAll(PDO::FETCH_ASSOC);
$text=json_encode($rows,JSON_THROW_ON_ERROR); check(!str_contains($text,'Ana') && !str_contains($text,'Juan') && $rows[0]['institutional_summary']==='Se registra una novedad administrativa vinculada a la póliza de Responsabilidad Civil con fecha 2025-01-03. No consta fecha de notificación. Su inclusión no acredita cobertura ni denuncia.' && $rows[1]['institutional_summary']==='Se registra una novedad de incidente vinculada a la póliza de Edilicio EBY con fecha 2025-02-04. Consta fecha de notificación. Su inclusión no acredita cobertura ni denuncia.','safe exact institutional snapshots');
$audit=json_encode($db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)); check(!str_contains($audit,'Ana') && !str_contains($audit,'Juan') && !str_contains($audit,'novedad'),'audit excludes private data and summary');
foreach([3,4,5,99] as $actor) reject($db,fn()=>$m->save(1,$actor,[],$n['report_token'],$n['selection_token']),UnexpectedValueException::class);
reject($db,fn()=>$m->save(1,1,[1],$s['report_token'],$s['selection_token']),DomainException::class);
reject($db,fn()=>$m->save(1,1,[1],'stale',$n['selection_token']),DomainException::class);
foreach ([[1,1],[999],['0'],[[]]] as $bad) reject($db,fn()=>$m->save(1,1,$bad,$n['report_token'],$n['selection_token']),InvalidArgumentException::class);
$db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial' WHERE id_memoria=1");
$a=$m->snapshot(1,1); check($a['selected']===[1,2],'approved readable'); reject($db,fn()=>$m->save(1,1,[],$a['report_token'],$a['selection_token']),DomainException::class);
$db->exec("UPDATE memoria_anual_ia SET estado_documento='Borrador Preliminar' WHERE id_memoria=1"); $beforeReport=$db->query('SELECT * FROM memoria_anual_ia')->fetch(PDO::FETCH_ASSOC);
$db->exec("INSERT INTO annual_report_reopenings VALUES(5,1)"); check($beforeReport===$db->query('SELECT * FROM memoria_anual_ia')->fetch(PDO::FETCH_ASSOC),'reopening keeps identical report row');
$r=$m->snapshot(1,1); check($r['selected']===[] && $r['report_token']!==$s['report_token'],'reopened empty epoch');
reject($db,fn()=>$m->save(1,1,[1],$s['report_token'],$r['selection_token']),DomainException::class);
$db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'injected'); END");
reject($db,fn()=>$m->save(1,1,[1],$r['report_token'],$r['selection_token']),PDOException::class);
check(count($db->query('SELECT * FROM report_incident_selection')->fetchAll())===2,'old epoch preserved and audit rollback');
