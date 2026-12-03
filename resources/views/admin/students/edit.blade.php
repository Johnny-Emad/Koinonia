<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('تعديل بيانات المخدوم') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-3xl px-6 py-12">
        <header class="flex items-center justify-between">
            <div>
                <a href="{{ route('admin.students.show', $student) }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    {{ __('عرض بيانات المخدوم') }}
                </a>
                <h1 class="mt-2 text-2xl font-semibold">{{ __('تعديل بيانات المخدوم') }}</h1>
            </div>
        </header>
        @include('admin.students._feedback')
        <div class="mt-8">
            @include('admin.students._form')
        </div>
    </main>
</body>
</html>
