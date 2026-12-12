<?php
declare(strict_types=1);

/** Shared synthetic, provisional policy; not an official calendar. */
final class ChildActivityDatePolicy
{
    public static function localPending(string $date): bool
    {
        return in_array($date,['2026-09-11','2026-09-21','2026-11-02','2026-11-09','2026-11-20','2026-11-30'],true);
    }

    public static function schoolWindow(string $date,string $recessStart,string $schoolRestart): bool
    {
        return $date<$recessStart || $date>=$schoolRestart;
    }
}
