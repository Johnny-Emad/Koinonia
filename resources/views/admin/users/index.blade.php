<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Manage users') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-7xl px-6 py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('dashboard') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    {{ __('Dashboard') }}
                </a>
                <h1 class="mt-2 text-2xl font-semibold">{{ __('User management') }}</h1>
            </div>
            <a href="{{ route('admin.users.create') }}"
                class="inline-flex items-center justify-center rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                {{ __('Create user') }}
            </a>
        </header>

        @include('admin.users._feedback')

        <div class="mt-8 overflow-x-auto rounded-lg bg-white shadow">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-600">
                    <tr>
                        <th scope="col" class="px-6 py-3">{{ __('Name') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('Email') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('Phone') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('Role') }}</th>
                        <th scope="col" class="px-6 py-3">{{ __('Status') }}</th>
                        <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($users as $user)
                        <tr>
                            <td class="whitespace-nowrap px-6 py-4 font-medium">{{ $user->name }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $user->email }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $user->phone ?: '—' }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $user->roles->first()?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($user->is_active)
                                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800">
                                        {{ __('Active') }}
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700">
                                        {{ __('Inactive') }}
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('admin.users.edit', $user) }}"
                                        class="font-medium text-indigo-700 hover:text-indigo-900">
                                        {{ __('Edit') }}
                                    </a>
                                    @if ($user->id !== auth()->id() || ! $user->is_active)
                                        <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">
                                            <button type="submit" class="font-medium text-gray-700 hover:text-gray-900">
                                                {{ $user->is_active ? __('Deactivate') : __('Activate') }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-gray-500">{{ __('Current account') }}</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-600">
                                {{ __('No users found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $users->links() }}
        </div>
    </main>
</body>
</html>
