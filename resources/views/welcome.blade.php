<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="منصة كينونيا لتنظيم خدمة الخدام والمخدومين والحضور.">
    <title>{{ config('app.name', 'Koinonia') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- Fixed viewport layout: overflow hidden to prevent any scrolling --}}
<body class="overflow-hidden" style="height: 100dvh; background-color: #1a0d0d;">

    {{-- ── Full-bleed background image ───────────────────────────── --}}
    <div
        class="fixed inset-0 bg-cover bg-center bg-no-repeat"
        style="background-image: url('{{ asset('BG.png') }}');"
        aria-hidden="true"
    >
        {{-- Overlay: dark gradient from bottom, warm vignette --}}
        <div class="absolute inset-0 bg-gradient-to-t from-brand-950/80 via-brand-950/40 to-brand-950/20"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-brand-950/30 via-transparent to-brand-950/20"></div>
    </div>

    {{-- ── Main content — centered over the background ─────────── --}}
    <div class="relative flex h-dvh flex-col items-center justify-between px-4 py-6 sm:py-8">

        {{-- ── Top bar: logo + app name ─────────────────────────── --}}
        <header class="flex w-full max-w-5xl items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-3 group" aria-label="{{ config('app.name', 'Koinonia') }}">
                <img
                    src="{{ asset('logo.png') }}"
                    alt="شعار كينونيا"
                    class="size-10 sm:size-12 rounded-xl object-contain shadow-lg ring-1 ring-white/20
                           transition duration-200 group-hover:ring-parchment-300/60"
                    width="48" height="48"
                >
                <span class="text-lg font-bold tracking-tight text-white sm:text-xl drop-shadow-md">
                    {{ config('app.name', 'Koinonia') }}
                </span>
            </a>

            {{-- If already authenticated, show dashboard link in the top bar --}}
            @auth
                <a
                    href="{{ route('dashboard') }}"
                    class="rounded-lg border border-white/25 bg-white/10 px-4 py-2 text-sm font-semibold text-white
                           backdrop-blur-sm transition duration-200 hover:bg-white/20 hover:border-white/40"
                >
                    لوحة التحكم
                </a>
            @endauth
        </header>

        {{-- ── Hero: logo, headline, tagline, CTAs ─────────────── --}}
        <main class="flex w-full max-w-2xl flex-col items-center text-center">

            {{-- Large centered logo --}}
            <div class="mb-5 sm:mb-6">
                <div class="inline-flex items-center justify-center rounded-2xl bg-white/10 p-3 backdrop-blur-sm
                            ring-1 ring-white/20 shadow-xl sm:rounded-3xl sm:p-4">
                    <img
                        src="{{ asset('logo.png') }}"
                        alt="شعار كينونيا"
                        class="size-16 object-contain sm:size-20 md:size-24"
                        width="96" height="96"
                    >
                </div>
            </div>

            {{-- Badge --}}
            <span class="mb-4 inline-flex items-center gap-1.5 rounded-full
                         bg-parchment-100/15 px-4 py-1.5 text-xs font-semibold
                         tracking-widest text-parchment-200 ring-1 ring-parchment-300/30
                         backdrop-blur-sm uppercase sm:text-sm">
                منصة إدارة الخدمة
            </span>

            {{-- Main headline --}}
            <h1 class="text-3xl font-bold leading-tight tracking-tight text-white drop-shadow-lg
                       sm:text-4xl md:text-5xl">
                كل تفاصيل الخدمة،
                <br>
                <span class="text-parchment-200">واضحة وفي مكان واحد.</span>
            </h1>

            {{-- Tagline --}}
            <p class="mt-4 max-w-md text-sm leading-relaxed text-white/75 sm:text-base sm:leading-loose">
                كينونيا تساعد الخدام على متابعة المخدومين والحضور،
                وتسهّل على الأدمن تنظيم الخدمات وإدارة الحسابات.
            </p>

            {{-- CTAs --}}
            <div class="mt-7 flex flex-col items-center gap-3 sm:flex-row sm:gap-4 sm:mt-8">
                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl
                               bg-brand-800 px-7 py-3.5 text-sm font-bold text-white shadow-brand
                               transition-all duration-200 hover:bg-brand-700 hover:shadow-xl
                               active:scale-[0.98] min-w-[160px] sm:min-w-[180px]"
                    >
                        الانتقال إلى لوحة التحكم
                    </a>
                @else
                    @if (Route::has('login'))
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl
                                   bg-brand-800 px-7 py-3.5 text-sm font-bold text-white shadow-brand
                                   transition-all duration-200 hover:bg-brand-700 hover:shadow-xl
                                   active:scale-[0.98] min-w-[160px] sm:min-w-[180px]"
                        >
                            تسجيل الدخول
                        </a>
                    @endif

                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl
                                   bg-white/90 px-7 py-3.5 text-sm font-bold text-brand-900
                                   border border-white/60 shadow-sm backdrop-blur-sm
                                   transition-all duration-200 hover:bg-white hover:shadow-md
                                   active:scale-[0.98] min-w-[160px] sm:min-w-[180px]"
                        >
                            إنشاء حساب
                        </a>
                    @endif
                @endauth
            </div>
        </main>

        {{-- ── Bottom: three feature pills ─────────────────────── --}}
        <footer class="w-full max-w-3xl">
            <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-center sm:gap-4">
                <div class="flex items-center gap-2 rounded-full bg-white/8 px-4 py-2
                            text-xs text-white/70 ring-1 ring-white/15 backdrop-blur-sm sm:text-sm">
                    <span class="inline-flex size-5 items-center justify-center rounded-full
                                 bg-brand-700/60 text-xs font-bold text-parchment-100" aria-hidden="true">١</span>
                    سجلات المخدومين
                </div>
                <div class="flex items-center gap-2 rounded-full bg-white/8 px-4 py-2
                            text-xs text-white/70 ring-1 ring-white/15 backdrop-blur-sm sm:text-sm">
                    <span class="inline-flex size-5 items-center justify-center rounded-full
                                 bg-brand-700/60 text-xs font-bold text-parchment-100" aria-hidden="true">٢</span>
                    الحضور والغياب
                </div>
                <div class="flex items-center gap-2 rounded-full bg-white/8 px-4 py-2
                            text-xs text-white/70 ring-1 ring-white/15 backdrop-blur-sm sm:text-sm">
                    <span class="inline-flex size-5 items-center justify-center rounded-full
                                 bg-brand-700/60 text-xs font-bold text-parchment-100" aria-hidden="true">٣</span>
                    صلاحيات واضحة
                </div>
            </div>

            <p class="mt-4 text-center text-xs text-white/35">
                منصة {{ config('app.name', 'Koinonia') }} لإدارة الخدمة
            </p>
        </footer>

    </div>

</body>
</html>
