<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $student->full_name }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-3xl px-6 py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.students.index') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    {{ __('العودة إلى المخدومين') }}
                </a>
                <h1 class="mt-2 text-2xl font-semibold">{{ $student->full_name }}</h1>
            </div>
            <a href="{{ route('admin.students.edit', $student) }}"
                class="inline-flex items-center justify-center rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                {{ __('تعديل') }}
            </a>
        </header>

        <section class="mt-8 rounded-lg bg-white p-6 shadow sm:p-8">
            @if ($student->profile_photo_path)
                <img src="{{ route('admin.students.photo', $student) }}" alt="{{ $student->full_name }}"
                    class="mb-6 h-32 w-32 rounded-full object-cover">
            @endif

            <dl class="grid gap-6 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-medium text-gray-500">{{ __('الخدمة') }}</dt>
                    <dd class="mt-1">{{ __($student->grade->service->name) }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">{{ __('الصف') }}</dt>
                    <dd class="mt-1">{{ $student->grade->name }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">{{ __('تاريخ الميلاد') }}</dt>
                    <dd dir="ltr" class="mt-1 text-start">{{ optional($student->birth_date)->format('Y-m-d') ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">{{ __('الهاتف الشخصي') }}</dt>
                    <dd dir="ltr" class="mt-1 text-start">{{ $student->phone ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">{{ __('هاتف ولي الأمر الإضافي') }}</dt>
                    <dd dir="ltr" class="mt-1 text-start">{{ $student->guardian_phone ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">{{ __('البريد الإلكتروني') }}</dt>
                    <dd dir="ltr" class="mt-1 text-start">{{ $student->email ?: '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-sm font-medium text-gray-500">{{ __('العنوان') }}</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $student->address ?: '—' }}</dd>
                </div>
            </dl>
        </section>

        <nav class="mt-6 flex justify-between">
            @if ($previousStudent)
                <a href="{{ route('admin.students.show', $previousStudent) }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    {{ __('المخدوم السابق') }} <span aria-hidden="true">→</span>
                </a>
            @else
                <span></span>
            @endif
            @if ($nextStudent)
                <a href="{{ route('admin.students.show', $nextStudent) }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    <span aria-hidden="true">←</span> {{ __('المخدوم التالي') }}
                </a>
            @endif
        </nav>
    </main>
</body>
</html>
