@php $title = 'تسجيل الدخول'; @endphp

<x-layouts.auth :title="$title">
    <div class="p-8">
        <h1 class="mb-6 text-xl font-bold text-brand-900">تسجيل الدخول</h1>

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf

            @if (session('status'))
                <div role="status" class="rounded-lg bg-success-bg px-4 py-3 text-sm text-success-text">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-lg bg-error-bg px-4 py-3 text-sm text-error-text">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-text-secondary">
                    {{ __('Email') }}
                </label>
                <input
                    id="email" name="email" type="email"
                    value="{{ old('email') }}"
                    required autofocus autocomplete="username"
                    dir="ltr"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                           text-text-primary shadow-sm transition duration-150 text-start
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-text-secondary">
                    {{ __('Password') }}
                </label>
                <input
                    id="password" name="password" type="password"
                    required autocomplete="current-password"
                    dir="ltr"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                           text-text-primary shadow-sm transition duration-150 text-start
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none"
                >
            </div>

            <label for="remember" class="flex items-center gap-2.5 text-sm text-text-muted">
                <input
                    id="remember" name="remember" type="checkbox" value="1"
                    class="rounded border-border text-brand-700 focus:ring-brand-300"
                >
                {{ __('Remember me') }}
            </label>

            <button
                type="submit"
                class="w-full rounded-xl bg-brand-800 px-5 py-3 text-sm font-bold text-white
                       shadow-brand transition-all duration-200 hover:bg-brand-700
                       active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-brand-700"
            >
                {{ __('Log in') }}
            </button>

            <p class="text-center">
                <a href="{{ route('register') }}"
                   class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
                    {{ __('Request a servant account') }}
                </a>
            </p>
        </form>
    </div>
</x-layouts.auth>
