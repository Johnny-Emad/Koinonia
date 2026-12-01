<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Service;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GradeController extends Controller
{
    private const GRADE_NAMES = [
        'preparatory' => [
            1 => 'أولى إعدادي',
            2 => 'تانية إعدادي',
            3 => 'تالتة إعدادي',
        ],
        'secondary' => [
            1 => 'أولى ثانوي',
            2 => 'تانية ثانوي',
            3 => 'تالتة ثانوي',
        ],
    ];

    public function index(): View
    {
        $services = Service::query()
            ->with([
                'grades' => function (HasMany $grades): void {
                    $grades->orderBy('level');
                },
            ])
            ->orderBy('name')
            ->get();

        return view('admin.grades.index', ['services' => $services]);
    }

    public function create(): View
    {
        return view('admin.grades.create', [
            'grade' => new Grade,
            'services' => Service::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'level' => [
                'required',
                'integer',
                'between:1,3',
                Rule::unique('grades', 'level')->where('service_id', $request->input('service_id')),
            ],
        ], [
            'service_id.required' => 'يرجى اختيار الخدمة.',
            'service_id.exists' => 'الخدمة المحددة غير موجودة.',
            'level.required' => 'يرجى اختيار المستوى.',
            'level.integer' => 'يجب أن يكون المستوى رقمًا صحيحًا.',
            'level.between' => 'يجب أن يكون المستوى بين 1 و3.',
            'level.unique' => 'يوجد مستوى بهذا الرقم ضمن الخدمة المحددة.',
        ]);

        $service = Service::query()->findOrFail($validated['service_id']);
        $level = (int) $validated['level'];

        $service->grades()->create([
            'name' => $this->gradeName($service, $level),
            'level' => $level,
        ]);

        return redirect()
            ->route('admin.grades.index')
            ->with('success', 'تم إنشاء الصف بنجاح.');
    }

    public function edit(Grade $grade): View
    {
        return view('admin.grades.edit', [
            'grade' => $grade,
            'services' => Service::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Grade $grade): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'level' => [
                'required',
                'integer',
                'between:1,3',
                Rule::unique('grades', 'level')
                    ->where('service_id', $request->input('service_id'))
                    ->ignore($grade),
            ],
        ], [
            'service_id.required' => 'يرجى اختيار الخدمة.',
            'service_id.exists' => 'الخدمة المحددة غير موجودة.',
            'level.required' => 'يرجى اختيار المستوى.',
            'level.integer' => 'يجب أن يكون المستوى رقمًا صحيحًا.',
            'level.between' => 'يجب أن يكون المستوى بين 1 و3.',
            'level.unique' => 'يوجد مستوى بهذا الرقم ضمن الخدمة المحددة.',
        ]);

        $service = Service::query()->findOrFail($validated['service_id']);
        $level = (int) $validated['level'];
        $grade->fill([
            'name' => $this->gradeName($service, $level),
            'level' => $level,
        ]);
        $service->grades()->save($grade);

        return redirect()
            ->route('admin.grades.index')
            ->with('success', 'تم تحديث الصف بنجاح.');
    }

    private function gradeName(Service $service, int $level): string
    {
        $serviceIdentity = Str::lower($service->slug.' '.$service->name);

        if (Str::contains($serviceIdentity, ['preparatory', 'إعدادي'])) {
            return self::GRADE_NAMES['preparatory'][$level];
        }

        if (Str::contains($serviceIdentity, ['secondary', 'ثانوي'])) {
            return self::GRADE_NAMES['secondary'][$level];
        }

        return match ($level) {
            1 => 'الصف الأول',
            2 => 'الصف الثاني',
            3 => 'الصف الثالث',
        };
    }
}
