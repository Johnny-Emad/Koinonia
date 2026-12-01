<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Dashboard') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-7xl px-6 py-12">
        <header class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold">{{ __('Dashboard') }}</h1>
            <div class="flex items-center gap-4">
                @if (auth()->user()->hasRole('Admin'))
                    <nav class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('admin.services.index') }}"
                            class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">
                            {{ __('إدارة الخدمات') }}
                        </a>
                        <a href="{{ route('admin.grades.index') }}"
                            class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">
                            {{ __('إدارة الصفوف') }}
                        </a>
                        <a href="{{ route('admin.users.index') }}"
                            class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">
                            {{ __('Manage users') }}
                        </a>
                        <a href="{{ route('admin.students.index') }}"
                            class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">
                            {{ __('إدارة الطلاب') }}
                        </a>
                        <a href="{{ route('admin.attendance.index') }}"
                            class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">
                            {{ __('إدارة الحضور') }}
                        </a>
                    </nav>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                        {{ __('Log out') }}
                    </button>
                </form>
            </div>
        </header>

        <p class="mt-8">{{ __('You are logged in as :name.', ['name' => auth()->user()->name]) }}</p>
    </main>
</body>
</html>
