<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use App\Services\DashboardCacheService;
use App\Support\AttendanceWeek;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $serviceIds = $user->accessibleServiceIds();

        if (! $user->isAdmin()) {
            $servantDashboard = $this->dashboardCache->rememberServantDashboard(
                $user->id,
                fn () => $this->buildSharedDashboard($serviceIds),
            );

            return view('dashboard', ['servantDashboard' => $servantDashboard]);
        }

        $adminDashboard = $this->dashboardCache->rememberAdminDashboard(
            fn () => $this->buildAdminDashboard($serviceIds),
        );

        return view('dashboard', ['adminDashboard' => $adminDashboard]);
    }

    /**
     * Build the shared dashboard data, scoped to the given service IDs.
     * Used as-is for servants; merged into the admin dashboard for admins.
     *
     * @param  Collection<int, int>  $serviceIds
     * @return array{
     *     totalStudents: int,
     *     studentsByService: Collection<int, array{serviceId: int, serviceName: string, studentCount: int}>,
     *     studentsByGrade: Collection<int, array{gradeId: int, gradeName: string, serviceId: int, serviceName: string, studentCount: int}>,
     *     currentWeekAttendance: array{present: int, absent: int},
     *     recentWeeklyAttendanceSummary: Collection<int, array{weekStart: string, weekEnd: string, status: string, count: int}>
     * }
     */
    private function buildSharedDashboard(Collection $serviceIds): array
    {
        $weekStart = AttendanceWeek::currentStart();
        $recentWeeksStart = $weekStart->subWeeks(5);

        $studentsByService = Student::query()
            ->join('grades', 'students.grade_id', '=', 'grades.id')
            ->join('services', 'grades.service_id', '=', 'services.id')
            ->whereIn('services.id', $serviceIds)
            ->select('services.id as service_id', 'services.name as service_name')
            ->selectRaw('COUNT(students.id) as student_count')
            ->groupBy('services.id', 'services.name')
            ->orderBy('services.name')
            ->get()
            ->map(static fn (Student $student): array => [
                'serviceId' => (int) $student->service_id,
                'serviceName' => $student->service_name,
                'studentCount' => (int) $student->student_count,
            ]);

        $studentsByGrade = Student::query()
            ->join('grades', 'students.grade_id', '=', 'grades.id')
            ->join('services', 'grades.service_id', '=', 'services.id')
            ->whereIn('services.id', $serviceIds)
            ->select(
                'grades.id as grade_id',
                'grades.name as grade_name',
                'grades.service_id',
                'services.name as service_name'
            )
            ->selectRaw('COUNT(students.id) as student_count')
            ->groupBy('grades.id', 'grades.name', 'grades.service_id', 'services.name')
            ->orderBy('services.name')
            ->orderBy('grades.level')
            ->get()
            ->map(static fn (Student $student): array => [
                'gradeId' => (int) $student->grade_id,
                'gradeName' => $student->grade_name,
                'serviceId' => (int) $student->service_id,
                'serviceName' => $student->service_name,
                'studentCount' => (int) $student->student_count,
            ]);

        $currentWeekAttendanceCounts = Attendance::query()
            ->whereHas(
                'student.grade',
                fn ($query) => $query->whereIn('service_id', $serviceIds)
            )
            ->whereDate('week_start', $weekStart->toDateString())
            ->whereIn('status', ['present', 'absent'])
            ->select('status')
            ->selectRaw('COUNT(*) as attendance_count')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(static fn (Attendance $attendance): array => [
                $attendance->status => (int) $attendance->attendance_count,
            ]);

        $recentWeeklyAttendanceSummary = Attendance::query()
            ->whereHas(
                'student.grade',
                fn ($query) => $query->whereIn('service_id', $serviceIds)
            )
            ->whereDate('week_start', '>=', $recentWeeksStart->toDateString())
            ->whereDate('week_start', '<=', $weekStart->toDateString())
            ->select('week_start', 'status')
            ->selectRaw('COUNT(*) as attendance_count')
            ->groupBy('week_start', 'status')
            ->orderBy('week_start')
            ->orderBy('status')
            ->get()
            ->map(static fn (Attendance $attendance): array => [
                'weekStart' => $attendance->week_start->toDateString(),
                'weekEnd' => AttendanceWeek::endFromStart($attendance->week_start)->toDateString(),
                'status' => $attendance->status,
                'count' => (int) $attendance->attendance_count,
            ]);

        return [
            'totalStudents' => Student::query()
                ->whereHas('grade', fn ($query) => $query->whereIn('service_id', $serviceIds))
                ->count(),
            'studentsByService' => $studentsByService,
            'studentsByGrade' => $studentsByGrade,
            'currentWeekAttendance' => [
                'present' => $currentWeekAttendanceCounts->get('present', 0),
                'absent' => $currentWeekAttendanceCounts->get('absent', 0),
            ],
            'recentWeeklyAttendanceSummary' => $recentWeeklyAttendanceSummary,
        ];
    }

    /**
     * Build the full admin dashboard, which includes all shared stats
     * plus admin-only servant and service-breakdown counts.
     *
     * @param  Collection<int, int>  $serviceIds
     * @return array{
     *     totalStudents: int,
     *     studentsByService: Collection<int, array{serviceId: int, serviceName: string, studentCount: int}>,
     *     studentsByGrade: Collection<int, array{gradeId: int, gradeName: string, serviceId: int, serviceName: string, studentCount: int}>,
     *     currentWeekAttendance: array{present: int, absent: int},
     *     recentWeeklyAttendanceSummary: Collection<int, array{weekStart: string, weekEnd: string, status: string, count: int}>,
     *     preparatoryStudents: int,
     *     secondaryStudents: int,
     *     totalServants: int,
     *     preparatoryServants: int,
     *     secondaryServants: int,
     *     dualServiceServants: int,
     *     totalActiveAccounts: int
     * }
     */
    private function buildAdminDashboard(Collection $serviceIds): array
    {
        $sharedDashboard = $this->buildSharedDashboard($serviceIds);

        $servantQuery = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'Servant'));
        $preparatoryServiceId = $serviceIds->isNotEmpty()
            ? Service::query()->where('slug', 'preparatory')->value('id')
            : null;
        $secondaryServiceId = $serviceIds->isNotEmpty()
            ? Service::query()->where('slug', 'secondary')->value('id')
            : null;

        return [
            ...$sharedDashboard,
            'totalStudents' => Student::query()->count(),
            'preparatoryStudents' => $preparatoryServiceId === null
                ? 0
                : Student::query()->whereHas(
                    'grade',
                    fn ($query) => $query->where('service_id', $preparatoryServiceId)
                )->count(),
            'secondaryStudents' => $secondaryServiceId === null
                ? 0
                : Student::query()->whereHas(
                    'grade',
                    fn ($query) => $query->where('service_id', $secondaryServiceId)
                )->count(),
            'totalServants' => (clone $servantQuery)->count(),
            'preparatoryServants' => $preparatoryServiceId === null
                ? 0
                : (clone $servantQuery)->whereHas(
                    'services',
                    fn ($query) => $query->whereKey($preparatoryServiceId)
                )->count(),
            'secondaryServants' => $secondaryServiceId === null
                ? 0
                : (clone $servantQuery)->whereHas(
                    'services',
                    fn ($query) => $query->whereKey($secondaryServiceId)
                )->count(),
            'dualServiceServants' => $preparatoryServiceId === null || $secondaryServiceId === null
                ? 0
                : (clone $servantQuery)
                    ->whereHas('services', fn ($query) => $query->whereKey($preparatoryServiceId))
                    ->whereHas('services', fn ($query) => $query->whereKey($secondaryServiceId))
                    ->count(),
            'totalActiveAccounts' => User::query()
                ->where('is_active', true)
                ->count(),
        ];
    }
}
