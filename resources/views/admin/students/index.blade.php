<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('إدارة المخدومين') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-7xl px-6 py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('dashboard') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    {{ __('Dashboard') }}
                </a>
                <h1 class="mt-2 text-2xl font-semibold">{{ __('إدارة المخدومين') }}</h1>
            </div>
            <div class="flex flex-wrap gap-3">
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.students.deleted') }}"
                        class="inline-flex items-center justify-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        {{ __('المخدومون المحذوفون') }}
                    </a>
                @endif
                <a href="{{ route('admin.students.create') }}"
                    class="inline-flex items-center justify-center rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    {{ __('إضافة مخدوم') }}
                </a>
            </div>
        </header>

        @include('admin.students._feedback')

        @foreach ($undoStudents as $undoStudent)
            <div class="mt-4 flex flex-col gap-3 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between">
                <p>
                    {{ __('تم حذف سجل المخدوم :name من القوائم المعتادة. يمكنك التراجع خلال 30 ثانية.', ['name' => $undoStudent->full_name]) }}
                </p>
                <form method="POST" action="{{ route('admin.students.undo', $undoStudent->id) }}">
                    @csrf
                    <button type="submit"
                        class="rounded-md bg-amber-800 px-4 py-2 font-semibold text-white hover:bg-amber-700">
                        {{ __('تراجع عن الحذف') }}
                    </button>
                </form>
            </div>
        @endforeach

        <form method="GET" action="{{ route('admin.students.index') }}"
            class="mt-8 grid gap-4 rounded-lg bg-white p-5 shadow sm:grid-cols-2 lg:grid-cols-4">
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
                            {{ __($service->name) }}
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
            <table class="min-w-full divide-y divide-gray-200 text-start text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-600">
                    <tr>
                        <th scope="col" class="px-6 py-3">{{ __('الاسم') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('الخدمة') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('الصف') }}</th>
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
                            <td class="whitespace-nowrap px-6 py-4">{{ __($student->grade->service->name) }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $student->grade->name }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <a href="{{ route('admin.students.edit', $student) }}" class="font-medium text-indigo-700 hover:text-indigo-900">
                                    {{ __('تعديل') }}
                                </a>
                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('admin.students.confirm-destroy', $student) }}"
                                        class="ms-3 font-medium text-red-700 hover:text-red-900">
                                        {{ __('حذف') }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-gray-600">{{ __('مفيش مخدومين متاحين لعرضهم.') }}</td>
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
