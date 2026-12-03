@php $title = 'إضافة مخدوم'; @endphp

<x-layouts.app :title="$title">

    <header class="mb-6">
        <a href="{{ route('admin.students.index') }}"
           class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
            {{ __('العودة إلى المخدومين') }}
        </a>
        <h1 class="mt-2 text-2xl font-bold text-text-primary">{{ __('إضافة مخدوم') }}</h1>
    </header>

    @include('admin.students._feedback')

    <div class="mt-4">
        @include('admin.students._form')
    </div>

</x-layouts.app>
