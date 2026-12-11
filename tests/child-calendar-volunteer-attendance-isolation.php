<?php
declare(strict_types=1);
require_once __DIR__.'/../models/ChildActivityCalendar.php';
require_once __DIR__.'/../models/KioskAttendance.php';
require_once __DIR__.'/../models/AttendanceHistory.php';
require_once __DIR__.'/../models/WeeklyLiquidation.php';
require_once __DIR__.'/../lib/Seed/ChildActivitySchedule.php';

$checks=0;
function check(bool $ok, string $label): void {
    global $checks; $checks++;
    if (!$ok) throw new RuntimeException('FAIL '.$label);
}
function scenario(bool $closed): array {
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec(file_get_contents(__DIR__.'/kiosk-fixture.sql'));
    $db->exec("ALTER TABLE personal_voluntario ADD COLUMN valor_hora REAL DEFAULT 10;
        CREATE TABLE child_activity_calendar(id INTEGER PRIMARY KEY AUTOINCREMENT,activity_date TEXT NOT NULL,activity TEXT NOT NULL,status TEXT NOT NULL,label TEXT NOT NULL,source TEXT NOT NULL,provisional INTEGER NOT NULL,start_time TEXT,end_time TEXT,revision INTEGER NOT NULL,created_by INTEGER NOT NULL,updated_by INTEGER NOT NULL,created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE(activity_date,activity));
        CREATE TABLE liquidacion(id_liquidacion INTEGER PRIMARY KEY,id_voluntario INTEGER,fecha_desde TEXT,fecha_hasta TEXT,total_horas_liquidadas REAL,tarifa_hora_congelada REAL,monto_total REAL,fecha_emision TEXT);
        INSERT INTO usuario VALUES(2,2,'synthetic-admin','fixture',1),(10,3,'maintenance','fixture',1),(11,3,'auxiliary','fixture',1);
        INSERT INTO personal_voluntario(id_voluntario,id_usuario,funcion_operativa,activo,nombre,apellido,dni,pin_fichaje) VALUES(10,10,'Mantenimiento',1,'Marta','Prueba','10000010',''),(11,11,'Auxiliar',1,'Ana','Prueba','10000011','');
        INSERT INTO liquidacion VALUES(1,10,'2026-12-01','2026-12-07',2,10,20,'2026-12-08 12:00:00')");
    $calendar=new ChildActivityCalendar($db); $history=new AttendanceHistory($db);
    $audit=new LogAuditoria($db); $payments=new WeeklyLiquidation($db);
    $before=$payments->recentLiquidations();
    check(count($before)===1 && (int)$before[0]['id_liquidacion']===1,'public payment fixture visible');
    check($calendar->list('2026-12-25','2026-12-26')===[],'calendar initially empty');
    if ($closed) {
        foreach (['2026-12-25','2026-12-26'] as $date) {
            $calendar->create(2,['date'=>$date,'activity'=>'daycare','status'=>'closed','label'=>'Synthetic closure',
                'source'=>'test','provisional'=>true,'start'=>null,'end'=>null]);
        }
    }
    $calendarBefore=$calendar->list('2026-12-25','2026-12-26');
    check(count($calendarBefore)===($closed ? 2 : 0),'calendar list count');
    foreach ($calendarBefore as $row) check($row['status']==='closed','calendar closed');
    check(ChildActivitySchedule::preview($calendarBefore,'2026-12-25','2026-12-26')===[],'no child candidates');
    $results=[];
    foreach ([['2026-12-26',10,'Marta','Mantenimiento','Saturday'],['2026-12-25',11,'Ana','Auxiliar','Friday']] as [$date,$id,$name,$function,$weekday]) {
        check((new DateTimeImmutable($date))->format('l')===$weekday,'actual weekday '.$date);
        $in=(new KioskAttendance($db,fn()=>new DateTimeImmutable($date.' 08:00:00',new DateTimeZone('America/Argentina/Buenos_Aires'))))->recordVerifiedPunch($id);
        $out=(new KioskAttendance($db,fn()=>new DateTimeImmutable($date.' 12:30:00',new DateTimeZone('America/Argentina/Buenos_Aires'))))->recordVerifiedPunch($id);
        check($in===['tipo'=>'ENTRADA','nombre'=>'Prueba, '.$name,'hora'=>'08:00','mensaje'=>"¡Hola $name! Entrada registrada a las 08:00 hs."],'entry '.$date);
        check($out===['tipo'=>'SALIDA','nombre'=>'Prueba, '.$name,'hora'=>'12:30','horas_trabajadas'=>4.5,'mensaje'=>"¡Hasta luego $name! Salida registrada a las 12:30 hs. Horas computadas: 4.5 hs."],'exit '.$date);
        $staff=$history->staffOn($date);
        check(count($staff)===1 && $staff[0]['nombre']===$name && $staff[0]['apellido']==='Prueba' && $staff[0]['fecha']===$date && $staff[0]['hora_entrada']==='08:00:00' && $staff[0]['hora_salida']==='12:30:00' && $staff[0]['estado_jornada']==='Cerrada' && (float)$staff[0]['horas_trabajadas']===4.5,'public jornada '.$date);
        $results[$date]=[$in,$out,$staff];
    }
    check($calendar->list('2026-12-25','2026-12-26')===$calendarBefore,'calendar unchanged after punches');
    check($payments->recentLiquidations()===$before,'public payments unchanged');
    $events=$audit->history(['entidad'=>'jornada'],1,100);
    check($events['total']===4 && count($events['rows'])===4,'four actual attendance audit records');
    $byAction=[];
    foreach ($events['rows'] as $event) {
        $detail=json_decode($event['detalle_cambio'],true,512,JSON_THROW_ON_ERROR);
        $key=$detail['fecha'].'|'.$event['accion'];
        $byAction[$key]=[$event,$detail];
    }
    foreach ([['2026-12-26',10,'Marta'],['2026-12-25',11,'Ana']] as [$date,$id,$name]) {
        foreach (['Fichaje Entrada','Fichaje Salida'] as $action) {
            check(isset($byAction[$date.'|'.$action]),'audit action '.$date.' '.$action);
            [$event,$detail]=$byAction[$date.'|'.$action];
            $expected=['id_voluntario'=>$id,'colaborador'=>'Prueba, '.$name,'fecha'=>$date,'hora_entrada'=>'08:00:00'];
            if ($action==='Fichaje Salida') $expected+=['hora_salida'=>'12:30:00','horas_trabajadas'=>4.5];
            check((int)$event['id_usuario']===$id && $event['tabla_afectada']==='jornada' && (int)$event['id_registro_afectado']>0 && $detail===$expected,'audit detail '.$date.' '.$action);
        }
        check($byAction[$date.'|Fichaje Entrada'][0]['id_registro_afectado']===$byAction[$date.'|Fichaje Salida'][0]['id_registro_afectado'],'audit same jornada '.$date);
    }
    return $results;
}
try {
    $baseline=scenario(false); $closed=scenario(true);
    check($baseline===$closed,'baseline and closed calendar outcomes identical');
    foreach ($closed as $date=>$result) echo "$date {$result[0]['tipo']}/{$result[1]['tipo']} Cerrada 4.5 horas, 1 jornada\n";
    echo "PASS $checks checks\n";
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
