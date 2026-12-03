<?php

namespace App\Observers;

use App\Models\Attendance;
use App\Services\DashboardCacheService;

class AttendanceObserver
{
    public function __construct(private readonly DashboardCacheService $dashboardCache) {}

    /**
     * New attendance recorded — current-week and weekly-trend stats change.
     */
    public function created(Attendance $attendance): void
    {
        $this->invalidateForAttendance($attendance);
    }

    /**
     * Attendance status corrected — current-week and weekly-trend stats change.
     */
    public function updated(Attendance $attendance): void
    {
        if ($attendance->wasChanged('status')) {
            $this->invalidateForAttendance($attendance);
        }
    }

    private function invalidateForAttendance(Attendance $attendance): void
    {
        $serviceId = $this->dashboardCache->serviceIdForAttendance($attendance);

        if ($serviceId === null) {
            $this->dashboardCache->forgetAllDashboards();

            return;
        }

        $this->dashboardCache->forgetDashboardsForServices(collect([$serviceId]));
    }
}
