<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeServiceFilter($user, $request->input('service_id'));
        $this->authorizeGradeFilter($user, $request->input('grade_id'));

        $gradeRule = Rule::exists('grades', 'id');

        if ($request->filled('service_id')
            && (is_int($request->input('service_id')) || is_string($request->input('service_id')))) {
            $gradeRule->where('service_id', $request->input('service_id'));
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'grade_id' => ['nullable', 'integer', $gradeRule],
            'attendance_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $serviceIds = $user->accessibleServiceIds();

        $attendancesQuery = Attendance::query()
            ->with(['student.grade.service', 'recordedBy'])
            ->whereHas(
                'student.grade',
                fn ($query) => $query->whereIn('service_id', $serviceIds)
            )
            ->orderByDesc('attendance_date')
            ->orderBy('student_id');

        if (! empty($filters['attendance_date'])) {
            $attendancesQuery->whereDate('attendance_date', $filters['attendance_date']);
        }

        if (! empty($filters['service_id'])) {
            $attendancesQuery->whereHas(
                'student.grade',
                fn ($query) => $query->where('service_id', $filters['service_id'])
            );
        }

        if (! empty($filters['grade_id'])) {
            $attendancesQuery->whereHas(
                'student',
                fn ($query) => $query->where('grade_id', $filters['grade_id'])
            );
        }

        if (! empty($filters['search'])) {
            $attendancesQuery->whereHas(
                'student',
                fn ($query) => $query->where('full_name', 'like', '%'.$filters['search'].'%')
            );
        }

        $gradesQuery = Grade::query()
            ->with('service')
            ->whereIn('service_id', $serviceIds)
            ->orderBy('level');

        if (! empty($filters['service_id'])) {
            $gradesQuery->where('service_id', $filters['service_id']);
        }

        return view('admin.attendance.index', [
            'attendances' => $attendancesQuery->paginate(20)->withQueryString(),
            'services' => Service::query()->whereIn('id', $serviceIds)->orderBy('name')->get(),
            'grades' => $gradesQuery->get(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $this->authorizeServiceFilter($user, $request->input('service_id'));
        $this->authorizeGradeFilter($user, $request->input('grade_id'));

        $gradeRule = Rule::exists('grades', 'id');

        if ($request->filled('service_id')
            && (is_int($request->input('service_id')) || is_string($request->input('service_id')))) {
            $gradeRule->where('service_id', $request->input('service_id'));
        }

        $filters = $request->validate([
            'service_id' => ['nullable', 'required_with:grade_id', 'integer', 'exists:services,id'],
            'grade_id' => ['nullable', 'integer', $gradeRule],
            'attendance_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $serviceIds = $user->accessibleServiceIds();

        $attendanceDate = $filters['attendance_date'] ?? today()->toDateString();
        $grade = null;
        $students = collect();
        $existingAttendances = collect();

        if (! empty($filters['grade_id'])) {
            $grade = Grade::query()
                ->with('service')
                ->where('service_id', $filters['service_id'])
                ->findOrFail($filters['grade_id']);

            $existingAttendances = Attendance::query()
                ->with('student')
                ->whereDate('attendance_date', $attendanceDate)
                ->whereHas(
                    'student',
                    fn ($query) => $query->where('grade_id', $grade->id)
                )
                ->orderBy('student_id')
                ->get();

            $students = Student::query()
                ->where('grade_id', $grade->id)
                ->where('status', 'active')
                ->whereNotIn('id', $existingAttendances->pluck('student_id'))
                ->orderBy('full_name')
                ->get();
        }

        $gradesQuery = Grade::query()
            ->with('service')
            ->whereIn('service_id', $serviceIds)
            ->orderBy('level');

        if (! empty($filters['service_id'])) {
            $gradesQuery->where('service_id', $filters['service_id']);
        }

        return view('admin.attendance.create', [
            'services' => Service::query()->whereIn('id', $serviceIds)->orderBy('name')->get(),
            'grades' => $gradesQuery->get(),
            'grade' => $grade,
            'students' => $students,
            'existingAttendances' => $existingAttendances,
            'attendanceDate' => $attendanceDate,
            'filters' => $filters,
        ]);
    }

    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $studentIds = collect($validated['attendance'])
            ->pluck('student_id')
            ->map(fn (int|string $studentId): int => (int) $studentId);

        DB::transaction(function () use ($request, $validated, $studentIds): void {
            Grade::query()
                ->whereKey($validated['grade_id'])
                ->where('service_id', $validated['service_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $eligibleStudentIds = Student::query()
                ->whereIn('id', $studentIds)
                ->where('grade_id', $validated['grade_id'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->pluck('id')
                ->map(fn (int $studentId): int => $studentId);

            if ($studentIds->diff($eligibleStudentIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'attendance' => 'يجب أن يكون جميع الطلاب المختارين نشطين ومنتمين إلى الصف المحدد.',
                ]);
            }

            $existingStudentIds = Attendance::query()
                ->whereDate('attendance_date', $validated['attendance_date'])
                ->whereIn('student_id', $studentIds)
                ->pluck('student_id');

            if ($existingStudentIds->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'attendance' => 'تم تسجيل حضور بعض الطلاب بالفعل في هذا التاريخ. راجع السجلات الحالية.',
                ]);
            }

            foreach ($validated['attendance'] as $entry) {
                Attendance::create([
                    'student_id' => $entry['student_id'],
                    'attendance_date' => $validated['attendance_date'],
                    'status' => $entry['status'],
                    'recorded_by' => $request->user()->id,
                ]);
            }
        });

        return redirect()
            ->route('admin.attendance.create', [
                'service_id' => $validated['service_id'],
                'grade_id' => $validated['grade_id'],
                'attendance_date' => $validated['attendance_date'],
            ])
            ->with('success', 'تم تسجيل الحضور بنجاح.');
    }

    public function edit(Request $request, Attendance $attendance): View
    {
        $attendance->loadMissing('student.grade');
        abort_unless($request->user()->hasServiceAccess($attendance->student->grade->service_id), 403);
        $attendance->load(['student.grade.service', 'recordedBy']);

        return view('admin.attendance.edit', [
            'attendance' => $attendance,
        ]);
    }

    public function update(UpdateAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        $attendance->load('student.grade');
        $attendance->update([
            'status' => $request->validated('status'),
            'recorded_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.attendance.index', [
                'service_id' => $attendance->student->grade->service_id,
                'grade_id' => $attendance->student->grade_id,
                'attendance_date' => $attendance->attendance_date->toDateString(),
            ])
            ->with('success', 'تم تحديث سجل الحضور بنجاح.');
    }

    private function authorizeServiceFilter(User $user, mixed $serviceId): void
    {
        if (is_int($serviceId) || is_string($serviceId)) {
            $service = Service::query()->find($serviceId);

            if ($service) {
                abort_unless($user->hasServiceAccess($service->id), 403);
            }
        }
    }

    private function authorizeGradeFilter(User $user, mixed $gradeId): void
    {
        if (is_int($gradeId) || is_string($gradeId)) {
            $grade = Grade::query()->find($gradeId);

            if ($grade) {
                abort_unless($user->hasServiceAccess($grade->service_id), 403);
            }
        }
    }
}
