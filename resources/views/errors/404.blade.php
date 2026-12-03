<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>الصفحة غير موجودة - {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 font-sans text-gray-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-xl flex-col items-center justify-center px-6 py-12 text-center">
        <p class="text-sm font-semibold text-indigo-700">404</p>
        <h1 class="mt-3 text-2xl font-bold">مش لاقيين الصفحة دي</h1>
        <p class="mt-3 leading-7 text-gray-600">الرابط ممكن يكون اتغير أو الصفحة مش متاحة حاليًا.</p>
        <a href="{{ auth()->check() ? route('dashboard') : url('/') }}"
            class="mt-6 rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
            {{ auth()->check() ? 'العودة إلى لوحة التحكم' : 'العودة إلى الرئيسية' }}
        </a>
    </main>
</body>
</html>
