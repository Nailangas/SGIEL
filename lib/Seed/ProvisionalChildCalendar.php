<?php
declare(strict_types=1);
require_once __DIR__.'/GardenPeriodCalendar.php';

/** Offline child-only manifest; neither an installer nor an attendance generator. */
final class ProvisionalChildCalendar
{
    public static function build(array $plan, array $holidayEvidence): array
    {
        $calendar=GardenPeriodCalendar::plan($plan,$holidayEvidence);
        $expected=['2026-10-12','2026-11-23','2026-12-08','2026-12-25','2027-01-01','2027-02-08','2027-02-09','2027-03-24','2027-03-26'];
        $dates=array_column($holidayEvidence['holidays'],'date'); sort($dates);
        if ($dates!==$expected) throw new InvalidArgumentException('invalid_calendar_evidence');
        foreach ($holidayEvidence['holidays'] as $holiday) {
            if ($holiday['source']!=='https://www.argentina.gob.ar/normativa/nacional/ley-27399-281835/texto') throw new InvalidArgumentException('invalid_calendar_evidence');
        }
        $excluded=['2026-09-11','2026-09-21','2026-11-02','2026-11-09','2026-11-30'];
        $rows=[];
        foreach ($calendar['days'] as $day) {
            $date=$day['date'];
            foreach (['school','daycare','workshop'] as $activity) {
                $status='closed'; $start=null; $end=null;
                $label='SIMULADO/PROVISIONAL: actividad infantil cerrada';
                $source='Plan infantil provisional; no aplica al personal';
                if ($day['pending_direction']) {
                    $status='pending'; $label='SIMULADO/PROVISIONAL: dia no laborable pendiente';
                } elseif ($day['holiday']!==null) {
                    $label='SIMULADO/PROVISIONAL: cierre por feriado no verificado';
                    $source='PROVISIONAL: '.$day['holiday']['source'];
                    if (strlen($source)>150) throw new InvalidArgumentException('invalid_calendar_evidence');
                } elseif (in_array($date,$excluded,true)) {
                    $label='SIMULADO/PROVISIONAL: exclusion sin verificar';
                } elseif (in_array($activity,$day['activity_candidates'],true)) {
                    $status='open'; $schedule=$activity==='daycare' ? $plan['daycare'] : $plan['workshops'];
                    $start=$schedule['start']; $end=$schedule['end'];
                    $label='SIMULADO/PROVISIONAL: actividad infantil abierta';
                } elseif ($activity==='school' && $day['phase']==='school_window_candidate') {
                    $status='pending'; $label='SIMULADO/PROVISIONAL: horario escolar pendiente';
                }
                $rows[]=['date'=>$date,'activity'=>$activity,'status'=>$status,'label'=>$label,'source'=>$source,'provisional'=>true,'start'=>$start,'end'=>$end];
            }
        }
        return $rows;
    }
}
