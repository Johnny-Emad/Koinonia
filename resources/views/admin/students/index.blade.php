<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('إدارة الطلاب') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-7xl px-6 py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('dashboard') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    {{ __('Dashboard') }}
                </a>
                <h1 class="mt-2 text-2xl font-semibold">{{ __('إدارة الطلاب') }}</h1>
            </div>
            <a href="{{ route('admin.students.create') }}"
                class="inline-flex items-center justify-center rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                {{ __('إضافة طالب') }}
            </a>
        </header>

        @include('admin.students._feedback')

        <form method="GET" action="{{ route('admin.students.index') }}"
            class="mt-8 grid gap-4 rounded-lg bg-white p-5 shadow sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="search" class="mb-1 block text-sm font-medium">{{ __('البحث بالاسم') }}</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label for="service_id" class="mb-1 block text-sm font-medium">{{ __('الخدمة') }}</label>
                <select id="service_id" name="service_id"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">{{ __('كل الخدمات') }}</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected((string) ($filters['service_id'] ?? '') === (string) $service->id)>
                            {{ $service->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="grade_id" class="mb-1 block text-sm font-medium">{{ __('الصف') }}</label>
                <select id="grade_id" name="grade_id"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">{{ __('كل الصفوف') }}</option>
                    @foreach ($grades as $grade)
                        <option value="{{ $grade->id }}" @selected((string) ($filters['grade_id'] ?? '') === (string) $grade->id)>
                            {{ $grade->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="mb-1 block text-sm font-medium">{{ __('الحالة') }}</label>
                <select id="status" name="status"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">{{ __('كل الحالات') }}</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('نشط') }}</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('غير نشط') }}</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit"
                    class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    {{ __('تصفية') }}
                </button>
                <a href="{{ route('admin.students.index') }}"
                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    {{ __('إعادة تعيين') }}
                </a>
            </div>
        </form>

        @if ($errors->any())
            <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="mt-8 overflow-x-auto rounded-lg bg-white shadow">
            <table class="min-w-full divide-y divide-gray-200 text-right text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-600">
                    <tr>
                        <th scope="col" class="px-6 py-3">{{ __('الاسم') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('الخدمة') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('الصف') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('الهاتف') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('الحالة') }}</th>
                        <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($students as $student)
                        <tr>
                            <td class="whitespace-nowrap px-6 py-4 font-medium">
                                <a href="{{ route('admin.students.show', $student) }}" class="text-indigo-700 hover:text-indigo-900">
                                    {{ $student->full_name }}
                                </a>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $student->grade->service->name }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $student->grade->name }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $student->phone ?: '—' }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($student->status === 'active')
                                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800">{{ __('نشط') }}</span>
                                @else
                                    <span class="rounded-full bg-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700">{{ __('غير نشط') }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <a href="{{ route('admin.students.edit', $student) }}" class="font-medium text-indigo-700 hover:text-indigo-900">
                                    {{ __('تعديل') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-600">{{ __('لا يوجد طلاب.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $students->links() }}
        </div>
    </main>
</body>
</html>
