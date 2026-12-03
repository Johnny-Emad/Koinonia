@php $title = 'إنشاء مستخدم'; @endphp

<x-layouts.app :title="$title">

    <header class="mb-6">
        <a href="{{ route('admin.users.index') }}"
           class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
            {{ __('العودة إلى الخدام') }}
        </a>
        <h1 class="mt-2 text-2xl font-bold text-text-primary">{{ __('إنشاء مستخدم') }}</h1>
    </header>

    @include('admin.users._feedback')

    <div class="mt-4 max-w-xl">
        @include('admin.users._form', ['user' => $user, 'roles' => $roles])
    </div>

</x-layouts.app>
