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
use App\Support\AttendanceWeek;
use Illuminate\Database\UniqueConstraintViolationException;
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
            'week_start' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $weekStart = AttendanceWeek::startFrom($filters['week_start'] ?? today());
        $weekEnd = AttendanceWeek::endFromStart($weekStart);
        $filters['week_start'] = $weekStart->toDateString();
        $serviceIds = $user->accessibleServiceIds();

        $attendancesQuery = Attendance::query()
            ->with(['student.grade.service', 'recordedBy'])
            ->whereHas(
                'student.grade',
                fn ($query) => $query->whereIn('service_id', $serviceIds)
            )
            ->where('week_start', '>=', $weekStart->toDateString())
            ->where('week_start', '<', $weekStart->addDay()->toDateString())
            ->orderBy('student_id')
            ->orderByDesc('id');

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
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'canRecordAttendance' => $user->isAdmin() || today()->dayOfWeekIso === 5,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeServiceFilter($user, $request->input('service_id'));
        $this->authorizeGradeFilter($user, $request->input('grade_id'));

        if (! $user->isAdmin() && today()->dayOfWeekIso !== 5) {
            return redirect()
                ->route('admin.attendance.index')
                ->withErrors(['week_start' => 'يمكن للخدام تسجيل الحضور يوم الجمعة فقط.']);
        }

        $gradeRule = Rule::exists('grades', 'id');

        if ($request->filled('service_id')
            && (is_int($request->input('service_id')) || is_string($request->input('service_id')))) {
            $gradeRule->where('service_id', $request->input('service_id'));
        }

        $filters = $request->validate([
            'service_id' => ['nullable', 'required_with:grade_id', 'integer', 'exists:services,id'],
            'grade_id' => ['nullable', 'integer', $gradeRule],
            'week_start' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $serviceIds = $user->accessibleServiceIds();

        $weekStart = AttendanceWeek::startFrom($filters['week_start'] ?? today());

        if (! $user->isAdmin() && ! $weekStart->isSameDay(AttendanceWeek::currentStart())) {
            return redirect()
                ->route('admin.attendance.index')
                ->withErrors(['week_start' => 'يمكن للخدام تسجيل الحضور للأسبوع الحالي فقط.']);
        }

        $weekEnd = AttendanceWeek::endFromStart($weekStart);
        $filters['week_start'] = $weekStart->toDateString();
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
                ->where('week_start', '>=', $weekStart->toDateString())
                ->where('week_start', '<', $weekStart->addDay()->toDateString())
                ->whereHas(
                    'student',
                    fn ($query) => $query->where('grade_id', $grade->id)
                )
                ->orderBy('student_id')
                ->get();

            $students = Student::query()
                ->where('grade_id', $grade->id)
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
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'filters' => $filters,
        ]);
    }

    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $studentIds = collect($validated['attendance'])
            ->pluck('student_id')
            ->map(fn (int|string $studentId): int => (int) $studentId);
        $weekStart = AttendanceWeek::startFrom($validated['week_start']);

        try {
            DB::transaction(function () use ($request, $validated, $studentIds, $weekStart): void {
                Grade::query()
                    ->whereKey($validated['grade_id'])
                    ->where('service_id', $validated['service_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $eligibleStudentIds = Student::query()
                    ->whereIn('id', $studentIds)
                    ->where('grade_id', $validated['grade_id'])
                    ->lockForUpdate()
                    ->pluck('id')
                    ->map(fn (int $studentId): int => $studentId);

                if ($studentIds->diff($eligibleStudentIds)->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'attendance' => 'يجب أن يكون جميع المخدومين المختارين غير محذوفين ومنتمين إلى الصف المحدد.',
                    ]);
                }

                $existingStudentIds = Attendance::query()
                    ->where('week_start', '>=', $weekStart->toDateString())
                    ->where('week_start', '<', $weekStart->addDay()->toDateString())
                    ->whereIn('student_id', $studentIds)
                    ->pluck('student_id');

                if ($existingStudentIds->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'attendance' => 'تم تسجيل حضور بعض المخدومين بالفعل لهذا الأسبوع. راجع السجلات الحالية.',
                    ]);
                }

                foreach ($validated['attendance'] as $entry) {
                    Attendance::create([
                        'student_id' => $entry['student_id'],
                        'attendance_date' => AttendanceWeek::endFromStart($validated['week_start'])->toDateString(),
                        'week_start' => $validated['week_start'],
                        'status' => $entry['status'],
                        'recorded_by' => $request->user()->id,
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'attendance' => 'تم تسجيل حضور بعض المخدومين لهذا الأسبوع بالفعل. راجع السجلات الحالية.',
            ]);
        }

        return redirect()
            ->route('admin.attendance.create', [
                'service_id' => $validated['service_id'],
                'grade_id' => $validated['grade_id'],
                'week_start' => $validated['week_start'],
            ])
            ->with('success', 'تم تسجيل الحضور بنجاح.');
    }

    public function edit(Request $request, Attendance $attendance): View|RedirectResponse
    {
        $attendance->loadMissing('student.grade');
        $user = $request->user();
        abort_unless($user->hasServiceAccess($attendance->student->grade->service_id), 403);

        if (! $user->isAdmin() && today()->dayOfWeekIso !== 5) {
            return redirect()
                ->route('admin.attendance.index')
                ->withErrors(['status' => 'يمكن للخدام تعديل الحضور يوم الجمعة فقط.']);
        }

        if (! $user->isAdmin() && ! $attendance->week_start->isSameDay(AttendanceWeek::currentStart())) {
            return redirect()
                ->route('admin.attendance.index')
                ->withErrors(['status' => 'يمكن للخدام تعديل حضور الأسبوع الحالي فقط.']);
        }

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
                'week_start' => $attendance->week_start->toDateString(),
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
