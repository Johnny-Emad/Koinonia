<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class AttendanceWeek
{
    public static function startFrom(CarbonInterface|string $date): CarbonImmutable
    {
        $day = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::parse($date);

        return $day->startOfDay()->subDays(($day->dayOfWeek + 1) % 7);
    }

    public static function endFromStart(CarbonInterface|string $weekStart): CarbonImmutable
    {
        return self::startFrom($weekStart)->addDays(6);
    }

    public static function currentStart(): CarbonImmutable
    {
        return self::startFrom(today());
    }
}
