<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>إدارة الخدمات - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-7xl px-6 py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('dashboard') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    لوحة التحكم
                </a>
                <h1 class="mt-2 text-2xl font-semibold">إدارة الخدمات</h1>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.grades.index') }}"
                    class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    إدارة الصفوف
                </a>
                <a href="{{ route('admin.services.create') }}"
                    class="inline-flex items-center justify-center rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    إنشاء خدمة
                </a>
            </div>
        </header>

        @include('admin.users._feedback')

        <div class="mt-8 overflow-x-auto rounded-lg bg-white shadow">
            <table class="min-w-full divide-y divide-gray-200 text-start text-sm">
                <thead class="bg-gray-50 text-xs font-semibold tracking-wide text-gray-600">
                    <tr>
                        <th scope="col" class="px-6 py-3">اسم الخدمة</th>
                        <th scope="col" class="px-6 py-3">المعرّف</th>
                        <th scope="col" class="px-6 py-3"><span class="sr-only">الإجراءات</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($services as $service)
                        <tr>
                            <td class="whitespace-nowrap px-6 py-4 font-medium">{{ __($service->name) }}</td>
                            <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start">{{ $service->slug }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <a href="{{ route('admin.services.edit', $service) }}"
                                    class="font-medium text-indigo-700 hover:text-indigo-900">
                                    تعديل
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-10 text-center text-gray-600">
                                مفيش خدمات متاحة لعرضها لسه.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $services->links() }}
        </div>
    </main>
</body>
</html>
