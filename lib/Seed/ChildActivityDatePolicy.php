<?php
declare(strict_types=1);

/** Shared synthetic, provisional policy; not an official calendar. */
final class ChildActivityDatePolicy
{
    public static function localPending(string $date): bool
    {
        return in_array($date,['2026-09-11','2026-09-21','2026-11-02','2026-11-09','2026-11-20','2026-11-30'],true);
    }

    /** Read only the repository's provisional evidence; never fetch its source URLs. */
    public static function holiday(string $date): bool
    {
        $json=@file_get_contents(__DIR__.'/../../tests/fixtures/garden-period-calendar.json');
        if ($json===false) throw new InvalidArgumentException('invalid_calendar_evidence');
        return self::evidenceDay($date,$json)['holiday']!==null;
    }

    public static function provisionalExcluded(string $date): bool
    {
        $json=@file_get_contents(__DIR__.'/../../tests/fixtures/garden-period-calendar.json');
        if ($json===false) throw new InvalidArgumentException('invalid_calendar_evidence');
        $day=self::evidenceDay($date,$json);
        return $day['holiday']!==null || $day['pending_direction'];
    }

    /** Validate through the calendar's existing evidence rules, without retaining stale data. */
    public static function holidayFromEvidence(string $date,string $json): bool
    {
        return self::evidenceDay($date,$json)['holiday']!==null;
    }

    private static function evidenceDay(string $date,string $json): array
    {
        try {
            require_once __DIR__.'/GardenPeriodCalendar.php';
            $evidence=json_decode($json,true,64,JSON_THROW_ON_ERROR);
            $planJson=@file_get_contents(__DIR__.'/../../tests/fixtures/garden-period-plan.json');
            if ($planJson===false) throw new InvalidArgumentException();
            $plan=json_decode($planJson,true,64,JSON_THROW_ON_ERROR);
            if (!is_array($evidence) || empty($evidence['holidays']) || !is_array($plan)) throw new InvalidArgumentException();
            $calendar=GardenPeriodCalendar::plan($plan,$evidence);
            foreach ($calendar['days'] as $day) {
                if ($day['date']===$date) return $day;
            }
            throw new InvalidArgumentException();
        } catch (Throwable $e) {
            throw new InvalidArgumentException('invalid_calendar_evidence');
        }
    }

    public static function schoolWindow(string $date,string $recessStart,string $schoolRestart): bool
    {
        return $date<$recessStart || $date>=$schoolRestart;
    }
}
