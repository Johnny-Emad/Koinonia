<?php

namespace Tests\Unit\Support;

use App\Support\AttendanceWeek;
use PHPUnit\Framework\TestCase;

class AttendanceWeekTest extends TestCase
{
    public function test_week_begins_on_saturday_and_ends_on_friday(): void
    {
        $this->assertSame('2026-11-28', AttendanceWeek::startFrom('2026-11-28')->toDateString());
        $this->assertSame('2026-11-28', AttendanceWeek::startFrom('2026-12-04')->toDateString());
        $this->assertSame('2026-11-21', AttendanceWeek::startFrom('2026-11-27')->toDateString());
        $this->assertSame('2026-12-04', AttendanceWeek::endFromStart('2026-11-28')->toDateString());
    }
}
