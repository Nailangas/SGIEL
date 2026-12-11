<?php
declare(strict_types=1);

require_once __DIR__ . '/GardenPeriodPlan.php';

/** Offline candidates only: this is not an institutional calendar or attendance generator. */
final class GardenPeriodCalendar
{
    public static function plan(array $approvedPlan, array $calendarEvidence): array
    {
        if (GardenPeriodPlan::validate($approvedPlan) !== []) {
            throw new InvalidArgumentException('invalid_plan_structure');
        }
        if (count($calendarEvidence) !== 2 || ($calendarEvidence['complete'] ?? null) !== false ||
            !isset($calendarEvidence['holidays']) || !is_array($calendarEvidence['holidays']) ||
            !array_is_list($calendarEvidence['holidays'])) {
            throw new InvalidArgumentException('invalid_calendar_evidence');
        }
        $holidays = [];
        foreach ($calendarEvidence['holidays'] as $holiday) {
            if (!is_array($holiday) || count($holiday) !== 3 ||
                !isset($holiday['date'], $holiday['name'], $holiday['source']) ||
                !is_string($holiday['date']) || !is_string($holiday['name']) || trim($holiday['name']) === '' ||
                !is_string($holiday['source']) || trim($holiday['source']) === '') {
                throw new InvalidArgumentException('invalid_holiday');
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $holiday['date']);
            if (!$date || $date->format('Y-m-d') !== $holiday['date'] ||
                $holiday['date'] < $approvedPlan['period']['start'] || $holiday['date'] > $approvedPlan['period']['end'] ||
                isset($holidays[$holiday['date']]) || isset($approvedPlan['policy'][$holiday['date']])) {
                throw new InvalidArgumentException('invalid_holiday_date');
            }
            $holidays[$holiday['date']] = $holiday;
        }
        $days = [];
        $end = new DateTimeImmutable($approvedPlan['period']['end']);
        for ($date = new DateTimeImmutable($approvedPlan['period']['start']); $date <= $end; $date = $date->modify('+1 day')) {
            $key = $date->format('Y-m-d');
            $weekday = $date->format('l');
            $weekend = in_array($weekday, ['Saturday', 'Sunday'], true);
            $phase = $key >= '2026-12-19' && $key <= '2026-12-20' ? 'transition' :
                ($weekend ? 'weekend' : ($key >= $approvedPlan['recess']['start'] && $key <= $approvedPlan['recess']['end'] ? 'recess' : 'school_window_candidate'));
            $holiday = $holidays[$key] ?? null;
            $pending = isset($approvedPlan['policy'][$key]);
            $status = $holiday !== null ? 'closed_as_simulation_policy' : ($weekend ? 'weekend_no_activity' : 'pending_calendar_review');
            $activities = [];
            if ($phase === 'recess' && !$weekend && !$holiday && !$pending) {
                if (in_array($weekday, $approvedPlan['daycare']['weekdays'], true)) { $activities[] = 'daycare'; }
                if (in_array($weekday, $approvedPlan['workshops']['weekdays'], true)) { $activities[] = 'workshop'; }
            }
            $days[] = ['date' => $key, 'weekday' => $weekday, 'phase' => $phase, 'status' => $status,
                'activity_candidates' => $activities, 'holiday' => $holiday, 'pending_direction' => $pending];
        }
        return ['calendar_complete' => false, 'schedule' => ['daycare' => $approvedPlan['daycare'],
            'workshops' => $approvedPlan['workshops'], 'constraints' => $approvedPlan['constraints']], 'days' => $days];
    }
}
