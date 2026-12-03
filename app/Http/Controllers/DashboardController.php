<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $serviceIds = $user->accessibleServiceIds();

        $today = today();
        $todayDate = $today->toDateString();
        $tomorrowDate = $today->copy()->addDay()->toDateString();
        $weekStartDate = $today->copy()->subDays(6)->toDateString();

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

        $activeStudentsByService = Student::query()
            ->join('grades', 'students.grade_id', '=', 'grades.id')
            ->join('services', 'grades.service_id', '=', 'services.id')
            ->whereIn('services.id', $serviceIds)
            ->where('students.status', 'active')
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

        $activeStudentsByGrade = Student::query()
            ->join('grades', 'students.grade_id', '=', 'grades.id')
            ->join('services', 'grades.service_id', '=', 'services.id')
            ->whereIn('services.id', $serviceIds)
            ->where('students.status', 'active')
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

        $todayAttendanceCounts = Attendance::query()
            ->whereHas(
                'student.grade',
                fn ($query) => $query->whereIn('service_id', $serviceIds)
            )
            ->where('attendance_date', '>=', $todayDate)
            ->where('attendance_date', '<', $tomorrowDate)
            ->whereIn('status', ['present', 'absent'])
            ->select('status')
            ->selectRaw('COUNT(*) as attendance_count')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(static fn (Attendance $attendance): array => [
                $attendance->status => (int) $attendance->attendance_count,
            ]);

        $recentAttendanceSummary = Attendance::query()
            ->whereHas(
                'student.grade',
                fn ($query) => $query->whereIn('service_id', $serviceIds)
            )
            ->where('attendance_date', '>=', $weekStartDate)
            ->where('attendance_date', '<', $tomorrowDate)
            ->select('attendance_date', 'status')
            ->selectRaw('COUNT(*) as attendance_count')
            ->groupBy('attendance_date', 'status')
            ->orderBy('attendance_date')
            ->orderBy('status')
            ->get()
            ->map(static fn (Attendance $attendance): array => [
                'date' => $attendance->attendance_date->toDateString(),
                'status' => $attendance->status,
                'count' => (int) $attendance->attendance_count,
            ]);

        $dashboard = [
            'totalStudents' => Student::query()
                ->whereHas('grade', fn ($query) => $query->whereIn('service_id', $serviceIds))
                ->count(),
            'studentsByService' => $studentsByService,
            'todayAttendance' => [
                'present' => $todayAttendanceCounts->get('present', 0),
                'absent' => $todayAttendanceCounts->get('absent', 0),
            ],
            'recentAttendanceSummary' => $recentAttendanceSummary,
        ];

        if (! $user->isAdmin()) {
            return view('dashboard', [
                'servantDashboard' => $dashboard,
            ]);
        }

        $servantQuery = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'Servant'));
        $preparatoryServiceId = $serviceIds->isNotEmpty()
            ? Service::query()->where('slug', 'preparatory')->value('id')
            : null;
        $secondaryServiceId = $serviceIds->isNotEmpty()
            ? Service::query()->where('slug', 'secondary')->value('id')
            : null;

        return view('dashboard', [
            'adminDashboard' => [
                ...$dashboard,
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
                'totalActiveStudents' => Student::query()
                    ->where('status', 'active')
                    ->count(),
                'totalActiveAccounts' => User::query()
                    ->where('is_active', true)
                    ->count(),
                'activeStudentsByService' => $activeStudentsByService,
                'activeStudentsByGrade' => $activeStudentsByGrade,
            ],
        ]);
    }
}
