<form method="POST"
    action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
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
        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255"
            autocomplete="email"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('email')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone" class="mb-1 block text-sm font-medium">{{ __('Phone') }}</label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="255"
            autocomplete="tel"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('phone')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="role" class="mb-1 block text-sm font-medium">{{ __('Role') }}</label>
        <select id="role" name="role" required
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @foreach ($roles as $assignableRole)
                <option value="{{ $assignableRole }}"
                    @selected(old('role', $user->exists ? $user->getRoleNames()->first() : 'Servant') === $assignableRole)
                    @disabled($user->exists && $user->id === auth()->id() && $assignableRole !== 'Admin')>
                    {{ $assignableRole }}
                </option>
            @endforeach
        </select>
        @error('role')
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

    <button type="submit"
        class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
        {{ $user->exists ? __('Save changes') : __('Create account') }}
    </button>
</form>
