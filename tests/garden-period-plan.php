<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/Seed/GardenPeriodPlan.php';

$plan = json_decode(file_get_contents(__DIR__ . '/fixtures/garden-period-plan.json'), true, 512, JSON_THROW_ON_ERROR);
$tests = 0;
function check(bool $condition, string $name): void {
    global $tests;
    ++$tests;
    if (!$condition) { throw new RuntimeException($name); }
}
function rejected(array $plan, string $name): void {
    $before = $plan;
    check(GardenPeriodPlan::validate($plan) !== [], $name);
    check($plan === $before, "$name does not mutate input");
}
$before = $plan;
check(GardenPeriodPlan::validate($plan) === [], 'fixture');
check($plan === $before, 'fixture unchanged');
foreach ([
    ['period', 'start', '2026-08-31'], ['period', 'end', '2027-04-01'],
    ['recess', 'start', '2027-02-27'], ['recess', 'end', '2026-12-20'],
    ['daycare', 'weekdays', ['Sunday']], ['workshops', 'weekdays', ['Tuesday']],
    ['daycare', 'start', '8:00'], ['daycare', 'end', '08:00'],
    ['workshops', 'start', '11:00'], ['workshops', 'end', '24:00'],
    ['constraints', 'separate_groups', false], ['constraints', 'separate_staff', false],
    ['calendar', 'complete', true], ['calendar', 'dates_reviewed', true],
    ['calendar', 'holiday_candidates', []], ['calendar', 'eligibility_implemented', true],
    ['policy', '2026-12-07', 'closed'], ['policy', '2027-03-25', 'open'],
] as [$section, $key, $value]) {
    $bad = $plan; $bad[$section][$key] = $value; rejected($bad, "$section.$key");
}
foreach (['simulation' => false, 'live_application' => true, 'school_restart' => '2027-03-02', 'actors' => ['naila.lesiw'], 'protected_users' => ['naila.lesiw']] as $key => $value) {
    $bad = $plan; $bad[$key] = $value; rejected($bad, $key);
}
$bad = $plan; unset($bad['constraints']['separate_staff']); rejected($bad, 'missing constraint');
$bad = $plan; $bad['extra'] = true; rejected($bad, 'unknown root key');
$bad = $plan; $bad['calendar']['extra'] = true; rejected($bad, 'unknown nested key');
try { json_decode('{', true, 512, JSON_THROW_ON_ERROR); check(false, 'malformed JSON'); }
catch (JsonException $e) { check(true, 'malformed JSON throws'); }
echo "OK $tests assertions\n";
