<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use App\Support\AttendanceWeek;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Owns all dashboard cache keys, TTLs, population, and invalidation.
 *
 * Cache driver in use is "database", which does not support tags.
 * Every servant dashboard key is registered in a separate index key so
 * that full invalidation can be performed without scanning the whole store.
 *
 * Key layout
 * ----------
 * dashboard:admin               – admin dashboard array
 * dashboard:servant:{userId}    – servant dashboard array for a specific user
 * dashboard:servant_keys        – array<string> index of live servant keys
 */
class DashboardCacheService
{
    /** @var int How long admin dashboard data is fresh, in seconds. */
    public const ADMIN_TTL = 900; // 15 minutes

    /** @var int How long servant dashboard data is fresh, in seconds. */
    public const SERVANT_TTL = 900; // 15 minutes

    // -------------------------------------------------------------------------
    // Key helpers
    // -------------------------------------------------------------------------

    public function adminKey(): string
    {
        return 'dashboard:admin';
    }

    public function servantKey(int $userId): string
    {
        return 'dashboard:servant:'.$userId;
    }

    private function servantKeysIndexKey(): string
    {
        return 'dashboard:servant_keys';
    }

    // -------------------------------------------------------------------------
    // Population — called by DashboardController
    // -------------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public function rememberAdminDashboard(callable $callback): array
    {
        return Cache::remember(
            $this->adminKey(),
            self::ADMIN_TTL,
            $callback,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function rememberServantDashboard(int $userId, callable $callback): array
    {
        $key = $this->servantKey($userId);
        $this->registerServantKey($key);

        return Cache::remember($key, self::SERVANT_TTL, $callback);
    }

    // -------------------------------------------------------------------------
    // Invalidation — called by observers
    // -------------------------------------------------------------------------

    /**
     * Flush the admin dashboard cache only.
     */
    public function forgetAdminDashboard(): void
    {
        Cache::forget($this->adminKey());
    }

    /**
     * Flush the dashboard cache for one specific servant.
     */
    public function forgetServantDashboard(int $userId): void
    {
        Cache::forget($this->servantKey($userId));
        $this->unregisterServantKey($this->servantKey($userId));
    }

    /**
     * Flush every servant dashboard and the admin dashboard.
     * Use when a change could affect any user's view (e.g. new student created).
     */
    public function forgetAllDashboards(): void
    {
        $this->forgetAdminDashboard();
        $this->forgetAllServantDashboards();
    }

    /**
     * Flush every servant dashboard without touching the admin cache.
     */
    public function forgetAllServantDashboards(): void
    {
        $keys = $this->loadServantKeys();

        foreach ($keys as $key) {
            Cache::forget($key);
        }

        Cache::forget($this->servantKeysIndexKey());
    }

    /**
     * Flush dashboards for servants whose service grants overlap $serviceIds.
     * Also always flushes the admin dashboard because admin sees everything.
     *
     * @param  Collection<int, int>  $serviceIds
     */
    public function forgetDashboardsForServices(Collection $serviceIds): void
    {
        $this->forgetAdminDashboard();

        if ($serviceIds->isEmpty()) {
            return;
        }

        $keys = $this->loadServantKeys();

        foreach ($keys as $key) {
            $userId = $this->userIdFromServantKey($key);

            if ($userId === null) {
                continue;
            }

            $servant = User::query()
                ->with('services:id')
                ->find($userId);

            if ($servant === null) {
                $this->unregisterServantKey($key);

                continue;
            }

            $servantServiceIds = $servant->services->pluck('id');

            if ($servantServiceIds->intersect($serviceIds)->isNotEmpty()) {
                Cache::forget($key);
                $this->unregisterServantKey($key);
            }
        }
    }

    // -------------------------------------------------------------------------
    // Servant key index management
    // -------------------------------------------------------------------------

    private function registerServantKey(string $key): void
    {
        $keys = $this->loadServantKeys();

        if (! in_array($key, $keys, true)) {
            $keys[] = $key;
            Cache::put($this->servantKeysIndexKey(), $keys, self::SERVANT_TTL + 60);
        }
    }

    private function unregisterServantKey(string $key): void
    {
        $keys = $this->loadServantKeys();
        $keys = array_values(array_filter($keys, static fn (string $k): bool => $k !== $key));
        Cache::put($this->servantKeysIndexKey(), $keys, self::SERVANT_TTL + 60);
    }

    /**
     * @return array<int, string>
     */
    private function loadServantKeys(): array
    {
        $value = Cache::get($this->servantKeysIndexKey(), []);

        return is_array($value) ? $value : [];
    }

    private function userIdFromServantKey(string $key): ?int
    {
        // Key pattern: dashboard:servant:{userId}
        if (preg_match('/^dashboard:servant:(\d+)$/', $key, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    // -------------------------------------------------------------------------
    // Helpers used by observers to determine which service IDs are affected
    // -------------------------------------------------------------------------

    /**
     * Resolve the service ID for a student, loading it from DB if needed.
     * Returns null when the student has no grade (defensive).
     */
    public function serviceIdForStudent(Student $student): ?int
    {
        $student->loadMissing('grade');

        return $student->grade?->service_id;
    }

    /**
     * Resolve the service ID for an attendance record, loading it from DB if needed.
     */
    public function serviceIdForAttendance(Attendance $attendance): ?int
    {
        $attendance->loadMissing('student.grade');

        return $attendance->student?->grade?->service_id;
    }
}
