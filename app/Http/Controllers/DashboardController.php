<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use App\Support\AttendanceWeek;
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
            'totalStudents' => $studentsByService->sum('studentCount'),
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

        $serviceIdBySlug = Service::query()
            ->whereIn('slug', ['preparatory', 'secondary'])
            ->pluck('id', 'slug');
        $preparatoryServiceId = $serviceIdBySlug->get('preparatory');
        $secondaryServiceId = $serviceIdBySlug->get('secondary');

        $studentsByService = $sharedDashboard['studentsByService'];
        $studentCountForService = static fn (?int $serviceId): int => $serviceId === null
            ? 0
            : (int) ($studentsByService->firstWhere('serviceId', $serviceId)['studentCount'] ?? 0);

        $servants = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'Servant'))
            ->with('services:id')
            ->get(['id']);
        $servantHasService = static fn (User $servant, ?int $serviceId): bool => $serviceId !== null
            && $servant->services->contains('id', $serviceId);

        return [
            ...$sharedDashboard,
            'preparatoryStudents' => $studentCountForService($preparatoryServiceId),
            'secondaryStudents' => $studentCountForService($secondaryServiceId),
            'totalServants' => $servants->count(),
            'preparatoryServants' => $servants
                ->filter(fn (User $servant): bool => $servantHasService($servant, $preparatoryServiceId))
                ->count(),
            'secondaryServants' => $servants
                ->filter(fn (User $servant): bool => $servantHasService($servant, $secondaryServiceId))
                ->count(),
            'dualServiceServants' => $servants
                ->filter(fn (User $servant): bool => $servantHasService($servant, $preparatoryServiceId)
                    && $servantHasService($servant, $secondaryServiceId))
                ->count(),
            'totalActiveAccounts' => User::query()
                ->where('is_active', true)
                ->count(),
        ];
    }
}
