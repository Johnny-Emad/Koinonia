@props(['title' => null])
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="نظام إدارة الخدمة - كنيسة مارجرجس أبو سيفين">
    <title>{{ $title ? $title . ' — ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">

    {{-- ── Top navigation bar ──────────────────────────────── --}}
    <nav class="border-b border-border bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">

            {{-- Brand: logo + church name --}}
            <a href="{{ auth()->check() ? route('dashboard') : url('/') }}"
               class="group flex shrink-0 items-center gap-2.5"
               aria-label="{{ config('app.name') }}">
                <img
                    src="{{ asset('logo.png') }}"
                    alt="شعار الكنيسة"
                    class="size-8 rounded-lg object-contain ring-1 ring-brand-200
                           transition duration-200 group-hover:ring-brand-400 sm:size-9"
                    width="36" height="36"
                >
                <span class="hidden text-sm font-bold leading-tight text-brand-900 sm:block sm:max-w-[180px] md:max-w-none">
                    {{ config('app.name') }}
                </span>
            </a>

            {{-- Navigation links --}}
            @auth
                <div class="flex items-center gap-1 overflow-x-auto sm:gap-2">
                    <a href="{{ route('dashboard') }}"
                       class="shrink-0 rounded-md px-2.5 py-1.5 text-sm font-medium text-brand-800
                              transition hover:bg-brand-50 hover:text-brand-900
                              {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-900' : '' }}">
                        لوحة التحكم
                    </a>
                    <a href="{{ route('admin.students.index') }}"
                       class="shrink-0 rounded-md px-2.5 py-1.5 text-sm font-medium text-gray-600
                              transition hover:bg-brand-50 hover:text-brand-900
                              {{ request()->routeIs('admin.students.*') ? 'bg-brand-50 text-brand-900' : '' }}">
                        المخدومون
                    </a>
                    <a href="{{ route('admin.attendance.index') }}"
                       class="shrink-0 rounded-md px-2.5 py-1.5 text-sm font-medium text-gray-600
                              transition hover:bg-brand-50 hover:text-brand-900
                              {{ request()->routeIs('admin.attendance.*') ? 'bg-brand-50 text-brand-900' : '' }}">
                        الحضور
                    </a>
                    @if (auth()->user()->hasRole('Admin'))
                        <a href="{{ route('admin.users.index') }}"
                           class="shrink-0 rounded-md px-2.5 py-1.5 text-sm font-medium text-gray-600
                                  transition hover:bg-brand-50 hover:text-brand-900
                                  {{ request()->routeIs('admin.users.*') || request()->routeIs('admin.applications.*') ? 'bg-brand-50 text-brand-900' : '' }}">
                            الخدام
                        </a>
                        <a href="{{ route('admin.services.index') }}"
                           class="shrink-0 rounded-md px-2.5 py-1.5 text-sm font-medium text-gray-600
                                  transition hover:bg-brand-50 hover:text-brand-900
                                  {{ request()->routeIs('admin.services.*') || request()->routeIs('admin.grades.*') ? 'bg-brand-50 text-brand-900' : '' }}">
                            الخدمات
                        </a>
                    @endif
                </div>

                {{-- User greeting + Logout --}}
                <div class="flex shrink-0 items-center gap-3">
                    <span class="hidden text-sm text-text-muted sm:block">
                        مرحبًا، {{ auth()->user()->name }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-brand-200 bg-white
                                   px-3 py-1.5 text-sm font-semibold text-brand-800
                                   transition hover:border-brand-400 hover:bg-brand-50 hover:text-brand-900">
                            خروج
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </nav>

    {{-- ── Page content ─────────────────────────────────────── --}}
    <main {{ $attributes->merge(['class' => 'mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8']) }}>
        {{ $slot }}
    </main>

    {{-- ── Footer ───────────────────────────────────────────── --}}
    <footer class="mt-auto border-t border-border bg-white py-4">
        <p class="text-center text-xs text-text-muted">
            {{ config('app.name') }} — نظام إدارة الخدمة
        </p>
    </footer>

</body>
</html>
