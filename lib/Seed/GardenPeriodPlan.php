<?php
declare(strict_types=1);

/** Validates only the approved, inert planning representation; it does not determine eligibility. */
final class GardenPeriodPlan
{
    /** @return list<string> Structural errors; an empty list is not operational approval. */
    public static function validate(array $plan): array
    {
        $expected = [
            'simulation' => true,
            'live_application' => false,
            'period' => ['start' => '2026-09-01', 'end' => '2027-03-31'],
            'recess' => ['start' => '2026-12-21', 'end' => '2027-02-26'],
            'daycare' => ['weekdays' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'start' => '08:00', 'end' => '12:00'],
            'workshops' => ['weekdays' => ['Tuesday', 'Thursday'], 'start' => '09:00', 'end' => '11:00'],
            'constraints' => ['separate_groups' => true, 'separate_staff' => true],
            'school_restart' => '2027-03-01',
            'protected_users' => ['naila.lesiw', 'nailalesiw'],
            'actors' => [],
            'calendar' => ['complete' => false, 'dates_reviewed' => false,
                'holiday_candidates' => [
                    ['date' => '2026-12-25', 'source_status' => 'unverified'],
                    ['date' => '2027-01-01', 'source_status' => 'unverified'],
                ], 'eligibility_implemented' => false],
            'policy' => ['2026-12-07' => 'pending_direction', '2027-03-25' => 'pending_no_attendance'],
        ];
        return self::same($plan, $expected) ? [] : ['invalid_plan_structure'];
    }

    private static function same($actual, $expected): bool
    {
        if (!is_array($expected)) {
            return $actual === $expected;
        }
        if (!is_array($actual) || count($actual) !== count($expected)) {
            return false;
        }
        foreach ($expected as $key => $value) {
            if (!array_key_exists($key, $actual) || !self::same($actual[$key], $value)) {
                return false;
            }
        }
        return true;
    }
}
