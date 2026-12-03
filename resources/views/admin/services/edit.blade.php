@php $title = 'تعديل الخدمة'; @endphp

<x-layouts.app :title="$title">

    <header class="mb-6">
        <a href="{{ route('admin.services.index') }}"
           class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
            {{ __('العودة إلى الخدمات') }}
        </a>
        <h1 class="mt-2 text-2xl font-bold text-text-primary">{{ __('تعديل الخدمة') }}</h1>
    </header>

    @include('admin.users._feedback')

    <div class="mt-4 max-w-xl">
        @include('admin.services._form', ['service' => $service])
    </div>

</x-layouts.app>
