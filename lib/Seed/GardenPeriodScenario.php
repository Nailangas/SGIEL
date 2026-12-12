<?php
declare(strict_types=1);
require_once __DIR__.'/GardenPeriodCalendar.php';
require_once __DIR__.'/IdempotentSeeder.php';

/** Disposable synthetic school and recess scenario; never an official or live calendar. */
final class GardenPeriodScenario
{
    public static function run(array $plan, array $evidence, string $fixture): array
    {
        $calendar=GardenPeriodCalendar::plan($plan,$evidence);
        $data=SeedManifest::parse($fixture)->data;
        if ($data['as_of']!=='2027-03-31' || $data['families']['asistencia_infante']!==[] || $data['families']['asignacion_sala_turno']!==[]) {
            throw new InvalidArgumentException('invalid_scenario_fixture');
        }
        // Local applicability and the transferred-holiday source date remain explicitly unresolved.
        $localPending=['2026-09-11','2026-09-21','2026-11-02','2026-11-09','2026-11-20','2026-11-30'];
        $operations=[];
        foreach ($calendar['days'] as &$day) {
            $day['simulated_activities']=[];
            if (in_array($day['weekday'],['Saturday','Sunday'],true) || $day['holiday']!==null || $day['pending_direction'] || in_array($day['date'],$localPending,true)) continue;
            $school=$day['date']<$plan['recess']['start'] || $day['date']>=$plan['school_restart'];
            $activities=$school ? ['school'] : $day['activity_candidates'];
            foreach ($activities as $activity) {
                $group=$activity;
                $key='d'.str_replace('-','',$day['date']).'_'.$group;
                $staff=$group.'_staff';
                $data['families']['asignacion_sala_turno'][]=['key'=>$key,'id_auxiliar'=>$group.'_aux','id_espacio'=>$group,
                    'fecha_asignacion'=>$day['date'],'turno'=>'Manana','estado_cobertura'=>'Activa','asignado_por_directora'=>2];
                $data['families']['asistencia_infante'][]=['key'=>$key,'id_matricula'=>$group.substr($day['date'],0,4),
                    'id_asignacion_custodia'=>$key,'fecha'=>$day['date'],'estado_presentismo'=>'Presente',
                    'hora_registro'=>$activity==='workshop'?'09:00:00':'08:00:00'];
                $day['simulated_activities'][]=$activity;
                $schedule=$activity==='school'?['start'=>'08:00','end'=>'12:00']:($activity==='daycare'?$plan['daycare']:$plan['workshops']);
                $operations[]=['date'=>$day['date'],'activity'=>$activity,'start'=>$schedule['start'],'end'=>$schedule['end'],
                    'group'=>$group,'responsible'=>$staff];
            }
        }
        unset($day);
        $manifest=SeedManifest::parse(json_encode($data,JSON_THROW_ON_ERROR));
        $seeder=IdempotentSeeder::fixture();
        $first=$seeder->apply($manifest);
        $snapshot=$seeder->snapshot();
        $second=$seeder->apply($manifest);
        $days=$calendar['days'];
        $months=[];
        foreach ($days as $day) {
            $month=substr($day['date'],0,7);
            $months[$month]??=['days'=>0,'attendance'=>0];
            ++$months[$month]['days'];
            $months[$month]['attendance']+=count($day['simulated_activities']);
        }
        return ['first_apply'=>$first,'second_apply'=>$second,'unchanged'=>$snapshot===$seeder->snapshot(),
            'calendar'=>$calendar,'operations'=>$operations,'snapshot'=>$snapshot,'report'=>['days'=>count($days),'first'=>$days[0]['date'],
                'last'=>$days[count($days)-1]['date'],'attendance'=>count($snapshot['asistencia_infante']),
                'provisional'=>true,'school_pending'=>false,'months'=>$months]];
    }
}
