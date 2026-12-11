<?php
declare(strict_types=1);
require_once __DIR__.'/../models/ChildActivityCalendar.php';
require_once __DIR__.'/../lib/Seed/ChildActivitySchedule.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES(1,'Directora');
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,activo INTEGER); INSERT INTO usuario VALUES(1,1,'synthetic-admin',1);
CREATE TABLE child_activity_calendar(id INTEGER PRIMARY KEY AUTOINCREMENT,activity_date TEXT NOT NULL,activity TEXT NOT NULL,status TEXT NOT NULL,label TEXT NOT NULL,source TEXT NOT NULL,provisional INTEGER NOT NULL,start_time TEXT,end_time TEXT,revision INTEGER NOT NULL,created_by INTEGER NOT NULL,updated_by INTEGER NOT NULL,created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE(activity_date,activity));
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT,fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE asistencia(id INTEGER PRIMARY KEY, marker TEXT); INSERT INTO asistencia VALUES(1,'unchanged')");
$model=new ChildActivityCalendar($db); $audit=new LogAuditoria($db); $checks=0;
function check(bool $ok,string $message): void { global $checks; ++$checks; if (!$ok) throw new RuntimeException($message); }
function snapshot(): array { global $model,$audit,$db; return [$model->list('2026-01-01','2027-12-31'),$audit->history([],1,100),$db->query('SELECT * FROM asistencia')->fetchAll(PDO::FETCH_ASSOC)]; }
$base=['date'=>'2026-12-21','activity'=>'school','status'=>'closed','label'=>'Synthetic','source'=>'fixture','provisional'=>true,'start'=>null,'end'=>null];
$model->create(1,$base);
$id=$model->create(1,array_replace($base,['activity'=>'daycare','status'=>'open','start'=>'08:00','end'=>'12:00']));
$model->create(1,array_replace($base,['activity'=>'workshop','status'=>'pending']));
$model->create(1,array_replace($base,['date'=>'2026-12-22','activity'=>'workshop','status'=>'open','start'=>'09:00','end'=>'11:00']));
$model->create(1,array_replace($base,['date'=>'2026-12-26','activity'=>'daycare']));
$model->create(1,array_replace($base,['date'=>'2027-03-01','status'=>'open','start'=>'10:00','end'=>'11:00']));
$rows=$model->list('2026-12-01','2027-03-31'); $before=snapshot();
$preview=ChildActivitySchedule::preview($rows,'2026-12-21','2026-12-22');
check($preview===[['date'=>'2026-12-21','activity'=>'daycare','start'=>'08:00','end'=>'12:00','provisional'=>true,'source'=>'fixture','source_id'=>$id,'source_revision'=>1],['date'=>'2026-12-22','activity'=>'workshop','start'=>'09:00','end'=>'11:00','provisional'=>true,'source'=>'fixture','source_id'=>4,'source_revision'=>1]],'open output and inclusive range');
check(ChildActivitySchedule::preview(array_reverse($rows),'2026-12-21','2026-12-22')===$preview,'stable order');
$mysqlRows=$rows; foreach ($mysqlRows as &$r) { if ($r['start_time'] !== null) { $r['start_time'].=':00'; $r['end_time'].=':00'; } } unset($r);
check(ChildActivitySchedule::preview($mysqlRows,'2026-12-21','2026-12-22')===$preview,'MySQL time representation');
check(ChildActivitySchedule::preview($rows,'2026-12-21','2026-12-22')===$preview,'repeat stable');
check(ChildActivitySchedule::preview($rows,'2026-12-26','2026-12-26')===[],'closed Saturday');
check(count(ChildActivitySchedule::preview($rows,'2027-03-01','2027-03-01'))===1,'school uses supplied time');
foreach ([[$rows,'2026-02-29','2026-12-22'],[$rows,'2026-12-22','2026-12-21'],[array_merge($rows,[$rows[0]]),'2026-12-21','2026-12-22'],[[array_replace($rows[0],['activity'=>'personnel'])],'2026-12-21','2026-12-22'],[[array_replace($rows[0],['status'=>'bad'])],'2026-12-21','2026-12-22'],[[array_replace($rows[0],['provisional'=>2])],'2026-12-21','2026-12-22'],[[array_replace($rows[0],['start_time'=>'99:00'])],'2026-12-21','2026-12-22']] as [$bad,$from,$to]) {
    try { ChildActivitySchedule::preview($bad,$from,$to); throw new RuntimeException('accepted invalid calendar'); } catch (InvalidArgumentException $e) { check($e->getMessage()==='invalid_calendar','invalid calendar error'); }
    check(snapshot()===$before,'rejection unchanged');
}
check(snapshot()===$before,'preview unchanged');
$model->update(1,$id,1,array_replace($base,['activity'=>'daycare','status'=>'open','start'=>'07:30','end'=>'12:00']));
$afterEdit=snapshot(); $updated=ChildActivitySchedule::preview($model->list('2026-12-01','2027-03-31'),'2026-12-21','2026-12-22');
check($updated[0]['start']==='07:30' && $updated[0]['source_revision']===2 && $preview[0]['start']==='08:00' && $preview[0]['source_revision']===1,'revision affects only new preview');
check(snapshot()===$afterEdit && $afterEdit[2]===$before[2],'preview and edit preserve attendance');
echo "PASS $checks checks\n";
