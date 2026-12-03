@php $title = 'سجل الحضور'; @endphp

<x-layouts.app :title="$title">

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-text-primary">سجل الحضور</h1>
        @if ($canRecordAttendance)
            <a href="{{ route('admin.attendance.create', ['week_start' => $weekStart->toDateString()]) }}"
                class="inline-flex items-center justify-center rounded-lg bg-brand-800 px-4 py-2
                       text-sm font-semibold text-white shadow-brand transition
                       hover:bg-brand-700 active:scale-[0.98]">
                تسجيل حضور جديد
            </a>
        @else
            <p class="rounded-lg bg-amber-50 px-4 py-2 text-sm text-amber-800">
                يمكن للخدام تسجيل الحضور يوم الجمعة فقط.
            </p>
        @endif
    </header>

    @include('admin.students._feedback')

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="GET" action="{{ route('admin.attendance.index') }}"
        class="mt-6 grid gap-4 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label for="search" class="mb-1 block text-sm font-medium text-text-secondary">اسم المخدوم</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
        </div>
        <div>
            <label for="service_id" class="mb-1 block text-sm font-medium text-text-secondary">الخدمة</label>
            <select id="service_id" name="service_id"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                <option value="">كل الخدمات</option>
                @foreach ($services as $service)
                    <option value="{{ $service->id }}" @selected((string) ($filters['service_id'] ?? '') === (string) $service->id)>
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
                <option value="">كل الصفوف</option>
                @foreach ($grades as $grade)
                    <option value="{{ $grade->id }}" @selected((string) ($filters['grade_id'] ?? '') === (string) $grade->id)>
                        {{ $grade->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="week_start" class="mb-1 block text-sm font-medium text-text-secondary">أسبوع الحضور (السبت)</label>
            <input id="week_start" name="week_start" type="date"
                value="{{ $weekStart->toDateString() }}"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit"
                class="rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-semibold text-white
                       shadow-brand transition hover:bg-brand-700">
                تصفية
            </button>
            <a href="{{ route('admin.attendance.index') }}"
                class="rounded-lg border border-border bg-white px-4 py-2.5 text-sm font-semibold
                       text-text-secondary transition hover:bg-gray-50">
                إعادة تعيين
            </a>
        </div>
    </form>

    <p class="mt-4 text-sm text-text-muted">
        الأسبوع المحدد: السبت <bdi dir="ltr">{{ $weekStart->toDateString() }}</bdi>
        إلى الجمعة <bdi dir="ltr">{{ $weekEnd->toDateString() }}</bdi>
    </p>

    <div dir="ltr" class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm">
        <table dir="rtl" class="min-w-full divide-y divide-border text-start text-sm">
            <thead class="bg-parchment-50 text-xs font-semibold tracking-wide text-text-muted">
                <tr>
                    <th scope="col" class="px-6 py-3">أسبوع الحضور</th>
                    <th scope="col" class="px-6 py-3">تاريخ التسجيل</th>
                    <th scope="col" class="px-6 py-3">الخدمة</th>
                    <th scope="col" class="px-6 py-3">الصف</th>
                    <th scope="col" class="px-6 py-3">المخدوم</th>
                    <th scope="col" class="px-6 py-3">الحالة</th>
                    <th scope="col" class="px-6 py-3">سجل بواسطة</th>
                    <th scope="col" class="px-6 py-3"><span class="sr-only">الإجراءات</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($attendances as $attendance)
                    <tr class="transition hover:bg-brand-50/40">
                        <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start text-text-muted">
                            {{ $attendance->week_start->format('Y-m-d') }} — {{ $attendance->week_start->copy()->addDays(6)->format('Y-m-d') }}
                        </td>
                        <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start text-text-muted">
                            {{ $attendance->attendance_date->format('Y-m-d') }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-text-secondary">
                            {{ __($attendance->student->grade->service->name) }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-text-secondary">
                            {{ $attendance->student->grade->name }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 font-medium text-text-primary">
                            {{ $attendance->student->full_name }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @if ($attendance->status === 'present')
                                <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">حاضر</span>
                            @else
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">غائب</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-text-secondary">
                            {{ $attendance->recordedBy->name }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <a href="{{ route('admin.attendance.edit', $attendance) }}"
                                class="font-medium text-brand-700 transition hover:text-brand-900">
                                تعديل
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-10 text-center text-text-muted">مفيش سجلات حضور متاحة لهذا الأسبوع.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $attendances->links() }}</div>

</x-layouts.app>
