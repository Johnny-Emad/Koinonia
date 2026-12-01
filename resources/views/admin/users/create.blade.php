<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Create user') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-3xl px-6 py-12">
        <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
            {{ __('Back to users') }}
        </a>
        <h1 class="mb-6 mt-3 text-2xl font-semibold">{{ __('Create user') }}</h1>
        @include('admin.users._feedback')
        @include('admin.users._form', ['user' => $user, 'roles' => $roles])
    </main>
</body>
</html>
