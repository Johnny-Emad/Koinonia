<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>إدارة الصفوف - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-7xl px-6 py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('dashboard') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    لوحة التحكم
                </a>
                <h1 class="mt-2 text-2xl font-semibold">إدارة الصفوف</h1>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.services.index') }}"
                    class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    إدارة الخدمات
                </a>
                <a href="{{ route('admin.grades.create') }}"
                    class="inline-flex items-center justify-center rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    إنشاء صف
                </a>
            </div>
        </header>

        @include('admin.users._feedback')

        <div class="mt-8 space-y-6">
            @forelse ($services as $service)
                <section class="overflow-hidden rounded-lg bg-white shadow">
                    <h2 class="border-b border-gray-200 px-6 py-4 text-lg font-semibold">{{ __($service->name) }}</h2>
                    @if ($service->grades->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-start text-sm">
                                <thead class="bg-gray-50 text-xs font-semibold tracking-wide text-gray-600">
                                    <tr>
                                        <th scope="col" class="px-6 py-3">اسم الصف</th>
                                        <th scope="col" class="px-6 py-3">المستوى</th>
                                        <th scope="col" class="px-6 py-3"><span class="sr-only">الإجراءات</span></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach ($service->grades as $grade)
                                        <tr>
                                            <td class="whitespace-nowrap px-6 py-4 font-medium">{{ $grade->name }}</td>
                                            <td class="whitespace-nowrap px-6 py-4">{{ $grade->level }}</td>
                                            <td class="whitespace-nowrap px-6 py-4">
                                                <a href="{{ route('admin.grades.edit', $grade) }}"
                                                    class="font-medium text-indigo-700 hover:text-indigo-900">
                                                    تعديل
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="px-6 py-5 text-sm text-gray-600">مفيش صفوف مضافة للخدمة دي لسه.</p>
                    @endif
                </section>
            @empty
                <p class="rounded-lg bg-white p-6 text-center text-gray-600">أضف خدمة علشان تبدأ إدارة الصفوف.</p>
            @endforelse
        </div>
    </main>
</body>
</html>
