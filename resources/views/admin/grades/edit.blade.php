@php $title = 'تعديل الصف'; @endphp

<x-layouts.app :title="$title">

    <header class="mb-6">
        <a href="{{ route('admin.grades.index') }}"
           class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
            {{ __('العودة إلى الصفوف') }}
        </a>
        <h1 class="mt-2 text-2xl font-bold text-text-primary">{{ __('تعديل الصف') }}</h1>
    </header>

    @include('admin.users._feedback')

    <div class="mt-4 max-w-xl">
        @include('admin.grades._form', ['grade' => $grade, 'services' => $services])
    </div>

</x-layouts.app>
