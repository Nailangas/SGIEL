<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/GardenPeriodScenario.php';
$plan=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-plan.json'),true,512,JSON_THROW_ON_ERROR);
$calendar=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-calendar.json'),true,512,JSON_THROW_ON_ERROR);
$fixture=file_get_contents(__DIR__.'/fixtures/garden-full-period-simulation.json');
$result=GardenPeriodScenario::run($plan,$calendar,$fixture);
$schoolOperations=array_filter($result['operations'],fn($row)=>$row['activity']==='school');
if (count($schoolOperations)===0) throw new RuntimeException('ordinary school weekdays must produce synthetic attendance');
if ($result['report']['attendance'] <= 0) throw new RuntimeException('ordinary recess weekdays must produce synthetic attendance');
$n=0; function check(bool $ok,string $message):void { global $n; ++$n; if(!$ok) throw new RuntimeException($message); }
check($result['report']['days']===212 && $result['report']['first']==='2026-09-01' && $result['report']['last']==='2027-03-31','period');
check($result['first_apply']==='created' && $result['second_apply']==='skipped' && $result['unchanged'],'idempotence');
$days=array_column($result['calendar']['days'],null,'date');
check(count($days)===212,'unique dates');
$counts=['daycare'=>0,'workshop'=>0,'school'=>0];
$localPending=['2026-09-11','2026-09-21','2026-11-02','2026-11-09','2026-11-20','2026-11-30'];
foreach($days as $date=>$day) {
    $eligible=$date>='2026-12-21' && $date<='2027-02-26' && !in_array($day['weekday'],['Saturday','Sunday'],true) && !$day['holiday'] && !$day['pending_direction'];
    $school=($date<$plan['recess']['start'] || $date>=$plan['school_restart']) && !in_array($day['weekday'],['Saturday','Sunday'],true) && !$day['holiday'] && !$day['pending_direction'] && !in_array($date,$localPending,true);
    $expected=$school ? ['school'] : ($eligible ? (in_array($day['weekday'],['Tuesday','Thursday'],true)?['daycare','workshop']:['daycare']) : []);
    check($day['simulated_activities']===$expected,"eligibility $date");
    foreach($expected as $activity) ++$counts[$activity];
}
check($counts===['daycare'=>46,'workshop'=>19,'school'=>89],'weekday counts');
check($result['report']['attendance']===array_sum($counts),'attendance count');
$rows=$result['operations'];
check(count($rows)===array_sum($counts),'operations count');
foreach($rows as $row) {
    $workshop=$row['activity']==='workshop';
    check(in_array($row['activity'],$days[$row['date']]['simulated_activities'],true),'operation eligible');
    check($row['start']===($workshop?'09:00':'08:00') && $row['end']===($workshop?'11:00':'12:00'),'hours');
    check($row['group']===$row['activity'] && $row['responsible']===$row['activity'].'_staff','separation');
}
$snapshot=$result['snapshot'];
check(count($snapshot['asistencia_infante'])===array_sum($counts),'stored attendance');
$assignments=array_column($snapshot['asignacion_sala_turno'],null,'id_asignacion');
$enrollments=array_column($snapshot['matricula'],null,'id_matricula');
$aux=array_column($snapshot['auxiliar_sala'],null,'id_auxiliar');
$owned=[];
foreach($snapshot['seed_owned'] as $item) $owned[$item['family']][$item['entity_key']]=$item['row_id'];
$attendanceRows=array_column($snapshot['asistencia_infante'],null,'id_asistencia');
$seen=[];
foreach($rows as $row) {
    $date=$row['date']; $group=$row['group']; $key='d'.str_replace('-','',$date).'_'.$group;
    check(!isset($seen[$key]),"unique operation $key"); $seen[$key]=true;
    $attendance=$attendanceRows[$owned['asistencia_infante'][$key]??0]??null;
    $assignment=$assignments[$owned['asignacion_sala_turno'][$key]??0]??null;
    $enrollment=$enrollments[$owned['matricula'][$group.substr($date,0,4)]??0]??null;
    $auxiliary=$aux[$owned['auxiliar_sala'][$group.'_aux']??0]??null;
    check($attendance!==null && $assignment!==null && $enrollment!==null && $auxiliary!==null,"owned records $key");
    check($attendance['id_matricula']===$enrollment['id_matricula'] && $attendance['id_asignacion_custodia']===$assignment['id_asignacion'] && $attendance['fecha']===$date && $attendance['estado_presentismo']==='Presente' && $attendance['hora_registro']===$row['start'].':00',"attendance mapping $key");
    check($assignment['id_espacio']===$owned['espacio_formativo'][$group] && $assignment['id_auxiliar']===$auxiliary['id_auxiliar'] && $assignment['fecha_asignacion']===$date && $assignment['turno']==='Manana' && $assignment['estado_cobertura']==='Activa' && $assignment['asignado_por_directora']===2,"assignment mapping $key");
    check($enrollment['id_espacio']===$owned['espacio_formativo'][$group] && $enrollment['id_infante']===$owned['infante'][$group==='daycare'?'child1':($group==='workshop'?'child2':'child3')] && $enrollment['ciclo_lectivo']===(int)substr($date,0,4) && $enrollment['fecha_alta']<=$date && $enrollment['estado_matricula']==='Vigente',"enrollment mapping $key");
    check($auxiliary['id_voluntario']===$owned['personal_voluntario'][$row['responsible']],"responsible mapping $key");
}
check(count($seen)===count($snapshot['asistencia_infante']) && count($seen)===count($snapshot['asignacion_sala_turno']),'no extra or cross-group attendance or assignments');
check(count(array_unique(array_column($snapshot['asignacion_sala_turno'],'id_auxiliar')))===3 && count(array_unique(array_column($snapshot['matricula'],'id_infante')))===3,'stored distinct staff and groups');
check($result['report']['school_pending']===false && $result['report']['provisional']===true,'provisional school');
check($result['report']['months']===['2026-09'=>['days'=>30,'attendance'=>20],'2026-10'=>['days'=>31,'attendance'=>21],
    '2026-11'=>['days'=>30,'attendance'=>16],'2026-12'=>['days'=>31,'attendance'=>24],
    '2027-01'=>['days'=>31,'attendance'=>28],'2027-02'=>['days'=>28,'attendance'=>25],
    '2027-03'=>['days'=>31,'attendance'=>20]],'monthly report');
$bad=$plan; $bad['period']['start']='2026-08-31';
try { GardenPeriodScenario::run($bad,$calendar,$fixture); check(false,'invalid plan rejected'); } catch(InvalidArgumentException $e) { check($e->getMessage()==='invalid_plan_structure','invalid plan'); }
// Each call owns a fresh fixture; compare only deterministic public projections.
$repeat=GardenPeriodScenario::run($plan,$calendar,$fixture);
foreach (['first_apply','second_apply','unchanged','calendar','operations','report'] as $field) {
    check($repeat[$field]===$result[$field],"independent repeat $field");
}
foreach (['asistencia_infante','asignacion_sala_turno','matricula','auxiliar_sala','seed_owned','sqlite_sequence','seed_runs'] as $field) {
    check($repeat['snapshot'][$field]===$result['snapshot'][$field],"independent repeat snapshot $field");
}
$base=json_decode($fixture,true,512,JSON_THROW_ON_ERROR);
$assignment=['key'=>'existing','id_auxiliar'=>'daycare_aux','id_espacio'=>'daycare','fecha_asignacion'=>'2026-12-21','turno'=>'Manana','estado_cobertura'=>'Activa','asignado_por_directora'=>2];
$attendance=['key'=>'existing','id_matricula'=>'daycare2026','id_asignacion_custodia'=>'existing','fecha'=>'2026-12-21','estado_presentismo'=>'Presente','hora_registro'=>'08:00:00'];
$wrongDate=$base; $wrongDate['as_of']='2027-04-01';
$invalidDate=$base; $invalidDate['as_of']='not-a-date';
$withAssignment=$base; $withAssignment['families']['asignacion_sala_turno'][]=$assignment;
$withAttendance=$withAssignment; $withAttendance['families']['asistencia_infante'][]=$attendance;
$badReference=$base; $badReference['families']['auxiliar_sala'][0]['id_voluntario']='missing';
$invalidCases=[
    'wrong as_of'=>[json_encode($wrongDate,JSON_THROW_ON_ERROR),'invalid_scenario_fixture'],
    'invalid as_of'=>[json_encode($invalidDate,JSON_THROW_ON_ERROR),'invalid_manifest'],
    'prepopulated assignment'=>[json_encode($withAssignment,JSON_THROW_ON_ERROR),'invalid_scenario_fixture'],
    'prepopulated attendance'=>[json_encode($withAttendance,JSON_THROW_ON_ERROR),'invalid_scenario_fixture'],
    'invalid reference'=>[json_encode($badReference,JSON_THROW_ON_ERROR),'invalid_manifest'],
    'malformed JSON'=>['{','invalid_manifest'],
];
foreach ($invalidCases as $name=>[$input,$message]) {
    $returned=false; $error=null; ob_start();
    try { GardenPeriodScenario::run($plan,$calendar,$input); $returned=true; }
    catch (Throwable $e) { $error=$e; }
    finally { $output=ob_get_clean(); }
    check(!$returned,"$name returned a result");
    check($error!==null && get_class($error)===InvalidArgumentException::class && $error->getMessage()===$message,"$name exception");
    check($output==='',"$name emitted output");
}
echo "OK $n assertions\n";
