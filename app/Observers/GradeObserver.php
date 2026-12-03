<?php

namespace App\Observers;

use App\Models\Grade;
use App\Services\DashboardCacheService;

class GradeObserver
{
    public function __construct(private readonly DashboardCacheService $dashboardCache) {}

    public function saved(Grade $grade): void
    {
        $this->dashboardCache->forgetAllDashboards();
    }

    public function deleted(Grade $grade): void
    {
        $this->dashboardCache->forgetAllDashboards();
    }
}
