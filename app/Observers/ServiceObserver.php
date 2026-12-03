<?php

namespace App\Observers;

use App\Models\Service;
use App\Services\DashboardCacheService;

class ServiceObserver
{
    public function __construct(private readonly DashboardCacheService $dashboardCache) {}

    public function saved(Service $service): void
    {
        $this->dashboardCache->forgetAllDashboards();
    }

    public function deleted(Service $service): void
    {
        $this->dashboardCache->forgetAllDashboards();
    }
}
