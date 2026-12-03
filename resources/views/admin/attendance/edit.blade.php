<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تعديل سجل الحضور - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-3xl px-6 py-12">
        <header>
            <a href="{{ route('admin.attendance.index', [
                'service_id' => $attendance->student->grade->service_id,
                'grade_id' => $attendance->student->grade_id,
                'attendance_date' => $attendance->attendance_date->toDateString(),
            ]) }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                العودة إلى سجل الحضور
            </a>
            <h1 class="mt-2 text-2xl font-semibold">تعديل سجل الحضور</h1>
        </header>

        @include('admin.students._feedback')

        @if ($errors->any())
            <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.attendance.update', $attendance) }}"
            class="mt-8 space-y-5 rounded-lg bg-white p-6 shadow sm:p-8">
            @csrf
            @method('PUT')

            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-gray-600">المخدوم</dt>
                    <dd class="mt-1 font-medium">{{ $attendance->student->full_name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600">الخدمة والصف</dt>
                    <dd class="mt-1 font-medium">
                        {{ __($attendance->student->grade->service->name) }} — {{ $attendance->student->grade->name }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600">التاريخ</dt>
                    <dd dir="ltr" class="mt-1 text-start font-medium">{{ $attendance->attendance_date->format('Y-m-d') }}</dd>
                </div>
            </dl>

            <fieldset>
                <legend class="mb-2 block text-sm font-medium">حالة الحضور</legend>
                <div class="flex gap-5">
                    <label class="inline-flex items-center gap-2">
                        <input type="radio" name="status" value="present" required
                            @checked(old('status', $attendance->status) === 'present')
                            class="border-gray-300 text-green-600 focus:ring-green-500">
                        <span>حاضر</span>
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="radio" name="status" value="absent" required
                            @checked(old('status', $attendance->status) === 'absent')
                            class="border-gray-300 text-red-600 focus:ring-red-500">
                        <span>غائب</span>
                    </label>
                </div>
                @error('status')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <button type="submit"
                class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                حفظ التغييرات
            </button>
        </form>
    </main>
</body>
</html>
