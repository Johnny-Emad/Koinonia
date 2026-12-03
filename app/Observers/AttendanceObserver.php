<?php

namespace App\Observers;

use App\Models\Attendance;
use App\Services\DashboardCacheService;
use Illuminate\Support\Collection;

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
        if ($attendance->wasChanged(['status', 'student_id', 'week_start'])) {
            $serviceIds = collect([
                $this->dashboardCache->serviceIdForStudentId((int) $attendance->getRawOriginal('student_id')),
                $this->dashboardCache->serviceIdForAttendance($attendance),
            ])->filter()->unique()->values();

            $this->invalidateForServices($serviceIds);
        }
    }

    public function deleted(Attendance $attendance): void
    {
        $this->invalidateForAttendance($attendance);
    }

    private function invalidateForAttendance(Attendance $attendance): void
    {
        $serviceId = $this->dashboardCache->serviceIdForAttendance($attendance);

        $this->invalidateForServices(collect([$serviceId])->filter()->values());
    }

    /**
     * @param  Collection<int, int>  $serviceIds
     */
    private function invalidateForServices(Collection $serviceIds): void
    {
        if ($serviceIds->isEmpty()) {
            $this->dashboardCache->forgetAllDashboards();

            return;
        }

        $this->dashboardCache->forgetDashboardsForServices($serviceIds);
    }
}
