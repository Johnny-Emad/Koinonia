<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الحضور - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-5xl px-6 py-12">
        <header>
            <a href="{{ route('admin.attendance.index') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                سجل الحضور
            </a>
            <h1 class="mt-2 text-2xl font-semibold">تسجيل الحضور</h1>
        </header>

        @include('admin.students._feedback')

        @if ($errors->any())
            <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="GET" action="{{ route('admin.attendance.create') }}"
            class="mt-8 grid gap-4 rounded-lg bg-white p-5 shadow sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="service_id" class="mb-1 block text-sm font-medium">الخدمة</label>
                <select id="service_id" name="service_id" required
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">اختر الخدمة</option>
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
                    <option value="">اختر الصف</option>
                    @foreach ($grades as $availableGrade)
                        <option value="{{ $availableGrade->id }}" @selected((string) ($filters['grade_id'] ?? '') === (string) $availableGrade->id)>
                            {{ $availableGrade->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="attendance_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                <input id="attendance_date" name="attendance_date" type="date" required
                    max="{{ today()->toDateString() }}" value="{{ $attendanceDate }}"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div class="flex items-end">
                <button type="submit"
                    class="w-full rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    عرض المخدومين
                </button>
            </div>
        </form>

        @if ($grade)
            <section class="mt-8 rounded-lg bg-white p-5 shadow">
                <h2 class="text-lg font-semibold">{{ __($grade->service->name) }} — {{ $grade->name }}</h2>
                <p class="mt-1 text-sm text-gray-600">تاريخ الحضور: <bdi dir="ltr">{{ $attendanceDate }}</bdi></p>
            </section>

            @if ($existingAttendances->isNotEmpty())
                <section class="mt-6 overflow-x-auto rounded-lg bg-white shadow">
                    <h2 class="px-6 pt-5 text-lg font-semibold">السجلات المسجلة مسبقًا</h2>
                    <table class="mt-4 min-w-full divide-y divide-gray-200 text-start text-sm">
                        <thead class="bg-gray-50 text-xs font-semibold tracking-wide text-gray-600">
                            <tr>
                                <th scope="col" class="px-6 py-3">المخدوم</th>
                                <th scope="col" class="px-6 py-3">الحالة</th>
                                <th scope="col" class="px-6 py-3"><span class="sr-only">الإجراء</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($existingAttendances as $attendance)
                                <tr>
                                    <td class="px-6 py-4 font-medium">{{ $attendance->student->full_name }}</td>
                                    <td class="px-6 py-4">
                                        {{ $attendance->status === 'present' ? 'حاضر' : 'غائب' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('admin.attendance.edit', $attendance) }}"
                                            class="font-medium text-indigo-700 hover:text-indigo-900">
                                            مراجعة أو تعديل
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif

            @if ($students->isNotEmpty())
                <form method="POST" action="{{ route('admin.attendance.store') }}" class="mt-6 rounded-lg bg-white p-5 shadow">
                    @csrf
                    <input type="hidden" name="service_id" value="{{ $grade->service_id }}">
                    <input type="hidden" name="grade_id" value="{{ $grade->id }}">
                    <input type="hidden" name="attendance_date" value="{{ $attendanceDate }}">

                    <h2 class="text-lg font-semibold">المخدومون غير المسجلين</h2>
                    <p class="mt-1 text-sm text-gray-600">اختر حاضرًا أو غائبًا لكل مخدوم قبل الحفظ.</p>

                    <div class="mt-4 divide-y divide-gray-200">
                        @foreach ($students as $index => $student)
                            <fieldset class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <legend class="font-medium">{{ $student->full_name }}</legend>
                                <input type="hidden" name="attendance[{{ $index }}][student_id]" value="{{ $student->id }}">
                                <div class="flex gap-5">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="radio" name="attendance[{{ $index }}][status]" value="present" required
                                            @checked(old("attendance.$index.status") === 'present')
                                            class="border-gray-300 text-green-600 focus:ring-green-500">
                                        <span>حاضر</span>
                                    </label>
                                    <label class="inline-flex items-center gap-2">
                                        <input type="radio" name="attendance[{{ $index }}][status]" value="absent" required
                                            @checked(old("attendance.$index.status") === 'absent')
                                            class="border-gray-300 text-red-600 focus:ring-red-500">
                                        <span>غائب</span>
                                    </label>
                                </div>
                            </fieldset>
                        @endforeach
                    </div>

                    <button type="submit"
                        class="mt-5 rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                        حفظ الحضور
                    </button>
                </form>
            @elseif ($existingAttendances->isEmpty())
                <p class="mt-6 rounded-lg bg-white p-6 text-center text-gray-600">مفيش مخدومين في الصف ده.</p>
            @else
                <p class="mt-6 rounded-lg bg-white p-6 text-center text-gray-600">تم تسجيل حضور جميع المخدومين لهذا التاريخ.</p>
            @endif
        @endif
    </main>
</body>
</html>
