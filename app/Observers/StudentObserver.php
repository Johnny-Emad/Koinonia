<?php

namespace App\Observers;

use App\Models\Student;
use App\Services\DashboardCacheService;

class StudentObserver
{
    public function __construct(private readonly DashboardCacheService $dashboardCache) {}

    /**
     * A new student has been created — total counts and per-service/grade
     * breakdowns change for the admin and for any servant whose service
     * covers this student's grade.
     */
    public function created(Student $student): void
    {
        $this->invalidateForStudent($student);
    }

    /**
     * A student has been updated. Only bust the cache when the grade changes,
     * because that is the only field that affects dashboard aggregates.
     */
    public function updated(Student $student): void
    {
        if ($student->wasChanged('grade_id')) {
            $this->invalidateForStudent($student);
        }
    }

    /**
     * A student has been soft-deleted — counts drop.
     */
    public function deleted(Student $student): void
    {
        $this->invalidateForStudent($student);
    }

    /**
     * A soft-deleted student has been restored — counts rise.
     */
    public function restored(Student $student): void
    {
        $this->invalidateForStudent($student);
    }

    private function invalidateForStudent(Student $student): void
    {
        $serviceId = $this->dashboardCache->serviceIdForStudent($student);

        if ($serviceId === null) {
            // Cannot scope to a service; flush everything to stay safe.
            $this->dashboardCache->forgetAllDashboards();

            return;
        }

        $this->dashboardCache->forgetDashboardsForServices(collect([$serviceId]));
    }
}
