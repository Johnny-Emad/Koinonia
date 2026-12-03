@php $title = 'تسجيل الحضور'; @endphp

<x-layouts.app :title="$title">

    <header class="mb-6">
        <a href="{{ route('admin.attendance.index') }}"
           class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
            سجل الحضور
        </a>
        <h1 class="mt-2 text-2xl font-bold text-text-primary">تسجيل الحضور</h1>
    </header>

    @include('admin.students._feedback')

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="GET" action="{{ route('admin.attendance.create') }}"
        class="grid gap-4 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="service_id" class="mb-1 block text-sm font-medium text-text-secondary">الخدمة</label>
            <select id="service_id" name="service_id" required
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                <option value="">اختر الخدمة</option>
                @foreach ($services as $service)
                    <option value="{{ $service->id }}"
                        @selected((string) ($filters['service_id'] ?? '') === (string) $service->id)>
                        {{ __($service->name) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="grade_id" class="mb-1 block text-sm font-medium text-text-secondary">الصف</label>
            <select id="grade_id" name="grade_id"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                <option value="">اختر الصف</option>
                @foreach ($grades as $availableGrade)
                    <option value="{{ $availableGrade->id }}"
                        @selected((string) ($filters['grade_id'] ?? '') === (string) $availableGrade->id)>
                        {{ $availableGrade->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="week_start" class="mb-1 block text-sm font-medium text-text-secondary">أسبوع الحضور (يبدأ السبت)</label>
            <input id="week_start" name="week_start" type="date" required
                max="{{ today()->toDateString() }}" value="{{ $weekStart->toDateString() }}"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
        </div>
        <div class="flex items-end">
            <button type="submit"
                class="w-full rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-semibold text-white
                       shadow-brand transition hover:bg-brand-700">
                عرض المخدومين
            </button>
        </div>
    </form>

    <p class="mt-4 text-sm text-text-muted">
        أسبوع الحضور من السبت <bdi dir="ltr">{{ $weekStart->toDateString() }}</bdi>
        إلى الجمعة <bdi dir="ltr">{{ $weekEnd->toDateString() }}</bdi>
    </p>

    @if ($grade)
        <section class="mt-6 rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-text-primary">{{ __($grade->service->name) }} — {{ $grade->name }}</h2>
        </section>

        @if ($existingAttendances->isNotEmpty())
            <section class="mt-5 overflow-x-auto rounded-xl bg-white shadow-sm">
                <h2 class="px-6 pt-5 font-semibold text-text-primary">السجلات المسجلة مسبقًا</h2>
                <table class="mt-4 min-w-full divide-y divide-border text-start text-sm">
                    <thead class="bg-parchment-50 text-xs font-semibold tracking-wide text-text-muted">
                        <tr>
                            <th scope="col" class="px-6 py-3">المخدوم</th>
                            <th scope="col" class="px-6 py-3">الحالة</th>
                            <th scope="col" class="px-6 py-3"><span class="sr-only">الإجراء</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($existingAttendances as $attendance)
                            <tr>
                                <td class="px-6 py-4 font-medium text-text-primary">{{ $attendance->student->full_name }}</td>
                                <td class="px-6 py-4 text-text-secondary">
                                    {{ $attendance->status === 'present' ? 'حاضر' : 'غائب' }}
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.attendance.edit', $attendance) }}"
                                        class="font-medium text-brand-700 transition hover:text-brand-900">
                                        مراجعة أو تعديل
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @if ($students->isNotEmpty())
            <form method="POST" action="{{ route('admin.attendance.store') }}"
                class="mt-5 rounded-xl bg-white p-5 shadow-sm">
                @csrf
                <input type="hidden" name="service_id" value="{{ $grade->service_id }}">
                <input type="hidden" name="grade_id" value="{{ $grade->id }}">
                <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">

                <h2 class="font-semibold text-text-primary">المخدومون غير المسجلين</h2>
                <p class="mt-1 text-sm text-text-muted">اختر حاضرًا أو غائبًا لكل مخدوم قبل الحفظ.</p>

                <div class="mt-4 divide-y divide-border">
                    @foreach ($students as $index => $student)
                        <fieldset class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <legend class="font-medium text-text-primary">{{ $student->full_name }}</legend>
                            <input type="hidden" name="attendance[{{ $index }}][student_id]" value="{{ $student->id }}">
                            <div class="flex gap-5">
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="radio" name="attendance[{{ $index }}][status]" value="present" required
                                        @checked(old("attendance.$index.status") === 'present')
                                        class="border-border text-green-600 focus:ring-green-300">
                                    <span>حاضر</span>
                                </label>
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="radio" name="attendance[{{ $index }}][status]" value="absent" required
                                        @checked(old("attendance.$index.status") === 'absent')
                                        class="border-border text-red-600 focus:ring-red-300">
                                    <span>غائب</span>
                                </label>
                            </div>
                        </fieldset>
                    @endforeach
                </div>

                <button type="submit"
                    class="mt-5 rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white
                           shadow-brand transition hover:bg-brand-700 active:scale-[0.98]">
                    حفظ الحضور
                </button>
            </form>
        @elseif ($existingAttendances->isEmpty())
            <p class="mt-5 rounded-xl bg-white p-6 text-center text-text-muted">مفيش مخدومين في الصف ده.</p>
        @else
            <p class="mt-5 rounded-xl bg-white p-6 text-center text-text-muted">
                تم تسجيل حضور جميع المخدومين لهذا الأسبوع.
            </p>
        @endif
    @endif

</x-layouts.app>
