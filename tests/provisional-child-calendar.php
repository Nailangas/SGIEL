<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/ProvisionalChildCalendar.php';
require_once __DIR__.'/../models/ChildActivityCalendar.php';
$plan=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-plan.json'),true,512,JSON_THROW_ON_ERROR);
$evidence=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-calendar.json'),true,512,JSON_THROW_ON_ERROR);
$checks=0;
function check(bool $value,string $message): void { global $checks; $checks++; if (!$value) throw new RuntimeException($message); }
$rows=ProvisionalChildCalendar::build($plan,$evidence);
check(count($rows)===636,'636 rows');
check($rows===ProvisionalChildCalendar::build($plan,$evidence),'deterministic');
$holidays=array_column($evidence['holidays'],'date');
$excluded=['2026-09-11','2026-09-21','2026-11-02','2026-11-09','2026-11-30'];
$seen=[];
foreach ($rows as $row) {
    $date=$row['date']; $activity=$row['activity']; $key=$date.'/'.$activity;
    check(!isset($seen[$key]),'unique '.$key); $seen[$key]=$row;
    check($date>='2026-09-01' && $date<='2027-03-31' && $row['provisional']===true && str_contains($row['label'],'PROVISIONAL'),'metadata '.$key);
    $day=(int)(new DateTimeImmutable($date))->format('N');
    $recess=$date>='2026-12-21' && $date<='2027-02-26';
    $status='closed'; $start=null; $end=null;
    if (in_array($date,['2026-12-07','2027-03-25'],true)) $status='pending';
    elseif (!in_array($date,$holidays,true) && !in_array($date,$excluded,true) && $day<=5) {
        if ($activity==='school' && !$recess) $status='pending';
        if ($recess && $activity==='daycare') { $status='open'; $start='08:00'; $end='12:00'; }
        if ($recess && $activity==='workshop' && in_array($day,[2,4],true)) { $status='open'; $start='09:00'; $end='11:00'; }
    }
    check($row['status']===$status && $row['start']===$start && $row['end']===$end,'schedule '.$key);
    if (in_array($date,$holidays,true)) check(str_contains($row['source'],'ley-27399'),'holiday source '.$key);
    if (in_array($date,$excluded,true)) check(str_contains($row['label'],'PROVISIONAL'),'unverified '.$key);
}
for ($d=new DateTimeImmutable('2026-09-01');$d<=new DateTimeImmutable('2027-03-31');$d=$d->modify('+1 day')) foreach (['school','daycare','workshop'] as $activity) check(isset($seen[$d->format('Y-m-d').'/'.$activity]),'coverage');
foreach (['plan','evidence','source'] as $invalid) {
    $p=$plan; $e=$evidence; if ($invalid==='plan') $p['period']['start']='2026-09-02'; elseif ($invalid==='source') $e['holidays'][0]['source']='untrusted'; else array_pop($e['holidays']);
    try { ProvisionalChildCalendar::build($p,$e); throw new RuntimeException('accepted '.$invalid); } catch (InvalidArgumentException $expected) { check(true,'invalid '.$invalid); }
}
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES(1,'Directora');
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,activo INTEGER); INSERT INTO usuario VALUES(1,1,'synthetic-admin',1);
CREATE TABLE child_activity_calendar(id INTEGER PRIMARY KEY AUTOINCREMENT,activity_date TEXT NOT NULL,activity TEXT NOT NULL,status TEXT NOT NULL,label TEXT NOT NULL,source TEXT NOT NULL,provisional INTEGER NOT NULL,start_time TEXT,end_time TEXT,revision INTEGER NOT NULL,created_by INTEGER NOT NULL,updated_by INTEGER NOT NULL,created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE(activity_date,activity));
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT,fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP)");
$model=new ChildActivityCalendar($db);
foreach ($rows as $row) $model->create(1,$row);
$before=$model->list('2026-09-01','2027-03-31'); $audit=new LogAuditoria($db);
check(count($before)===636 && $audit->history([],1,1)['total']===636,'public loaded and audit count');
foreach ($rows as $row) { try { $model->create(1,$row); throw new RuntimeException('duplicate accepted'); } catch (DomainException $e) { check($e->getMessage()==='already_exists','duplicate rejected'); } }
check($model->list('2026-09-01','2027-03-31')===$before && $audit->history([],1,1)['total']===636,'duplicate state unchanged');
echo "PASS $checks checks; 636 rows\n";
