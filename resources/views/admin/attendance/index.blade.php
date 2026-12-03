<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>سجل الحضور - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-7xl px-6 py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('dashboard') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    لوحة التحكم
                </a>
                <h1 class="mt-2 text-2xl font-semibold">سجل الحضور</h1>
            </div>
            <a href="{{ route('admin.attendance.create') }}"
                class="inline-flex items-center justify-center rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                تسجيل حضور جديد
            </a>
        </header>

        @include('admin.students._feedback')

        @if ($errors->any())
            <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="GET" action="{{ route('admin.attendance.index') }}"
            class="mt-8 grid gap-4 rounded-lg bg-white p-5 shadow sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="search" class="mb-1 block text-sm font-medium">اسم المخدوم</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label for="service_id" class="mb-1 block text-sm font-medium">الخدمة</label>
                <select id="service_id" name="service_id"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">كل الخدمات</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected((string) ($filters['service_id'] ?? '') === (string) $service->id)>
                            {{ __($service->name) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="grade_id" class="mb-1 block text-sm font-medium">الصف</label>
                <select id="grade_id" name="grade_id"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">كل الصفوف</option>
                    @foreach ($grades as $grade)
                        <option value="{{ $grade->id }}" @selected((string) ($filters['grade_id'] ?? '') === (string) $grade->id)>
                            {{ $grade->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="attendance_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                <input id="attendance_date" name="attendance_date" type="date"
                    value="{{ $filters['attendance_date'] ?? '' }}"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit"
                    class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    تصفية
                </button>
                <a href="{{ route('admin.attendance.index') }}"
                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    إعادة تعيين
                </a>
            </div>
        </form>

        <div dir="ltr" class="mt-8 overflow-x-auto rounded-lg bg-white shadow">
            <table dir="rtl" class="min-w-full divide-y divide-gray-200 text-start text-sm">
                <thead class="bg-gray-50 text-xs font-semibold tracking-wide text-gray-600">
                    <tr>
                        <th scope="col" class="px-6 py-3">التاريخ</th>
                        <th scope="col" class="px-6 py-3">الخدمة</th>
                        <th scope="col" class="px-6 py-3">الصف</th>
                        <th scope="col" class="px-6 py-3">المخدوم</th>
                        <th scope="col" class="px-6 py-3">الحالة</th>
                        <th scope="col" class="px-6 py-3">سجل بواسطة</th>
                        <th scope="col" class="px-6 py-3"><span class="sr-only">الإجراءات</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($attendances as $attendance)
                        <tr>
                            <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start">{{ $attendance->attendance_date->format('Y-m-d') }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ __($attendance->student->grade->service->name) }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $attendance->student->grade->name }}</td>
                            <td class="whitespace-nowrap px-6 py-4 font-medium">{{ $attendance->student->full_name }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($attendance->status === 'present')
                                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800">حاضر</span>
                                @else
                                    <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-800">غائب</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $attendance->recordedBy->name }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <a href="{{ route('admin.attendance.edit', $attendance) }}"
                                    class="font-medium text-indigo-700 hover:text-indigo-900">
                                    تعديل
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-gray-600">مفيش سجلات حضور متاحة لعرضها.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $attendances->links() }}
        </div>
    </main>
</body>
</html>
