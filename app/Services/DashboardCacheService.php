<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use App\Support\AttendanceWeek;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use UnexpectedValueException;

/**
 * Owns all dashboard cache keys, TTLs, population, and invalidation.
 *
 * Cache driver in use is "database", which does not support tags.
 * Every servant dashboard key is registered in a separate index key so
 * that full invalidation can be performed without scanning the whole store.
 *
 * Key layout
 * ----------
 * dashboard:v2:admin               – admin dashboard array
 * dashboard:v2:servant:{userId}    – servant dashboard array for a specific user
 * dashboard:v2:servant_keys        – array<string> index of live servant keys
 *
 * Versioned keys prevent payloads written by earlier dashboard structures
 * from being returned to the current controllers and views.
 */
class DashboardCacheService
{
    private const SHARED_INTEGER_KEYS = ['totalStudents'];

    private const ADMIN_INTEGER_KEYS = [
        'totalStudents',
        'preparatoryStudents',
        'secondaryStudents',
        'totalServants',
        'preparatoryServants',
        'secondaryServants',
        'dualServiceServants',
        'totalActiveAccounts',
    ];

    private const SHARED_COLLECTION_KEYS = [
        'studentsByService',
        'studentsByGrade',
        'recentWeeklyAttendanceSummary',
    ];

    private const ADMIN_COLLECTION_KEYS = [
        'studentsByService',
        'studentsByGrade',
        'recentWeeklyAttendanceSummary',
    ];

    /** @var int How long admin dashboard data is fresh, in seconds. */
    public const ADMIN_TTL = 900; // 15 minutes

    /** @var int How long servant dashboard data is fresh, in seconds. */
    public const SERVANT_TTL = 900; // 15 minutes

    // -------------------------------------------------------------------------
    // Key helpers
    // -------------------------------------------------------------------------

    public function adminKey(): string
    {
        return 'dashboard:v2:admin';
    }

    public function servantKey(int $userId): string
    {
        return 'dashboard:v2:servant:'.$userId;
    }

    private function servantKeysIndexKey(): string
    {
        return 'dashboard:v2:servant_keys';
    }

    private function servantKeysIndexLockKey(): string
    {
        return 'dashboard:v2:servant_keys_lock';
    }

    // -------------------------------------------------------------------------
    // Population — called by DashboardController
    // -------------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public function rememberAdminDashboard(callable $callback): array
    {
        return $this->rememberDashboard(
            $this->adminKey(),
            self::ADMIN_TTL,
            $callback,
            self::ADMIN_INTEGER_KEYS,
            self::ADMIN_COLLECTION_KEYS,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function rememberServantDashboard(int $userId, callable $callback): array
    {
        $key = $this->servantKey($userId);
        $this->registerServantKey($key);

        return $this->rememberDashboard(
            $key,
            self::SERVANT_TTL,
            $callback,
            self::SHARED_INTEGER_KEYS,
            self::SHARED_COLLECTION_KEYS,
        );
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
        Cache::lock($this->servantKeysIndexLockKey(), 10)->block(5, function (): void {
            $keys = $this->loadServantKeys();

            foreach ($keys as $key) {
                Cache::forget($key);
            }

            Cache::forget($this->servantKeysIndexKey());
        });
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

    /**
     * @param  callable(): array<string, mixed>  $callback
     * @param  array<int, string>  $integerKeys
     * @param  array<int, string>  $collectionKeys
     * @return array<string, mixed>
     */
    private function rememberDashboard(
        string $key,
        int $ttl,
        callable $callback,
        array $integerKeys,
        array $collectionKeys,
    ): array {
        $dashboard = Cache::get($key);

        if ($this->hasDashboardShape($dashboard, $integerKeys, $collectionKeys)) {
            return $this->restoreDashboardCollections($dashboard, $collectionKeys);
        }

        if (Cache::has($key)) {
            Cache::forget($key);
        }

        $dashboard = $callback();

        if (! $this->hasDashboardShape($dashboard, $integerKeys, $collectionKeys)) {
            throw new UnexpectedValueException('The dashboard cache callback returned an invalid data structure.');
        }

        $dashboard = $this->restoreDashboardCollections($dashboard, $collectionKeys);
        $cacheValue = $dashboard;

        foreach ($collectionKeys as $collectionKey) {
            $cacheValue[$collectionKey] = $dashboard[$collectionKey]->all();
        }

        Cache::put($key, $cacheValue, $this->ttlBeforeNextAttendanceWeek($ttl));

        return $dashboard;
    }

    private function ttlBeforeNextAttendanceWeek(int $ttl): int
    {
        $secondsUntilNextWeek = AttendanceWeek::currentStart()->addWeek()->getTimestamp() - now()->getTimestamp();

        return min($ttl, max(1, $secondsUntilNextWeek));
    }

    /**
     * @param  array<int, string>  $integerKeys
     * @param  array<int, string>  $collectionKeys
     */
    private function hasDashboardShape(
        mixed $dashboard,
        array $integerKeys,
        array $collectionKeys,
    ): bool {
        if (! is_array($dashboard)) {
            return false;
        }

        foreach (array_merge($integerKeys, $collectionKeys, ['currentWeekAttendance']) as $key) {
            if (! array_key_exists($key, $dashboard)) {
                return false;
            }
        }

        foreach ($integerKeys as $key) {
            if (! is_int($dashboard[$key])) {
                return false;
            }
        }

        foreach ($collectionKeys as $key) {
            if (! $dashboard[$key] instanceof Collection && ! is_array($dashboard[$key])) {
                return false;
            }
        }

        $attendance = $dashboard['currentWeekAttendance'];

        return is_array($attendance)
            && isset($attendance['present'], $attendance['absent'])
            && is_int($attendance['present'])
            && is_int($attendance['absent']);
    }

    /**
     * @param  array<string, mixed>  $dashboard
     * @param  array<int, string>  $collectionKeys
     * @return array<string, mixed>
     */
    private function restoreDashboardCollections(array $dashboard, array $collectionKeys): array
    {
        foreach ($collectionKeys as $key) {
            if (is_array($dashboard[$key])) {
                $dashboard[$key] = collect($dashboard[$key]);
            }
        }

        return $dashboard;
    }

    // -------------------------------------------------------------------------
    // Servant key index management
    // -------------------------------------------------------------------------

    private function registerServantKey(string $key): void
    {
        Cache::lock($this->servantKeysIndexLockKey(), 10)->block(5, function () use ($key): void {
            $keys = $this->loadServantKeys();

            if (! in_array($key, $keys, true)) {
                $keys[] = $key;
                Cache::put($this->servantKeysIndexKey(), $keys, self::SERVANT_TTL + 60);
            }
        });
    }

    private function unregisterServantKey(string $key): void
    {
        Cache::lock($this->servantKeysIndexLockKey(), 10)->block(5, function () use ($key): void {
            $keys = $this->loadServantKeys();
            $keys = array_values(array_filter($keys, static fn (string $k): bool => $k !== $key));
            Cache::put($this->servantKeysIndexKey(), $keys, self::SERVANT_TTL + 60);
        });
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
        if (preg_match('/^dashboard:v2:servant:(\d+)$/', $key, $matches)) {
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
        return $student->grade_id === null
            ? null
            : $this->serviceIdForGradeId((int) $student->grade_id);
    }

    /**
     * Resolve the service ID for a grade ID.
     */
    public function serviceIdForGradeId(int $gradeId): ?int
    {
        $serviceId = Grade::query()->whereKey($gradeId)->value('service_id');

        return $serviceId === null ? null : (int) $serviceId;
    }

    /**
     * Resolve the service ID for a student ID, including soft-deleted students.
     */
    public function serviceIdForStudentId(int $studentId): ?int
    {
        $student = Student::withTrashed()->find($studentId);

        return $student === null ? null : $this->serviceIdForStudent($student);
    }

    /**
     * Resolve the service ID for an attendance record from its current student.
     */
    public function serviceIdForAttendance(Attendance $attendance): ?int
    {
        return $this->serviceIdForStudentId((int) $attendance->student_id);
    }
}
