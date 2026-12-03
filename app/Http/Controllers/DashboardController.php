<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        if (! $request->user()->hasRole('Admin')) {
            return view('dashboard');
        }

        $today = today();
        $todayDate = $today->toDateString();
        $tomorrowDate = $today->copy()->addDay()->toDateString();
        $weekStartDate = $today->copy()->subDays(6)->toDateString();

        $activeStudentsByService = Student::query()
            ->join('grades', 'students.grade_id', '=', 'grades.id')
            ->join('services', 'grades.service_id', '=', 'services.id')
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

        return view('dashboard', [
            'adminDashboard' => [
                'totalActiveStudents' => Student::query()
                    ->where('status', 'active')
                    ->count(),
                'totalActiveAccounts' => User::query()
                    ->where('is_active', true)
                    ->count(),
                'activeStudentsByService' => $activeStudentsByService,
                'activeStudentsByGrade' => $activeStudentsByGrade,
                'todayAttendance' => [
                    'present' => $todayAttendanceCounts->get('present', 0),
                    'absent' => $todayAttendanceCounts->get('absent', 0),
                ],
                'recentAttendanceSummary' => $recentAttendanceSummary,
            ],
        ]);
    }
}
