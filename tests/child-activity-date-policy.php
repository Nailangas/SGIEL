<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/ChildActivityDatePolicy.php';
require_once __DIR__.'/../lib/Seed/ChildActivityManifest.php';
require_once __DIR__.'/../lib/Seed/GardenPeriodScenario.php';
$fixture=json_decode(file_get_contents(__DIR__.'/fixtures/child-activity-manifest.json'),true,512,JSON_THROW_ON_ERROR);
$plan=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-plan.json'),true,512,JSON_THROW_ON_ERROR);
$evidence=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-calendar.json'),true,512,JSON_THROW_ON_ERROR);
$scenario=GardenPeriodScenario::run($plan,$evidence,file_get_contents(__DIR__.'/fixtures/garden-full-period-simulation.json'));
$days=array_column($scenario['calendar']['days'],null,'date');
// Independent evidence table: provisional exclusions, not an official calendar.
$excluded=['2026-09-11','2026-09-21','2026-10-12','2026-11-02','2026-11-09','2026-11-20','2026-11-23','2026-11-30','2026-12-07','2026-12-08','2026-12-25','2027-01-01','2027-02-08','2027-02-09','2027-03-24','2027-03-25','2027-03-26'];
$n=0;
for ($d=new DateTimeImmutable('2026-09-01');$d<=new DateTimeImmutable('2027-03-31');$d=$d->modify('+1 day')) {
    $date=$d->format('Y-m-d');
    $school=($date<'2026-12-21' || $date>='2027-03-01') && (int)$d->format('N')<=5 && !in_array($date,$excluded,true);
    $fixture['families']['asignacion_sala_turno'][0]['date']=$date;
    $fixture['families']['asistencia_infante'][0]['date']=$date;
    try { ChildActivityManifest::plan(json_encode($fixture,JSON_THROW_ON_ERROR)); $accepted=true; } catch (InvalidArgumentException $e) { if ($e->getMessage()!=='invalid_manifest') throw $e; $accepted=false; }
    if ($accepted!==$school || in_array('school',$days[$date]['simulated_activities'],true)!==$school) throw new RuntimeException('school '.$date);
    ++$n;
}
// The shared source must govern the manifest, without treating local pending dates as holidays.
foreach ($evidence['holidays'] as $holiday) {
    if (!ChildActivityDatePolicy::holiday($holiday['date'])) throw new RuntimeException('missing shared holiday');
}
if (ChildActivityDatePolicy::holiday('2026-11-20')) throw new RuntimeException('pending is not holiday');
$modified=$evidence; $modified['holidays'][]=['date'=>'2026-09-01','name'=>'Synthetic','source'=>'synthetic'];
if (!ChildActivityDatePolicy::holidayFromEvidence('2026-09-01',json_encode($modified,JSON_THROW_ON_ERROR))) throw new RuntimeException('shared evidence ignored');
foreach (['', '{', 'null', '{}', json_encode(['complete'=>true,'holidays'=>[]]), json_encode(['complete'=>false,'holidays'=>[]]), json_encode(['complete'=>false,'holidays'=>[['date'=>'2027-02-30','name'=>'x','source'=>'x']]])] as $invalid) {
    try { ChildActivityDatePolicy::holidayFromEvidence('2026-09-01',$invalid); throw new RuntimeException('invalid evidence accepted'); }
    catch (InvalidArgumentException $e) { if ($e->getMessage()!=='invalid_calendar_evidence') throw $e; }
}
echo "OK $n assertions; shared evidence checks passed\n";
