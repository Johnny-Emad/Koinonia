<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Servant registration') }} - {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-6 py-12">
        <form method="POST" action="{{ route('register') }}" class="space-y-5 rounded-lg bg-white p-8 shadow">
            @csrf
            <h1 class="text-xl font-medium">{{ __('Request a servant account') }}</h1>

            @if ($errors->any())
                <div role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="name" class="mb-1 block text-sm font-medium">{{ __('Name') }}</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" dir="rtl" required maxlength="255" aria-describedby="name-error" class="block w-full rounded-md border-gray-300">
                <p id="name-error" class="mt-1 text-sm text-red-700" aria-live="polite" hidden>يجب كتابة الاسم باللغة العربية.</p>
            </div>
            <div>
                <label for="email" class="mb-1 block text-sm font-medium">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" dir="ltr" class="block w-full rounded-md border-gray-300 text-start">
            </div>
            <div>
                <label for="phone" class="mb-1 block text-sm font-medium">{{ __('Phone') }}</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="255" dir="ltr" class="block w-full rounded-md border-gray-300 text-start">
            </div>
            <div>
                <label for="current_password" class="mb-1 block text-sm font-medium">{{ __('Existing account password (for reapplication)') }}</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" dir="ltr" class="block w-full rounded-md border-gray-300 text-start">
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">{{ __('Password') }}</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" dir="ltr" class="block w-full rounded-md border-gray-300 text-start">
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium">{{ __('Confirm password') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" dir="ltr" class="block w-full rounded-md border-gray-300 text-start">
            </div>
            <button type="submit" class="w-full rounded-md bg-gray-800 px-4 py-2 font-semibold text-white">
                {{ __('Submit request') }}
            </button>
            <a href="{{ route('login') }}" class="block text-center text-sm font-medium text-indigo-700">{{ __('Back to login') }}</a>
        </form>
    </main>
    <script>
        const registrationForm = document.querySelector('form');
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
</body>
</html>
