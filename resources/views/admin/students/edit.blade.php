@php $title = 'تعديل بيانات المخدوم'; @endphp

<x-layouts.app :title="$title">

    <header class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('admin.students.show', $student) }}"
               class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
                {{ __('عرض بيانات المخدوم') }}
            </a>
            <h1 class="mt-2 text-2xl font-bold text-text-primary">{{ __('تعديل بيانات المخدوم') }}</h1>
        </div>
    </header>

    @include('admin.students._feedback')

    <div class="mt-4">
        @include('admin.students._form')
    </div>

</x-layouts.app>
