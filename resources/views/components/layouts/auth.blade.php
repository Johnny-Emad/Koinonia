@props(['title' => null])
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title . ' — ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-12 sm:px-6">

        {{-- Church branding above card --}}
        <a href="{{ url('/') }}" class="group mb-7 flex flex-col items-center gap-3">
            <div class="flex items-center justify-center rounded-2xl bg-white p-3 shadow-md ring-1 ring-border
                        transition duration-200 group-hover:ring-brand-300">
                <img
                    src="{{ asset('logo.webp') }}"
                    alt="شعار الكنيسة"
                    class="size-14 object-contain"
                    width="56" height="56"
                >
            </div>
            <span class="max-w-xs text-center text-base font-bold leading-snug text-brand-900">
                {{ config('app.name') }}
            </span>
        </a>

        {{-- Card --}}
        <div class="w-full max-w-md rounded-2xl bg-white shadow-lg ring-1 ring-border">
            {{ $slot }}
        </div>

        {{-- Footer --}}
        <p class="mt-8 text-center text-xs text-text-muted">
            {{ config('app.name') }}
        </p>
    </div>
</body>
</html>
