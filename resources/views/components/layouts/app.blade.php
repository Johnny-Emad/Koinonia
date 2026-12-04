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
<body class="min-h-screen overflow-x-clip bg-bg text-text-primary antialiased">

    {{-- ══════════════════════════════════════════════════════════
         FIXED NAVBAR — always on top (z-50), full width
    ══════════════════════════════════════════════════════════ --}}
    <header
        id="main-navbar"
        class="fixed inset-x-0 top-0 z-50 flex h-14 items-center justify-between gap-4
               border-b border-border bg-white px-4 shadow-sm"
    >
        {{-- Branding --}}
        <a href="{{ auth()->check() ? route('dashboard') : url('/') }}"
           class="flex items-center gap-2.5 min-w-0"
           aria-label="{{ config('app.name') }}">
            <img
                src="{{ asset('logo.webp') }}"
                alt="شعار الكنيسة"
                class="size-8 shrink-0 rounded-lg object-contain ring-1 ring-brand-200"
                width="32" height="32"
            >
            <span class="truncate text-sm font-bold text-brand-900">
                كنيسة مارجرجس أبو سيفين
            </span>
        </a>

        {{-- Menu toggle button (visible at all widths) --}}
        <button
            type="button"
            id="menu-toggle"
            onclick="toggleSidebar()"
            class="rounded-lg p-2 text-text-secondary transition hover:bg-brand-50 hover:text-brand-800 shrink-0"
            aria-label="تبديل القائمة"
            aria-controls="sidebar"
            aria-expanded="false"
        >
            {{-- Hamburger icon --}}
            <svg id="icon-open" class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
            </svg>
            {{-- Close icon (hidden by default) --}}
            <svg id="icon-close" class="size-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
            </svg>
        </button>
    </header>

    {{-- ══════════════════════════════════════════════════════════
         BACKDROP — below navbar (top-14), mobile only
         Covers page content but NOT the fixed navbar.
    ══════════════════════════════════════════════════════════ --}}
    <div
        id="sidebar-backdrop"
        class="fixed inset-x-0 bottom-0 top-14 z-30 bg-brand-950/50 backdrop-blur-sm
               transition-opacity duration-300 opacity-0 pointer-events-none"
        aria-hidden="true"
        onclick="closeSidebar()"
    ></div>

    {{-- ══════════════════════════════════════════════════════════
         SIDEBAR — starts below navbar (top-14), z-40
         RTL: slides in from the right (translate-x-full = off-screen right).
    ══════════════════════════════════════════════════════════ --}}
    <aside
        id="sidebar"
        class="fixed top-14 right-0 z-40 flex w-64 flex-col bg-white border-s border-border shadow-xl
               translate-x-full transition-transform duration-300 ease-in-out"
        style="height: calc(100dvh - 3.5rem);"
        aria-label="القائمة الرئيسية"
    >
        {{-- ── Scrollable nav area ──────────────────────────────── --}}
        <nav class="flex flex-1 flex-col gap-6 overflow-y-auto px-3 py-5" aria-label="التنقل">

            @auth
                {{-- ── A. Main Navigation ────────────────────────── --}}
                <section>
                    <p class="mb-1.5 px-2 text-xs font-semibold uppercase tracking-widest text-text-muted">
                        القائمة
                    </p>
                    <ul class="space-y-0.5" role="list">
                        <li>
                            <a href="{{ route('dashboard') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                      {{ request()->routeIs('dashboard') ? 'bg-brand-100 text-brand-900' : 'text-text-secondary hover:bg-brand-50 hover:text-brand-900' }}">
                                <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M9.293 2.293a1 1 0 0 1 1.414 0l7 7A1 1 0 0 1 17 11h-1v6a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-3a1 1 0 0 0-1-1H9a1 1 0 0 0-1 1v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-6H3a1 1 0 0 1-.707-1.707l7-7Z" clip-rule="evenodd"/>
                                </svg>
                                لوحة التحكم
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.students.index') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                      {{ request()->routeIs('admin.students.*') ? 'bg-brand-100 text-brand-900' : 'text-text-secondary hover:bg-brand-50 hover:text-brand-900' }}">
                                <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M7 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM14.5 9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM1.615 16.428a1.224 1.224 0 0 1-.569-1.175 6.002 6.002 0 0 1 11.908 0c.058.467-.172.92-.57 1.174A9.953 9.953 0 0 1 7 18a9.953 9.953 0 0 1-5.385-1.572ZM14.5 16h-.106c.07-.297.088-.611.048-.933a7.47 7.47 0 0 0-1.588-3.755 4.502 4.502 0 0 1 5.874 2.636.818.818 0 0 1-.36.98A7.465 7.465 0 0 1 14.5 16Z"/>
                                </svg>
                                المخدومون
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.attendance.index') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                      {{ request()->routeIs('admin.attendance.*') ? 'bg-brand-100 text-brand-900' : 'text-text-secondary hover:bg-brand-50 hover:text-brand-900' }}">
                                <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd"/>
                                    <path d="M6.75 10a.75.75 0 0 1 .75-.75h5a.75.75 0 0 1 0 1.5h-5A.75.75 0 0 1 6.75 10Zm0 2.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 0 1.5h-3a.75.75 0 0 1-.75-.75Z"/>
                                </svg>
                                الحضور
                            </a>
                        </li>

                        @if (auth()->user()->hasRole('Admin'))
                            <li>
                                <a href="{{ route('admin.users.index') }}"
                                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                          {{ request()->routeIs('admin.users.*') || request()->routeIs('admin.applications.*') ? 'bg-brand-100 text-brand-900' : 'text-text-secondary hover:bg-brand-50 hover:text-brand-900' }}">
                                    <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M9.661 2.237a.531.531 0 0 1 .678 0 11.947 11.947 0 0 0 7.078 2.749.5.5 0 0 1 .479.425c.069.52.104 1.05.104 1.589 0 5.162-3.26 9.563-7.834 11.256a.48.48 0 0 1-.332 0C5.26 16.564 2 12.163 2 7c0-.538.035-1.069.104-1.589a.5.5 0 0 1 .48-.425 11.947 11.947 0 0 0 7.077-2.749Z" clip-rule="evenodd"/>
                                    </svg>
                                    الخدام
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.services.index') }}"
                                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                          {{ request()->routeIs('admin.services.*') || request()->routeIs('admin.grades.*') ? 'bg-brand-100 text-brand-900' : 'text-text-secondary hover:bg-brand-50 hover:text-brand-900' }}">
                                    <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M8.34 1.804A1 1 0 0 1 9.32 1h1.36a1 1 0 0 1 .98.804l.295 1.473c.497.144.971.342 1.416.587l1.25-.834a1 1 0 0 1 1.262.125l.962.962a1 1 0 0 1 .125 1.262l-.834 1.25c.245.445.443.919.587 1.416l1.473.294a1 1 0 0 1 .804.98v1.361a1 1 0 0 1-.804.98l-1.473.295a6.95 6.95 0 0 1-.587 1.416l.834 1.25a1 1 0 0 1-.125 1.262l-.962.962a1 1 0 0 1-1.262.125l-1.25-.834a6.953 6.953 0 0 1-1.416.587l-.294 1.473a1 1 0 0 1-.98.804H9.32a1 1 0 0 1-.98-.804l-.295-1.473a6.957 6.957 0 0 1-1.416-.587l-1.25.834a1 1 0 0 1-1.262-.125l-.962-.962a1 1 0 0 1-.125-1.262l.834-1.25a6.957 6.957 0 0 1-.587-1.416l-1.473-.294A1 1 0 0 1 1 10.68V9.32a1 1 0 0 1 .804-.98l1.473-.295c.144-.497.342-.971.587-1.416l-.834-1.25a1 1 0 0 1 .125-1.262l.962-.962A1 1 0 0 1 5.38 3.03l1.25.834a6.957 6.957 0 0 1 1.416-.587l.294-1.473ZM13 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" clip-rule="evenodd"/>
                                    </svg>
                                    الخدمات والصفوف
                                </a>
                            </li>
                        @endif
                    </ul>
                </section>

                {{-- ── B. Quick Access ───────────────────────────── --}}
                <section>
                    <p class="mb-1.5 px-2 text-xs font-semibold uppercase tracking-widest text-text-muted">
                        وصول سريع
                    </p>
                    <ul class="space-y-0.5" role="list">
                        <li>
                            <a href="{{ route('admin.students.create') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                      text-text-secondary hover:bg-brand-50 hover:text-brand-900">
                                <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M11 5a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM2.615 16.428a1.224 1.224 0 0 1-.569-1.175 6.002 6.002 0 0 1 11.908 0c.058.467-.172.92-.57 1.174A9.953 9.953 0 0 1 8 18a9.953 9.953 0 0 1-5.385-1.572ZM16.25 5.75a.75.75 0 0 0-1.5 0v2h-2a.75.75 0 0 0 0 1.5h2v2a.75.75 0 0 0 1.5 0v-2h2a.75.75 0 0 0 0-1.5h-2v-2Z"/>
                                </svg>
                                إضافة مخدوم
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.attendance.create') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                      text-text-secondary hover:bg-brand-50 hover:text-brand-900">
                                <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/>
                                </svg>
                                تسجيل حضور
                            </a>
                        </li>
                        @if (auth()->user()->hasRole('Admin'))
                            <li>
                                <a href="{{ route('admin.applications.index') }}"
                                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                          {{ request()->routeIs('admin.applications.*') ? 'bg-brand-100 text-brand-900' : 'text-text-secondary hover:bg-brand-50 hover:text-brand-900' }}">
                                    <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M4 4a2 2 0 0 1 2-2h4.586A2 2 0 0 1 12 2.586L15.414 6A2 2 0 0 1 16 7.414V16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4Zm2 6a1 1 0 0 1 1-1h6a1 1 0 1 1 0 2H7a1 1 0 0 1-1-1Zm1 3a1 1 0 1 0 0 2h4a1 1 0 1 0 0-2H7Z" clip-rule="evenodd"/>
                                    </svg>
                                    طلبات الخدام
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.grades.index') }}"
                                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                          {{ request()->routeIs('admin.grades.*') ? 'bg-brand-100 text-brand-900' : 'text-text-secondary hover:bg-brand-50 hover:text-brand-900' }}">
                                    <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M10.75 16.82A7.462 7.462 0 0 1 10 17c-.25 0-.498-.012-.742-.032V14h1.5v2.82ZM5.5 11.03V14h3v-3.14a7.03 7.03 0 0 0 3 0V14h3v-2.97c1.19-.562 2-1.59 2-2.78C16.5 6.11 13.6 4 10 4S3.5 6.11 3.5 8.25c0 1.19.81 2.218 2 2.78Z"/>
                                    </svg>
                                    إدارة الصفوف
                                </a>
                            </li>
                        @endif
                    </ul>
                </section>
            @endauth

        </nav>

        {{-- ── C. Authenticated user profile ───────────────────── --}}
        @auth
            <div class="shrink-0 border-t border-border bg-parchment-50 px-4 py-3">
                <div class="flex items-center gap-3">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-white select-none">
                        {{ mb_substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-text-primary">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-text-muted">
                            {{ auth()->user()->hasRole('Admin') ? 'مسؤول النظام' : 'خادم' }}
                        </p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                        @csrf
                        <button
                            type="submit"
                            title="تسجيل الخروج"
                            class="flex items-center justify-center rounded-lg p-2 text-text-muted transition
                                   hover:bg-brand-100 hover:text-brand-800"
                            aria-label="تسجيل الخروج"
                        >
                            <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 4.25A2.25 2.25 0 0 1 5.25 2h5.5A2.25 2.25 0 0 1 13 4.25v2a.75.75 0 0 1-1.5 0v-2a.75.75 0 0 0-.75-.75h-5.5a.75.75 0 0 0-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 0 0 .75-.75v-2a.75.75 0 0 1 1.5 0v2A2.25 2.25 0 0 1 10.75 18h-5.5A2.25 2.25 0 0 1 3 15.75V4.25Z" clip-rule="evenodd"/>
                                <path fill-rule="evenodd" d="M6 10a.75.75 0 0 1 .75-.75h9.546l-1.048-.943a.75.75 0 1 1 1.004-1.114l2.5 2.25a.75.75 0 0 1 0 1.114l-2.5 2.25a.75.75 0 1 1-1.004-1.114l1.048-.943H6.75A.75.75 0 0 1 6 10Z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        @endauth
    </aside>

    {{-- ══════════════════════════════════════════════════════════
         MAIN CONTENT WRAPPER
         - pt-14: clears the fixed navbar height
         - pe-0 / pe-64: toggled by JS when sidebar is open on desktop
    ══════════════════════════════════════════════════════════ --}}
    <div id="content-wrapper" class="flex min-h-screen min-w-0 flex-col pt-14 transition-[padding] duration-300 ease-in-out">

        {{-- ── Page content ─────────────────────────────────────── --}}
        <main {{ $attributes->merge(['class' => 'mx-auto w-full min-w-0 max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8']) }}>
            {{ $slot }}
        </main>

        {{-- ── Footer ───────────────────────────────────────────── --}}
        <footer class="border-t border-border bg-white py-4">
            <p class="text-center text-xs text-text-muted">
                {{ config('app.name') }} — نظام إدارة الخدمة
            </p>
        </footer>

    </div>

    {{-- ══════════════════════════════════════════════════════════
         SIDEBAR JAVASCRIPT
         - Narrow screens (<xl): overlay drawer with backdrop + body scroll lock
         - Wide screens (≥xl): persistent sidebar that shifts page content
         - State persisted in localStorage so it survives page navigation
    ══════════════════════════════════════════════════════════ --}}
    <script>
        (function () {
            var DESKTOP_BREAKPOINT = 1280; // matches Tailwind 'xl'; leaves room for the sidebar and main content
            var STORAGE_KEY = 'sidebar_open';

            var sidebar  = document.getElementById('sidebar');
            var backdrop = document.getElementById('sidebar-backdrop');
            var toggle   = document.getElementById('menu-toggle');
            var wrapper  = document.getElementById('content-wrapper');
            var iconOpen = document.getElementById('icon-open');
            var iconClose = document.getElementById('icon-close');

            function isDesktop() {
                return window.innerWidth >= DESKTOP_BREAKPOINT;
            }

            function isSidebarOpen() {
                return !sidebar.classList.contains('translate-x-full');
            }

            function applyOpenState(open, animate) {
                if (!animate) {
                    // Temporarily suppress transition on first paint
                    sidebar.style.transition = 'none';
                    wrapper.style.transition = 'none';
                }

                if (open) {
                    sidebar.classList.remove('translate-x-full');
                    toggle.setAttribute('aria-expanded', 'true');
                    iconOpen.classList.add('hidden');
                    iconClose.classList.remove('hidden');

                    if (isDesktop()) {
                        // Persistent sidebar: shift content, no backdrop, no scroll lock
                        wrapper.style.paddingInlineEnd = '16rem'; // 256px = w-64
                        backdrop.classList.remove('opacity-100');
                        backdrop.classList.add('opacity-0', 'pointer-events-none');
                        document.body.style.overflow = '';
                    } else {
                        // Overlay drawer: backdrop + scroll lock
                        backdrop.classList.remove('opacity-0', 'pointer-events-none');
                        backdrop.classList.add('opacity-100');
                        document.body.style.overflow = 'hidden';
                        wrapper.style.paddingInlineEnd = '';
                    }
                } else {
                    sidebar.classList.add('translate-x-full');
                    toggle.setAttribute('aria-expanded', 'false');
                    iconOpen.classList.remove('hidden');
                    iconClose.classList.add('hidden');
                    backdrop.classList.add('opacity-0', 'pointer-events-none');
                    backdrop.classList.remove('opacity-100');
                    document.body.style.overflow = '';
                    wrapper.style.paddingInlineEnd = '';
                }

                if (!animate) {
                    // Force reflow then re-enable transitions
                    sidebar.getBoundingClientRect();
                    wrapper.getBoundingClientRect();
                    sidebar.style.transition = '';
                    wrapper.style.transition = '';
                }
            }

            function openSidebar() {
                applyOpenState(true, true);
                localStorage.setItem(STORAGE_KEY, '1');
            }

            function closeSidebar() {
                applyOpenState(false, true);
                localStorage.setItem(STORAGE_KEY, '0');
            }

            window.toggleSidebar = function () {
                if (isSidebarOpen()) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            };

            // Escape key closes sidebar
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && isSidebarOpen()) {
                    closeSidebar();
                }
            });

            // On resize: re-apply state to swap between overlay and persistent modes
            var resizeTimer;
            window.addEventListener('resize', function () {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function () {
                    if (isSidebarOpen()) {
                        applyOpenState(true, false);
                    }
                }, 100);
            });

            // ── Initial state on page load ─────────────────────────
            // Desktop: open by default (unless user explicitly closed it).
            // Mobile: always start closed.
            var stored = localStorage.getItem(STORAGE_KEY);
            var shouldOpen;

            if (isDesktop()) {
                // Open by default on desktop; respect explicit 'closed' preference
                shouldOpen = (stored !== '0');
            } else {
                // Always closed on mobile regardless of stored preference
                shouldOpen = false;
            }

            applyOpenState(shouldOpen, false);
        })();
    </script>

</body>
</html>
