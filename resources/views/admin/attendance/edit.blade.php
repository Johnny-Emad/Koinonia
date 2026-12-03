@php $title = 'تعديل سجل الحضور'; @endphp

<x-layouts.app :title="$title">

    <div class="mx-auto max-w-3xl">
        <header class="mb-6">
            <a href="{{ route('admin.attendance.index', [
                'service_id'      => $attendance->student->grade->service_id,
                'grade_id'        => $attendance->student->grade_id,
                'week_start'      => $attendance->week_start->toDateString(),
            ]) }}" class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
                العودة إلى سجل الحضور
            </a>
            <h1 class="mt-2 text-2xl font-bold text-text-primary">تعديل سجل الحضور</h1>
        </header>

        @include('admin.students._feedback')

        @if ($errors->any())
            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.attendance.update', $attendance) }}"
            class="mt-4 space-y-5 rounded-xl bg-white p-6 shadow-sm sm:p-8">
            @csrf
            @method('PUT')

            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-medium text-text-muted">المخدوم</dt>
                    <dd class="mt-1 font-semibold text-text-primary">{{ $attendance->student->full_name }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-text-muted">الخدمة والصف</dt>
                    <dd class="mt-1 font-semibold text-text-primary">
                        {{ __($attendance->student->grade->service->name) }} — {{ $attendance->student->grade->name }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-text-muted">أسبوع الحضور (السبت إلى الجمعة)</dt>
                    <dd dir="ltr" class="mt-1 text-start font-semibold text-text-primary">
                        {{ $attendance->week_start->format('Y-m-d') }} — {{ $attendance->week_start->copy()->addDays(6)->format('Y-m-d') }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-text-muted">تاريخ التسجيل الأصلي</dt>
                    <dd dir="ltr" class="mt-1 text-start font-semibold text-text-primary">
                        {{ $attendance->attendance_date->format('Y-m-d') }}
                    </dd>
                </div>
            </dl>

            <fieldset>
                <legend class="mb-2 block text-sm font-medium text-text-secondary">حالة الحضور</legend>
                <div class="flex gap-5">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="radio" name="status" value="present" required
                            @checked(old('status', $attendance->status) === 'present')
                            class="border-border text-green-600 focus:ring-green-300">
                        <span>حاضر</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="radio" name="status" value="absent" required
                            @checked(old('status', $attendance->status) === 'absent')
                            class="border-border text-red-600 focus:ring-red-300">
                        <span>غائب</span>
                    </label>
                </div>
                @error('status')
                    <p class="mt-1.5 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <button type="submit"
                class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white
                       shadow-brand transition hover:bg-brand-700 active:scale-[0.98]">
                حفظ التغييرات
            </button>
        </form>
    </div>

</x-layouts.app>
