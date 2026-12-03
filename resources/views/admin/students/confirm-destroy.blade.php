<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('تأكيد حذف المخدوم') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-2xl px-6 py-12">
        <a href="{{ route('admin.students.index') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
            {{ __('العودة إلى المخدومين') }}
        </a>
        <section class="mt-6 rounded-lg border border-red-200 bg-white p-6 shadow sm:p-8">
            <h1 class="text-2xl font-semibold">{{ __('تأكيد حذف المخدوم') }}</h1>
            <p class="mt-4 text-lg font-medium">{{ $student->full_name }}</p>
            <p class="mt-1 text-sm text-gray-600">{{ __($student->grade->service->name) }} — {{ $student->grade->name }}</p>
            <p class="mt-5 rounded-md bg-red-50 p-4 text-sm text-red-800">
                {{ __('سيُحذف سجل هذا المخدوم من القوائم المعتادة، مع الاحتفاظ به وبسجل الحضور لإمكانية استعادته بواسطة مسؤول النظام.') }}
            </p>

            @if ($errors->any())
                <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.students.destroy', $student) }}" class="mt-6 space-y-5">
                @csrf
                @method('DELETE')
                <label class="flex items-start gap-3 text-sm font-medium text-gray-800">
                    <input type="checkbox" name="confirmation" value="1" required
                        class="mt-0.5 rounded border-gray-300 text-red-700 focus:ring-red-600">
                    <span>{{ __('أؤكد حذف سجل المخدوم :name.', ['name' => $student->full_name]) }}</span>
                </label>
                <div class="flex flex-wrap gap-3">
                    <button type="submit"
                        class="rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800">
                        {{ __('تأكيد الحذف') }}
                    </button>
                    <a href="{{ route('admin.students.index') }}"
                        class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        {{ __('إلغاء') }}
                    </a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
