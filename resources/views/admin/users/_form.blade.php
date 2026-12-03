<form method="POST"
    action="{{ route('admin.users.update', $user) }}"
    class="space-y-5 rounded-lg bg-white p-6 shadow sm:p-8">
    @csrf
    @if ($user->exists)
        @method('PUT')
    @endif

    <div>
        <label for="name" class="mb-1 block text-sm font-medium">{{ __('Name') }}</label>
        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('name')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="mb-1 block text-sm font-medium">{{ __('Email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" dir="ltr"
            autocomplete="email"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('email')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone" class="mb-1 block text-sm font-medium">{{ __('Phone') }}</label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="255" dir="ltr"
            autocomplete="tel"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('phone')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="mb-1 block text-sm font-medium">{{ __('Password') }}</label>
        <input id="password" name="password" type="password" minlength="8"
            @required(! $user->exists) autocomplete="new-password"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @if ($user->exists)
            <p class="mt-1 text-sm text-gray-600">{{ __('Leave blank to keep the current password.') }}</p>
        @endif
        @error('password')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    @if ($user->exists && $user->hasRole('Servant'))
        <fieldset class="space-y-3">
            <legend class="text-sm font-medium">{{ __('Service access') }}</legend>
            @foreach ($services as $service)
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="service_ids[]" value="{{ $service->id }}"
                        @checked(in_array($service->id, (array) old('service_ids', $user->services->modelKeys())))>
                    <span>{{ __($service->name) }}</span>
                </label>
            @endforeach
            @error('service_ids')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
            @error('service_ids.*')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        </fieldset>
    @endif

    <button type="submit"
        class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
        {{ $user->exists ? __('Save changes') : __('Create account') }}
    </button>
</form>
