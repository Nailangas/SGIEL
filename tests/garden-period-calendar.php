<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/Seed/GardenPeriodCalendar.php';
$plan = json_decode(file_get_contents(__DIR__ . '/fixtures/garden-period-plan.json'), true, 512, JSON_THROW_ON_ERROR);
$evidence = json_decode(file_get_contents(__DIR__ . '/fixtures/garden-period-calendar.json'), true, 512, JSON_THROW_ON_ERROR);
$count = 0;
function check(bool $ok, string $label): void {
    global $count; ++$count;
    if (!$ok) { throw new RuntimeException($label); }
}
function rejects(array $plan, array $evidence, string $label): void {
    $before = [$plan, $evidence];
    try { GardenPeriodCalendar::plan($plan, $evidence); check(false, $label); }
    catch (InvalidArgumentException $e) { check(true, $label); }
    check([$plan, $evidence] === $before, "$label unchanged");
}
$before = [$plan, $evidence];
$result = GardenPeriodCalendar::plan($plan, $evidence);
check([$plan, $evidence] === $before, 'inputs unchanged');
check($result['calendar_complete'] === false, 'calendar incomplete');
check(count($result['days']) === 212, '212 days');
$days = array_column($result['days'], null, 'date');
check(count($days) === 212, 'unique dates');
$expected = new DateTimeImmutable('2026-09-01');
foreach ($result['days'] as $day) {
    check($day['date'] === $expected->format('Y-m-d'), 'continuous dates');
    check($day['weekday'] === $expected->format('l'), 'weekday');
    check(in_array($day['status'], ['pending_calendar_review', 'closed_as_simulation_policy', 'weekend_no_activity'], true), 'safe status');
    if (in_array($day['weekday'], ['Saturday', 'Sunday'], true)) {
        check($day['activity_candidates'] === [], 'weekend has no candidates');
    }
    $expected = $expected->modify('+1 day');
}
foreach (['2026-09-01'=>'school_window_candidate', '2026-12-18'=>'school_window_candidate', '2026-12-19'=>'transition', '2026-12-20'=>'transition', '2026-12-21'=>'recess', '2027-02-26'=>'recess', '2027-02-27'=>'weekend', '2027-02-28'=>'weekend', '2027-03-01'=>'school_window_candidate', '2027-03-31'=>'school_window_candidate'] as $date => $phase) {
    check($days[$date]['phase'] === $phase, "phase $date");
}
foreach (['2026-10-12','2026-11-23','2026-12-08','2026-12-25','2027-01-01','2027-02-08','2027-02-09','2027-03-24','2027-03-26'] as $date) {
    check($days[$date]['status'] === 'closed_as_simulation_policy', "holiday $date");
    check($days[$date]['activity_candidates'] === [], "holiday no candidates $date");
    check($days[$date]['holiday']['source'] === 'https://www.argentina.gob.ar/normativa/nacional/ley-27399-281835/texto', "holiday source $date");
}
foreach (['2026-12-07','2027-03-25'] as $date) {
    check($days[$date]['status'] === 'pending_calendar_review', "pending $date");
    check($days[$date]['pending_direction'] === true, "direction $date");
    check($days[$date]['activity_candidates'] === [], "pending no candidates $date");
}
check($days['2026-11-20']['status'] === 'pending_calendar_review', 'original November date pending, not closed');
check($days['2026-11-20']['holiday'] === null, 'original November date is not a holiday');
check($days['2026-11-20']['activity_candidates'] === [], 'original November date has no candidates');
check($days['2026-09-01']['status'] === 'pending_calendar_review', 'unknown weekday not open');
check($days['2026-12-22']['activity_candidates'] === ['daycare', 'workshop'], 'Tuesday candidates');
check($days['2026-12-23']['activity_candidates'] === ['daycare'], 'Wednesday candidate');
check($result['schedule']['daycare'] === $plan['daycare'] && $result['schedule']['workshops'] === $plan['workshops'], 'declared times');
check($result['schedule']['constraints'] === $plan['constraints'], 'declared separation');
$bad = $plan; $bad['period']['start'] = '2026-08-31'; rejects($bad, $evidence, 'outside start');
$bad = $plan; $bad['period']['end'] = '2027-04-01'; rejects($bad, $evidence, 'outside end');
$bad = $evidence; $bad['complete'] = true; rejects($plan, $bad, 'complete unsupported');
foreach (['2026-08-31', '2027-04-01', '2027-02-30', 'not-a-date', '2026-12-07'] as $date) {
    $bad = $evidence; $bad['holidays'][0]['date'] = $date; rejects($plan, $bad, "bad holiday $date");
}
$bad = $evidence; $bad['holidays'][] = $bad['holidays'][0]; rejects($plan, $bad, 'duplicate holiday');
$bad = $evidence; unset($bad['holidays'][0]['source']); rejects($plan, $bad, 'missing source');
$bad = $evidence; $bad['holidays'][0]['source'] = ''; rejects($plan, $bad, 'empty source');
$bad = $evidence; $bad['holidays'][0]['extra'] = true; rejects($plan, $bad, 'extra holiday field');
$counts = array_count_values(array_column($result['days'], 'status')); ksort($counts);
check($counts === ['closed_as_simulation_policy' => 9, 'pending_calendar_review' => 143, 'weekend_no_activity' => 60], 'status counts');
echo 'OK ' . $count . ' assertions; 212 days; ' . json_encode($counts) . "\n";
