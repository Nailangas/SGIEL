<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/InsuranceIncident.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("PRAGMA foreign_keys=ON; CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Admin'); INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,3,1),(4,1,0),(5,2,0); CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY); INSERT INTO poliza_seguro VALUES(1),(2); CREATE TABLE insurance_incident(id INTEGER PRIMARY KEY AUTOINCREMENT,policy_id INTEGER NOT NULL REFERENCES poliza_seguro,actor_id INTEGER NOT NULL REFERENCES usuario,event_date TEXT NOT NULL,known_date TEXT,kind TEXT NOT NULL,title TEXT NOT NULL,description TEXT NOT NULL,status TEXT NOT NULL DEFAULT 'Registrada',claim_reference TEXT,notification_date TEXT); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);");
function ok(bool $v,string $name): void { if(!$v) throw new RuntimeException('FAIL '.$name); echo "PASS $name\n"; }
function snapshot(PDO $db): array { $s=[]; foreach(['rol','usuario','poliza_seguro','insurance_incident','log_auditoria','sqlite_sequence'] as $t) $s[$t]=$db->query('SELECT * FROM '.$t)->fetchAll(PDO::FETCH_ASSOC); return $s; }
function reject(PDO $db,callable $fn,string $class): void { $before=snapshot($db); $e=null; try{$fn();}catch(Throwable $x){$e=$x;} ok($e instanceof $class && snapshot($db)===$before && !$db->inTransaction(),'reject '. $class); }
$m=new InsuranceIncident($db);
$d=['event_date'=>'2024-02-29','kind'=>'incidente','title'=>'<script>','description'=>"Hecho ' OR 1=1 --"];
ok($m->create(1,$d,1)===1,'create superadmin');
$d['kind']='administrativo'; $d['known_date']='2024-03-01'; $d['claim_reference']='EXT-1'; $d['notification_date']='2024-03-02';
ok($m->create(1,$d,2)===2,'create directora');
$d['event_date']='2024-01-01'; $d['kind']='reclamo'; ok($m->create(2,$d,1)===3,'create claim');
$rows=$m->list(1,1); ok(array_column($rows,'id')===[1,2] && $rows[0]['title']==='<script>' && $rows[0]['description']==="Hecho ' OR 1=1 --" && $rows[0]['status']==='Registrada' && $rows[0]['notification_date']===null && $rows[0]['claim_reference']===null && $rows[1]['known_date']==='2024-03-01','list scoped stable and exact fields');
ok(array_column($m->list(2,2),'id')===[3],'directora list');
$a=$db->query('SELECT * FROM log_auditoria ORDER BY id_log')->fetchAll(PDO::FETCH_ASSOC); ok(count($a)===3 && $a[0]['detalle_cambio']==='{"policy_id":1,"kind":"incidente"}' && $a[0]['id_registro_afectado']===1 && $a[1]['id_usuario']===2,'minimal audit');
foreach([3,4,5,999] as $actor){ reject($db,fn()=>$m->create(1,$d,$actor),UnexpectedValueException::class); reject($db,fn()=>$m->list(1,$actor),UnexpectedValueException::class); }
reject($db,fn()=>$m->create(99,$d,1),OutOfBoundsException::class); reject($db,fn()=>$m->list(99,1),OutOfBoundsException::class);
foreach([['event_date','2023-02-29'],['known_date','2024-13-01'],['notification_date','2024-04-31'],['kind',"incidente' OR 1=1 --"],['title',''],['description',[]],['claim_reference',false],['title',str_repeat('x',151)],['description',str_repeat('x',4001)],['claim_reference',str_repeat('x',101)]] as [$field,$value]){ $bad=$d; $bad[$field]=$value; reject($db,fn()=>$m->create(1,$bad,1),InvalidArgumentException::class); }
$max=$d; $max['title']=str_repeat('x',150); $max['description']=str_repeat('y',4000); $max['claim_reference']=str_repeat('z',100); ok($m->create(1,$max,1)===4,'exact length limits');
$db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit failed'); END"); reject($db,fn()=>$m->create(1,$d,1),PDOException::class);
