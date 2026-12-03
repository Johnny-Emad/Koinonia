<!DOCTYPE html>
<html lang="ar" dir="rtl">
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
            <div class="flex gap-3">
                <a href="{{ route('admin.applications.index') }}"
                    class="inline-flex items-center justify-center rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    {{ __('Applications') }}
                </a>
            </div>
        </header>

        @include('admin.users._feedback')

        <div dir="ltr" class="mt-8 overflow-x-auto rounded-lg bg-white shadow">
            <table dir="rtl" class="min-w-full divide-y divide-gray-200 text-start text-sm">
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
                            <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start">{{ $user->email }}</td>
                            <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start">{{ $user->phone ?: '—' }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ __($user->roles->first()?->name ?? '—') }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium
                                    {{ $user->account_status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                    {{ ucfirst(__($user->account_status ?: ($user->is_active ? 'active' : 'deactivated'))) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if (! $user->hasRole('Admin'))
                                        <a href="{{ route('admin.users.edit', $user) }}"
                                            class="font-medium text-indigo-700 hover:text-indigo-900">
                                            {{ __('Edit') }}
                                        </a>
                                        @if ($user->is_active)
                                            <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active" value="0">
                                                <button type="submit" class="font-medium text-gray-700 hover:text-gray-900">
                                                    {{ __('Deactivate') }}
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-xs text-gray-500">{{ __('Protected Admin account') }}</span>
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
