<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('إضافة مخدوم') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-3xl px-6 py-12">
        <header>
            <a href="{{ route('admin.students.index') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                {{ __('العودة إلى المخدومين') }}
            </a>
            <h1 class="mt-2 text-2xl font-semibold">{{ __('إضافة مخدوم') }}</h1>
        </header>
        @include('admin.students._feedback')
        <div class="mt-8">
            @include('admin.students._form')
        </div>
    </main>
</body>
</html>
