<?php
declare(strict_types=1);
require_once __DIR__.'/../models/ChildActivityCalendar.php';
require_once __DIR__.'/../models/LogAuditoria.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala');
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,activo INTEGER); INSERT INTO usuario VALUES(1,1,'synthetic-admin',1),(2,2,'synthetic-other',1),(3,1,'synthetic-inactive',0),(4,1,'naila.lesiw',1);
CREATE TABLE child_activity_calendar(id INTEGER PRIMARY KEY AUTOINCREMENT,activity_date TEXT NOT NULL,activity TEXT NOT NULL,status TEXT NOT NULL,label TEXT NOT NULL,source TEXT NOT NULL,provisional INTEGER NOT NULL,start_time TEXT,end_time TEXT,revision INTEGER NOT NULL,created_by INTEGER NOT NULL,updated_by INTEGER NOT NULL,created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE(activity_date,activity));
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT,fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP)");
$model = new ChildActivityCalendar($db); $audit = new LogAuditoria($db); $protected = (new Usuario($db))->byId(4); $checks = 0;
function check(bool $ok, string $label): void { global $checks; $checks++; if (!$ok) throw new RuntimeException('FAIL '.$label); }
function snapshot(): array { global $model,$audit; return [$model->list('2026-01-01','2028-12-31'),$audit->history([],1,100)]; }
function rejected(callable $f, string $message): void { $before=snapshot(); try {$f(); throw new RuntimeException('not rejected');} catch (DomainException|InvalidArgumentException $e) {check($e->getMessage()===$message,'error '.$message);} check(snapshot()===$before,'unchanged '.$message); }
$row=['date'=>'2026-12-21','activity'=>'daycare','status'=>'open','label'=>'Provisional daycare','source'=>'proposal','provisional'=>true,'start'=>'08:00','end'=>'12:00'];
foreach ([['date'=>'2027-02-29'],['activity'=>'personnel'],['status'=>'unknown'],['start'=>'24:00'],['start'=>'12:00'],['start'=>null],['source'=>''],['provisional'=>1]] as $bad) rejected(fn()=>$model->create(1,array_replace($row,$bad)),'invalid_input');
foreach ([0,2,3,999] as $actor) rejected(fn()=>$model->create($actor,$row),'forbidden');
$id=$model->create(1,$row); check($id===1,'create');
rejected(fn()=>$model->create(1,$row),'already_exists');
$model->create(1,array_replace($row,['date'=>'2028-02-29','activity'=>'school','status'=>'closed','start'=>null,'end'=>null]));
$model->create(1,array_replace($row,['activity'=>'workshop','status'=>'pending','start'=>null,'end'=>null]));
$model->update(1,$id,1,array_replace($row,['status'=>'closed','start'=>null,'end'=>null]));
rejected(fn()=>$model->update(1,$id,1,$row),'conflict');
rejected(fn()=>$model->update(2,$id,2,$row),'forbidden');
rejected(fn()=>$model->update(1,$id,2,array_replace($row,['activity'=>'workshop'])),'already_exists');
$rows=$model->list('2026-12-21','2026-12-21'); check(count($rows)===2 && (int)$rows[0]['revision']===2 && $rows[0]['status']==='closed','window and revision');
check($audit->history([],1,100)['total']===4,'audit create and update');
$db->beginTransaction(); rejected(fn()=>$model->create(1,array_replace($row,['date'=>'2026-12-22'])),'transaction_active'); check($db->inTransaction(),'caller transaction retained'); $db->rollBack();
$db->exec("CREATE TRIGGER audit_failure BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit failure'); END");
$before=snapshot(); try {$model->create(1,array_replace($row,['date'=>'2026-12-23'])); throw new RuntimeException('audit did not fail');} catch (PDOException $e) {check(str_contains($e->getMessage(),'audit failure'),'audit failure');} check(snapshot()===$before,'audit rollback');
try {$model->update(1,$id,2,$row); throw new RuntimeException('audit did not fail');} catch (PDOException $e) {check(str_contains($e->getMessage(),'audit failure'),'update audit failure');} check(snapshot()===$before,'update audit rollback');
check((new Usuario($db))->byId(4)===$protected,'protected synthetic user retained');
echo "PASS $checks checks\n";
