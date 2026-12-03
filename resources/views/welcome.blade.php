<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="منصة كينونيا لتنظيم خدمة الخدام والمخدومين والحضور.">
    <title>{{ config('app.name', 'Koinonia') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-gray-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-6xl flex-col px-5 py-6 sm:px-8 lg:px-10">
        <header class="flex flex-col items-stretch gap-4 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ url('/') }}" class="text-xl font-bold tracking-tight text-indigo-950">
                {{ config('app.name', 'Koinonia') }}
            </a>
            <nav aria-label="القائمة الرئيسية" class="flex flex-wrap items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}"
                        class="rounded-md bg-indigo-950 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-800">
                        لوحة التحكم
                    </a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}"
                            class="rounded-md px-3 py-2 text-sm font-semibold text-indigo-950 transition hover:bg-indigo-50">
                            تسجيل الدخول
                        </a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                            class="rounded-md bg-indigo-950 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-800">
                            طلب إنشاء حساب خادم
                        </a>
                    @endif
                @endauth
            </nav>
        </header>

        <section class="grid flex-1 items-center gap-12 py-16 lg:grid-cols-2 lg:py-24">
            <div class="max-w-2xl">
                <p class="mb-5 inline-flex rounded-full bg-indigo-100 px-4 py-2 text-sm font-semibold text-indigo-900">
                    مساحة واحدة لخدمة أكثر تنظيمًا
                </p>
                <h1 class="text-4xl font-bold leading-tight tracking-tight text-indigo-950 sm:text-5xl">
                    كل تفاصيل الخدمة، واضحة وفي مكان واحد.
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-8 text-gray-600">
                    كينونيا تساعد الخدام على متابعة المخدومين والحضور، وتسهّل على الأدمن تنظيم الخدمات وطلبات تسجيل الخدام.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}"
                            class="rounded-md bg-indigo-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-800">
                            الانتقال إلى لوحة التحكم
                        </a>
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}"
                                class="rounded-md bg-indigo-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-800">
                                تسجيل الدخول
                            </a>
                        @endif
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="rounded-md border border-gray-300 bg-white px-5 py-3 text-sm font-semibold text-gray-800 transition hover:bg-gray-100">
                                طلب إنشاء حساب خادم
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            <div class="rounded-2xl border border-indigo-100 bg-white p-6 shadow-xl shadow-indigo-950/5 sm:p-8">
                <h2 class="text-lg font-bold text-indigo-950">إدارة أسهل للخدمة</h2>
                <ul class="mt-6 space-y-5">
                    <li class="flex items-start gap-4">
                        <span aria-hidden="true" class="mt-1 flex size-8 shrink-0 items-center justify-center rounded-full bg-indigo-100 font-bold text-indigo-800">١</span>
                        <div>
                            <h3 class="font-semibold">سجلات المخدومين</h3>
                            <p class="mt-1 text-sm leading-6 text-gray-600">بيانات منظمة وسهلة التحديث، مع إمكانية استعادة السجلات المحذوفة.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-4">
                        <span aria-hidden="true" class="mt-1 flex size-8 shrink-0 items-center justify-center rounded-full bg-indigo-100 font-bold text-indigo-800">٢</span>
                        <div>
                            <h3 class="font-semibold">الحضور والغياب</h3>
                            <p class="mt-1 text-sm leading-6 text-gray-600">تسجيل الحضور لكل خدمة وصف، والرجوع إلى السجلات عند الحاجة.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-4">
                        <span aria-hidden="true" class="mt-1 flex size-8 shrink-0 items-center justify-center rounded-full bg-indigo-100 font-bold text-indigo-800">٣</span>
                        <div>
                            <h3 class="font-semibold">صلاحيات واضحة</h3>
                            <p class="mt-1 text-sm leading-6 text-gray-600">كل خادم يتابع الخدمات المسندة إليه، والأدمن يدير حسابات النظام.</p>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <footer class="border-t border-gray-200 py-5 text-sm text-gray-500">
            منصة {{ config('app.name', 'Koinonia') }} لإدارة الخدمة
        </footer>
    </main>
</body>
</html>
