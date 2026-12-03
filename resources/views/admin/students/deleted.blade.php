<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('المخدومون المحذوفون') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-7xl px-6 py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.students.index') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    {{ __('العودة إلى المخدومين') }}
                </a>
                <h1 class="mt-2 text-2xl font-semibold">{{ __('المخدومون المحذوفون') }}</h1>
            </div>
        </header>

        @include('admin.students._feedback')

        <div class="mt-8 overflow-x-auto rounded-lg bg-white shadow">
            <table class="min-w-full divide-y divide-gray-200 text-start text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-600">
                    <tr>
                        <th scope="col" class="px-6 py-3">{{ __('المخدوم') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('الخدمة والصف') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('تاريخ الحذف') }}</th>
                        <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($students as $student)
                        <tr>
                            <td class="px-6 py-4 font-medium">{{ $student->full_name }}</td>
                            <td class="px-6 py-4">{{ __($student->grade->service->name) }} — {{ $student->grade->name }}</td>
                            <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start">{{ $student->deleted_at->format('Y-m-d H:i') }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <form method="POST" action="{{ route('admin.students.restore', $student->id) }}">
                                    @csrf
                                    <button type="submit" class="font-medium text-indigo-700 hover:text-indigo-900">
                                        {{ __('استعادة المخدوم') }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-gray-600">{{ __('لا توجد سجلات مخدومين محذوفة.') }}</td>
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
