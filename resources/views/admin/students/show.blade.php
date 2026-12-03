@php $title = $student->full_name; @endphp

<x-layouts.app :title="$title">

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.students.index') }}"
               class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
                {{ __('العودة إلى المخدومين') }}
            </a>
            <h1 class="mt-2 text-2xl font-bold text-text-primary">{{ $student->full_name }}</h1>
        </div>
        <a href="{{ route('admin.students.edit', $student) }}"
            class="inline-flex items-center justify-center rounded-lg bg-brand-800 px-4 py-2
                   text-sm font-semibold text-white shadow-brand transition
                   hover:bg-brand-700 active:scale-[0.98]">
            {{ __('تعديل') }}
        </a>
    </header>

    <section class="mt-6 rounded-xl bg-white p-6 shadow-sm sm:p-8">
        @if ($student->profile_photo_path)
            <img src="{{ route('admin.students.photo', $student) }}" alt="{{ $student->full_name }}"
                class="mb-6 h-32 w-32 rounded-full object-cover ring-2 ring-brand-200">
        @endif

        <dl class="grid gap-6 sm:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-text-muted">{{ __('الخدمة') }}</dt>
                <dd class="mt-1 text-text-secondary">{{ __($student->grade->service->name) }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-text-muted">{{ __('الصف') }}</dt>
                <dd class="mt-1 text-text-secondary">{{ $student->grade->name }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-text-muted">{{ __('تاريخ الميلاد') }}</dt>
                <dd dir="ltr" class="mt-1 text-start text-text-secondary">
                    {{ optional($student->birth_date)->format('Y-m-d') ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-text-muted">{{ __('الهاتف الشخصي') }}</dt>
                <dd dir="ltr" class="mt-1 text-start text-text-secondary">{{ $student->phone ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-text-muted">{{ __('هاتف ولي الأمر الإضافي') }}</dt>
                <dd dir="ltr" class="mt-1 text-start text-text-secondary">{{ $student->guardian_phone ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-text-muted">{{ __('البريد الإلكتروني') }}</dt>
                <dd dir="ltr" class="mt-1 text-start text-text-secondary">{{ $student->email ?: '—' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-sm font-medium text-text-muted">{{ __('العنوان') }}</dt>
                <dd class="mt-1 whitespace-pre-line text-text-secondary">{{ $student->address ?: '—' }}</dd>
            </div>
        </dl>
    </section>

    <nav class="mt-6 flex justify-between">
        @if ($previousStudent)
            <a href="{{ route('admin.students.show', $previousStudent) }}"
               class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
                {{ __('المخدوم السابق') }} <span aria-hidden="true">→</span>
            </a>
        @else
            <span></span>
        @endif
        @if ($nextStudent)
            <a href="{{ route('admin.students.show', $nextStudent) }}"
               class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
                <span aria-hidden="true">←</span> {{ __('المخدوم التالي') }}
            </a>
        @endif
    </nav>

</x-layouts.app>
