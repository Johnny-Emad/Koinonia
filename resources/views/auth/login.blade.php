<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Log in') }} - {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-6 py-12">
        <h1 class="mb-6 text-center text-2xl font-semibold">{{ config('app.name') }}</h1>

        <form method="POST" action="{{ route('login') }}" class="space-y-5 rounded-lg bg-white p-8 shadow">
            @csrf

            <h2 class="text-xl font-medium">{{ __('Log in') }}</h2>

            @if (session('status'))
                <div role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="email" class="mb-1 block text-sm font-medium">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    autocomplete="username"
                    dir="ltr" class="block w-full rounded-md border-gray-300 text-start shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium">{{ __('Password') }}</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    dir="ltr" class="block w-full rounded-md border-gray-300 text-start shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <label for="remember" class="flex items-center gap-2 text-sm text-gray-600">
                <input id="remember" name="remember" type="checkbox" value="1"
                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                {{ __('Remember me') }}
            </label>

            <button type="submit"
                class="w-full rounded-md bg-gray-800 px-4 py-2 font-semibold text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                {{ __('Log in') }}
            </button>
            <a href="{{ route('register') }}" class="block text-center text-sm font-medium text-indigo-700 hover:text-indigo-900">
                {{ __('Request a servant account') }}
            </a>
        </form>
    </main>
</body>
</html>
