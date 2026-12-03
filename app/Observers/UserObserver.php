<?php

namespace App\Observers;

use App\Models\User;
use App\Services\DashboardCacheService;

class UserObserver
{
    public function __construct(private readonly DashboardCacheService $dashboardCache) {}

    public function created(User $user): void
    {
        $this->dashboardCache->forgetAdminDashboard();
    }

    /**
     * A user record was saved. The fields that affect dashboard aggregates are
     * is_active and account_status (active-account count, servant count).
     * When those fields change we flush the admin dashboard and that
     * servant's own cached view so stale counts are never served.
     */
    public function updated(User $user): void
    {
        if ($user->wasChanged(['is_active', 'account_status'])) {
            $this->dashboardCache->forgetAdminDashboard();
            $this->dashboardCache->forgetServantDashboard($user->id);
        }
    }

    public function deleted(User $user): void
    {
        $this->dashboardCache->forgetAdminDashboard();
        $this->dashboardCache->forgetServantDashboard($user->id);
    }
}
