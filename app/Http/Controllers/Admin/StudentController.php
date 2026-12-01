<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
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

        $query = Student::query()
            ->with(['grade.service'])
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

        $services = Service::query()->orderBy('name')->get();
        $gradeQuery = Grade::query()->with('service')->orderBy('level');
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

    public function create(): View
    {
        return view('admin.students.create', [
            'student' => new Student,
            'grades' => Grade::query()->with('service')->orderBy('level')->get(),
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

    public function show(Student $student): View
    {
        $student->load('grade.service');

        return view('admin.students.show', [
            'student' => $student,
            'previousStudent' => Student::query()->whereKeyNot($student->getKey())->where('id', '<', $student->id)->orderByDesc('id')->first(),
            'nextStudent' => Student::query()->whereKeyNot($student->getKey())->where('id', '>', $student->id)->orderBy('id')->first(),
        ]);
    }

    public function edit(Student $student): View
    {
        $student->load('grade.service');

        return view('admin.students.edit', [
            'student' => $student,
            'grades' => Grade::query()->with('service')->orderBy('level')->get(),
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

    public function photo(Student $student): BinaryFileResponse
    {
        abort_if(! $student->profile_photo_path, 404);

        $path = Storage::disk('local')->path($student->profile_photo_path);
        abort_unless(is_file($path), 404);

        return response()->file($path);
    }
}
