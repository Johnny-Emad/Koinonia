<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteStudentRequest;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $validatedFilters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
        ]);

        $user = $request->user();
        $serviceIds = $user->accessibleServiceIds();
        $this->authorizeServiceFilter($user, $validatedFilters['service_id'] ?? null);
        $this->authorizeGradeFilter($user, $validatedFilters['grade_id'] ?? null);

        $query = Student::query()
            ->with(['grade.service'])
            ->whereHas('grade', fn ($grades) => $grades->whereIn('service_id', $serviceIds))
            ->orderBy('full_name');

        if (! empty($validatedFilters['search'])) {
            $query->where('full_name', 'like', '%'.$validatedFilters['search'].'%');
        }

        if (! empty($validatedFilters['service_id'])) {
            $serviceId = (int) $validatedFilters['service_id'];
            $query->whereHas('grade', fn ($grades) => $grades->where('service_id', $serviceId));
        }

        if (! empty($validatedFilters['grade_id'])) {
            $gradeId = (int) $validatedFilters['grade_id'];
            $query->where('grade_id', $gradeId);

            if (! empty($validatedFilters['service_id'])) {
                $query->whereHas('grade', fn ($grades) => $grades
                    ->where('id', $gradeId)
                    ->where('service_id', (int) $validatedFilters['service_id']));
            }
        }

        $services = Service::query()->whereIn('id', $serviceIds)->orderBy('name')->get();
        $gradeQuery = Grade::query()
            ->whereIn('service_id', $serviceIds)
            ->orderBy('level');
        if (! empty($validatedFilters['service_id'])) {
            $gradeQuery->where('service_id', (int) $validatedFilters['service_id']);
        }

        return view('admin.students.index', [
            'students' => $query->paginate(15)->withQueryString(),
            'services' => $services,
            'grades' => $gradeQuery->get(),
            'filters' => $validatedFilters,
            'undoStudents' => $this->availableUndoStudents($request),
        ]);
    }

    public function confirmDestroy(Request $request, Student $student): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        return view('admin.students.confirm-destroy', [
            'student' => $student->load('grade.service'),
        ]);
    }

    public function destroy(DeleteStudentRequest $request, Student $student): RedirectResponse
    {
        $student->delete();

        $undoRecords = $request->session()->get('student_undo', []);
        if (! is_array($undoRecords)) {
            $undoRecords = [];
        }

        $undoRecords[(string) $student->getKey()] = $student->deleted_at->format('Y-m-d H:i:s');
        $request->session()->put('student_undo', $undoRecords);

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'تم حذف سجل المخدوم '.$student->full_name.' من القوائم المعتادة. يمكنك التراجع خلال 30 ثانية.');
    }

    public function deleted(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        return view('admin.students.deleted', [
            'students' => Student::onlyTrashed()
                ->with('grade.service')
                ->orderByDesc('deleted_at')
                ->paginate(15),
        ]);
    }

    public function undo(Request $request, int $studentId): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $undoRecords = $request->session()->get('student_undo', []);
        $deletedAt = is_array($undoRecords) ? ($undoRecords[(string) $studentId] ?? null) : null;
        $student = Student::withTrashed()->findOrFail($studentId);

        if (! is_string($deletedAt)
            || ! $student->trashed()
            || $student->deleted_at?->format('Y-m-d H:i:s') !== $deletedAt
            || ! now()->lt($student->deleted_at->copy()->addSeconds(30))) {
            $request->session()->forget('student_undo.'.$studentId);

            abort(404);
        }

        $student->restore();
        $request->session()->forget('student_undo.'.$studentId);

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'تمت استعادة سجل المخدوم '.$student->full_name.' بنجاح.');
    }

    public function restore(Request $request, int $studentId): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $student = Student::onlyTrashed()->findOrFail($studentId);
        $student->restore();
        $request->session()->forget('student_undo.'.$studentId);

        return redirect()
            ->route('admin.students.deleted')
            ->with('success', 'تمت استعادة سجل المخدوم '.$student->full_name.' بنجاح.');
    }

    public function create(Request $request): View
    {
        return view('admin.students.create', [
            'student' => new Student,
            'grades' => Grade::query()
                ->with('service')
                ->whereIn('service_id', $request->user()->accessibleServiceIds())
                ->orderBy('level')
                ->get(),
        ]);
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $validated = $request->safe()->except(['profile_photo']);

        if ($request->hasFile('profile_photo')) {
            $validated['profile_photo_path'] = $request->file('profile_photo')
                ->store('student-photos', 'local');
        }

        Student::create($validated);

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'تم إنشاء سجل المخدوم بنجاح.');
    }

    public function show(Request $request, Student $student): View
    {
        $this->authorizeStudent($request, $student);
        $student->load('grade.service');
        $serviceIds = $request->user()->accessibleServiceIds();

        return view('admin.students.show', [
            'student' => $student,
            'previousStudent' => Student::query()
                ->whereHas('grade', fn ($grades) => $grades->whereIn('service_id', $serviceIds))
                ->whereKeyNot($student->getKey())
                ->where('id', '<', $student->id)
                ->orderByDesc('id')
                ->first(),
            'nextStudent' => Student::query()
                ->whereHas('grade', fn ($grades) => $grades->whereIn('service_id', $serviceIds))
                ->whereKeyNot($student->getKey())
                ->where('id', '>', $student->id)
                ->orderBy('id')
                ->first(),
        ]);
    }

    public function edit(Request $request, Student $student): View
    {
        $this->authorizeStudent($request, $student);
        $student->load('grade.service');

        return view('admin.students.edit', [
            'student' => $student,
            'grades' => Grade::query()
                ->with('service')
                ->whereIn('service_id', $request->user()->accessibleServiceIds())
                ->orderBy('level')
                ->get(),
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $validated = $request->safe()->except(['profile_photo']);

        if ($request->hasFile('profile_photo')) {
            $newPath = $request->file('profile_photo')->store('student-photos', 'local');
            $oldPath = $student->profile_photo_path;

            $student->update(array_merge($validated, ['profile_photo_path' => $newPath]));

            if ($oldPath && $oldPath !== $newPath) {
                Storage::disk('local')->delete($oldPath);
            }
        } else {
            $student->update($validated);
        }

        return redirect()
            ->route('admin.students.edit', $student)
            ->with('success', 'تم تحديث بيانات المخدوم بنجاح.');
    }

    public function photo(Request $request, Student $student): BinaryFileResponse
    {
        $this->authorizeStudent($request, $student);
        abort_if(! $student->profile_photo_path, 404);

        $path = Storage::disk('local')->path($student->profile_photo_path);
        abort_unless(is_file($path), 404);

        return response()->file($path);
    }

    private function authorizeStudent(Request $request, Student $student): void
    {
        $student->loadMissing('grade');

        abort_unless($request->user()->hasServiceAccess($student->grade->service_id), 403);
    }

    /**
     * @return Collection<int, Student>
     */
    private function availableUndoStudents(Request $request): Collection
    {
        $undoRecords = $request->session()->get('student_undo', []);

        if (! is_array($undoRecords) || $undoRecords === []) {
            if (! is_array($undoRecords)) {
                $request->session()->forget('student_undo');
            }

            return collect();
        }

        $studentIds = collect(array_keys($undoRecords))
            ->filter(static fn (int|string $studentId): bool => ctype_digit((string) $studentId))
            ->map(static fn (int|string $studentId): int => (int) $studentId);
        $students = Student::withTrashed()
            ->with('grade')
            ->whereKey($studentIds)
            ->get()
            ->keyBy('id');
        $availableUndoRecords = [];
        $availableStudents = collect();

        foreach ($undoRecords as $studentId => $deletedAt) {
            if (! ctype_digit((string) $studentId) || ! is_string($deletedAt)) {
                continue;
            }

            $student = $students->get((int) $studentId);

            if (! $student
                || ! $student->trashed()
                || $student->deleted_at?->format('Y-m-d H:i:s') !== $deletedAt
                || ! now()->lt($student->deleted_at->copy()->addSeconds(30))) {
                continue;
            }

            $availableUndoRecords[(string) $studentId] = $deletedAt;
            $availableStudents->push($student);
        }

        $request->session()->put('student_undo', $availableUndoRecords);

        return $availableStudents;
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
