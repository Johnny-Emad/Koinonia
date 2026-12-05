<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use App\Support\AttendanceWeek;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $serviceIds = $user->accessibleServiceIds();

        if (! $user->isAdmin()) {
            $servantDashboard = $this->buildSharedDashboard($serviceIds);

            return view('dashboard', ['servantDashboard' => $servantDashboard]);
        }

        $adminDashboard = $this->buildAdminDashboard($serviceIds);

        return view('dashboard', ['adminDashboard' => $adminDashboard]);
    }

    /**
     * Build the shared dashboard data, scoped to the given service IDs.
     * Used as-is for servants; merged into the admin dashboard for admins.
     *
     * @param  Collection<int, int>  $serviceIds
     * @return array{
     *     totalStudents: int,
     *     preparatoryStudents: int,
     *     secondaryStudents: int,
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

        $studentCountsByService = Student::query()
            ->join('grades', 'students.grade_id', '=', 'grades.id')
            ->join('services', 'grades.service_id', '=', 'services.id')
            ->whereIn('services.id', $serviceIds)
            ->select(
                'services.id as service_id',
                'services.slug as service_slug',
                'services.name as service_name'
            )
            ->selectRaw('COUNT(students.id) as student_count')
            ->groupBy('services.id', 'services.slug', 'services.name')
            ->orderBy('services.name')
            ->get();
        $studentsByServiceSlug = $studentCountsByService->keyBy('service_slug');
        $studentsByService = $studentCountsByService->map(static fn (Student $student): array => [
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

        $recentWeeklyAttendanceRecords = Attendance::query()
            ->whereHas('student.grade', fn ($query) => $query->whereIn('service_id', $serviceIds))
            ->where('week_start', '>=', $recentWeeksStart->toDateString())
            ->where('week_start', '<', $weekStart->addDay()->toDateString())
            ->select('week_start', 'status')
            ->selectRaw('COUNT(*) as attendance_count')
            ->groupBy('week_start', 'status')
            ->orderBy('week_start')
            ->orderBy('status')
            ->get();
        $currentWeekAttendanceCounts = $recentWeeklyAttendanceRecords
            ->filter(static fn (Attendance $attendance): bool => $attendance->week_start->toDateString() === $weekStart->toDateString()
                && in_array($attendance->status, ['present', 'absent'], true))
            ->mapWithKeys(static fn (Attendance $attendance): array => [
                $attendance->status => (int) $attendance->attendance_count,
            ]);

        $recentWeeklyAttendanceSummary = $recentWeeklyAttendanceRecords->map(static fn (Attendance $attendance): array => [
            'weekStart' => $attendance->week_start->toDateString(),
            'weekEnd' => AttendanceWeek::endFromStart($attendance->week_start)->toDateString(),
            'status' => $attendance->status,
            'count' => (int) $attendance->attendance_count,
        ]);

        return [
            'totalStudents' => (int) $studentCountsByService->sum('student_count'),
            'preparatoryStudents' => (int) ($studentsByServiceSlug->get('preparatory')?->student_count ?? 0),
            'secondaryStudents' => (int) ($studentsByServiceSlug->get('secondary')?->student_count ?? 0),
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

        $servantCounts = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'Servant'))
            ->leftJoin('service_user as preparatory_pivot', 'users.id', '=', 'preparatory_pivot.user_id')
            ->leftJoin('services as preparatory_service', function (JoinClause $join): void {
                $join->on('preparatory_pivot.service_id', '=', 'preparatory_service.id')
                    ->where('preparatory_service.slug', 'preparatory');
            })
            ->leftJoin('service_user as secondary_pivot', 'users.id', '=', 'secondary_pivot.user_id')
            ->leftJoin('services as secondary_service', function (JoinClause $join): void {
                $join->on('secondary_pivot.service_id', '=', 'secondary_service.id')
                    ->where('secondary_service.slug', 'secondary');
            })
            ->selectRaw('COUNT(DISTINCT users.id) as total_servants')
            ->selectRaw('COUNT(DISTINCT CASE WHEN preparatory_service.id IS NOT NULL THEN users.id END) as preparatory_servants')
            ->selectRaw('COUNT(DISTINCT CASE WHEN secondary_service.id IS NOT NULL THEN users.id END) as secondary_servants')
            ->selectRaw('COUNT(DISTINCT CASE WHEN preparatory_service.id IS NOT NULL AND secondary_service.id IS NOT NULL THEN users.id END) as dual_service_servants')
            ->first();

        return [
            ...$sharedDashboard,
            'totalServants' => (int) $servantCounts->total_servants,
            'preparatoryServants' => (int) $servantCounts->preparatory_servants,
            'secondaryServants' => (int) $servantCounts->secondary_servants,
            'dualServiceServants' => (int) $servantCounts->dual_service_servants,
            'totalActiveAccounts' => User::query()
                ->where('is_active', true)
                ->count(),
        ];
    }
}
