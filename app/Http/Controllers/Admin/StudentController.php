<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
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

        if (! empty($validatedFilters['status'])) {
            $query->where('status', $validatedFilters['status']);
        }

        $services = Service::query()->whereIn('id', $serviceIds)->orderBy('name')->get();
        $gradeQuery = Grade::query()
            ->with('service')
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
        ]);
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
            ->with('success', 'تم إنشاء الطالب بنجاح.');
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
            ->with('success', 'تم تحديث بيانات الطالب بنجاح.');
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
