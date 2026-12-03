<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="نظام إدارة الخدمة — كنيسة مارجرجس أبو سيفين">
    <title>{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- Fixed viewport, no scroll --}}
<body class="overflow-hidden" style="height: 100dvh; background-color: #1a0d0d;">

    {{-- Full-bleed background --}}
    <div
        class="fixed inset-0 bg-cover bg-center bg-no-repeat"
        style="background-image: url('{{ asset('BG.png') }}');"
        aria-hidden="true"
    >
        <div class="absolute inset-0 bg-gradient-to-t from-brand-950/85 via-brand-950/45 to-brand-950/20"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-brand-950/25 via-transparent to-brand-950/15"></div>
    </div>

    {{-- Main content —centered over background --}}
    <div class="relative flex h-dvh flex-col items-center justify-center px-6">

        <div class="flex flex-col items-center text-center">

            {{-- Church logo --}}
            <div class="mb-5">
                <div class="inline-flex items-center justify-center rounded-2xl bg-white/12 p-3.5 backdrop-blur-sm
                            ring-1 ring-white/25 shadow-xl sm:rounded-3xl sm:p-4">
                    <img
                        src="{{ asset('logo.png') }}"
                        alt="شعار كنيسة مارجرجس أبو سيفين"
                        class="size-16 object-contain sm:size-20 md:size-24"
                        width="96" height="96"
                    >
                </div>
            </div>

            {{-- Church name --}}
            <h1 class="text-2xl font-bold leading-snug tracking-tight text-white drop-shadow-lg
                       sm:text-3xl md:text-4xl">
                كنيسة مارجرجس أبو سيفين
            </h1>

            {{-- Short slogan --}}
            <p class="mt-3 text-sm font-medium text-white/65 sm:text-base">
                نظام إدارة الخدمة
            </p>

            {{-- CTAs --}}
            <div class="mt-8 flex flex-col items-center gap-3 sm:flex-row sm:gap-4">
                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="inline-flex min-w-[160px] items-center justify-center rounded-xl
                               bg-brand-800 px-7 py-3 text-sm font-bold text-white shadow-brand
                               transition-all duration-200 hover:bg-brand-700 hover:shadow-xl
                               active:scale-[0.98]"
                    >
                        لوحة التحكم
                    </a>
                @else
                    @if (Route::has('login'))
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex min-w-[150px] items-center justify-center rounded-xl
                                   bg-brand-800 px-7 py-3 text-sm font-bold text-white shadow-brand
                                   transition-all duration-200 hover:bg-brand-700 hover:shadow-xl
                                   active:scale-[0.98]"
                        >
                            تسجيل الدخول
                        </a>
                    @endif

                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            class="inline-flex min-w-[150px] items-center justify-center rounded-xl
                                   border border-white/40 bg-white/15 px-7 py-3 text-sm font-bold text-white
                                   backdrop-blur-sm transition-all duration-200 hover:bg-white/25
                                   hover:border-white/60 active:scale-[0.98]"
                        >
                            إنشاء حساب
                        </a>
                    @endif
                @endauth
            </div>

        </div>

    </div>

</body>
</html>
