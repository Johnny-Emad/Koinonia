<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="نظام إدارة الخدمة — كنيسة مارجرجس أبو سيفين">
    <title>{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}">
    <link rel="preload" as="image" href="{{ asset('BG.webp') }}" fetchpriority="high">
    @vite('resources/css/welcome.css')
</head>
<body class="overflow-hidden" style="height: 100dvh; background-color: #1a0d0d;">

    {{-- Full-bleed background --}}
    <div
        class="fixed inset-0 bg-cover bg-center bg-no-repeat"
        style="background-image: url('{{ asset('BG.webp') }}');"
        aria-hidden="true"
    >
        <div class="absolute inset-0 bg-gradient-to-t from-brand-950/85 via-brand-950/40 to-transparent"></div>
    </div>

    {{-- Main content — centered over background, no card --}}
    <div class="relative flex h-dvh flex-col items-center justify-center px-6 text-center">

        {{-- Church logo --}}
        <div class="mb-6">
            <img
                src="{{ asset('logo.webp') }}"
                alt="شعار كنيسة مارجرجس أبو سيفين"
                class="size-20 object-contain drop-shadow-xl sm:size-24 md:size-28"
                width="112" height="112"
            >
        </div>

        {{-- Church name — dominant heading --}}
        <h1 class="text-3xl font-bold leading-snug tracking-tight text-white drop-shadow-lg
                   sm:text-4xl md:text-5xl">
            كنيسة مارجرجس و أبو سيفين
        </h1>

        {{-- Thin divider --}}
        <div class="mt-4 h-px w-14 rounded-full bg-white/40"></div>

        {{-- Subtitle --}}
        <p class="mt-4 text-sm font-medium tracking-wide text-white/70 sm:text-base">
            نظام إدارة الخدمة
        </p>

        {{-- Action buttons --}}
        <div class="mt-10 flex flex-col items-center gap-3 sm:flex-row sm:gap-4">

            @if (Route::has('login'))
                <a
                    href="{{ route('login') }}"
                    class="inline-flex min-w-[160px] items-center justify-center rounded-xl
                           bg-brand-800 px-8 py-3 text-sm font-bold text-white
                           shadow-brand transition-all duration-200
                           hover:bg-brand-700 hover:shadow-xl hover:-translate-y-px
                           active:scale-[0.97]"
                >
                    تسجيل الدخول
                </a>
            @endif

            @if (Route::has('register'))
                <a
                    href="{{ route('register') }}"
                    class="inline-flex min-w-[160px] items-center justify-center rounded-xl
                           border border-white/40 bg-white/10 px-8 py-3 text-sm font-bold text-white
                           transition-all duration-200
                           hover:bg-white/20 hover:border-white/60 hover:-translate-y-px
                           active:scale-[0.97]"
                >
                    إنشاء حساب
                </a>
            @endif

        </div>

    </div>

</body>
</html>
