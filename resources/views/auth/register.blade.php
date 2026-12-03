@php $title = 'طلب إنشاء حساب خادم'; @endphp

<x-layouts.auth :title="$title">
    <div class="p-8">
        <h1 class="mb-6 text-xl font-bold text-brand-900">{{ __('Request a servant account') }}</h1>

        <form method="POST" action="{{ route('register') }}" class="space-y-5" id="register-form">
            @csrf

            @if ($errors->any())
                <div role="alert" class="rounded-lg bg-error-bg px-4 py-3 text-sm text-error-text">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-text-secondary">
                    {{ __('Name') }}
                </label>
                <input
                    id="name" name="name" type="text"
                    value="{{ old('name') }}"
                    autocomplete="name" dir="rtl" required maxlength="255"
                    aria-describedby="name-error"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                           text-text-primary shadow-sm transition duration-150
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none"
                >
                <p id="name-error" class="mt-1.5 text-xs text-brand-700" aria-live="polite" hidden>
                    يجب كتابة الاسم باللغة العربية.
                </p>
            </div>

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-text-secondary">
                    {{ __('Email') }}
                </label>
                <input
                    id="email" name="email" type="email"
                    value="{{ old('email') }}"
                    required maxlength="255" dir="ltr"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                           text-text-primary shadow-sm transition duration-150 text-start
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none"
                >
            </div>

            <div>
                <label for="phone" class="mb-1.5 block text-sm font-medium text-text-secondary">
                    {{ __('Phone') }}
                </label>
                <input
                    id="phone" name="phone" type="tel"
                    value="{{ old('phone') }}"
                    maxlength="255" dir="ltr"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                           text-text-primary shadow-sm transition duration-150 text-start
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none"
                >
            </div>

            <div>
                <label for="current_password" class="mb-1.5 block text-sm font-medium text-text-secondary">
                    {{ __('Existing account password (for reapplication)') }}
                </label>
                <input
                    id="current_password" name="current_password" type="password"
                    autocomplete="current-password" dir="ltr"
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
                    autocomplete="new-password" required minlength="8" dir="ltr"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                           text-text-primary shadow-sm transition duration-150 text-start
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none"
                >
            </div>

            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-text-secondary">
                    {{ __('Confirm password') }}
                </label>
                <input
                    id="password_confirmation" name="password_confirmation" type="password"
                    autocomplete="new-password" required minlength="8" dir="ltr"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                           text-text-primary shadow-sm transition duration-150 text-start
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none"
                >
            </div>

            <button
                type="submit"
                class="w-full rounded-xl bg-brand-800 px-5 py-3 text-sm font-bold text-white
                       shadow-brand transition-all duration-200 hover:bg-brand-700
                       active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-brand-700"
            >
                {{ __('Submit request') }}
            </button>

            <p class="text-center">
                <a href="{{ route('login') }}"
                   class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
                    {{ __('Back to login') }}
                </a>
            </p>
        </form>
    </div>

    <script>
        const registrationForm = document.getElementById('register-form');
        const nameField = document.getElementById('name');
        const nameError = document.getElementById('name-error');
        const arabicNamePattern = /^(?=.*\p{Script=Arabic})(?=.*\p{Letter})(?!.*[\p{Number}\p{Punctuation}\p{Symbol}\p{Other}])[\p{Script=Arabic}\p{Mark}\u0640]+(?: [\p{Script=Arabic}\p{Mark}\u0640]+)*$/u;

        const validateName = () => {
            const isValid = nameField.value.trim() !== '' && arabicNamePattern.test(nameField.value);
            const errorMessage = isValid ? '' : nameError.textContent.trim();
            nameField.setCustomValidity(errorMessage);
            nameField.setAttribute('aria-invalid', String(!isValid));
            nameError.hidden = isValid;
        };

        nameField.addEventListener('input', validateName);
        nameField.addEventListener('invalid', validateName);
        registrationForm.addEventListener('submit', (event) => {
            validateName();
            if (!nameField.checkValidity()) {
                event.preventDefault();
                nameField.reportValidity();
            }
        });
    </script>
</x-layouts.auth>
