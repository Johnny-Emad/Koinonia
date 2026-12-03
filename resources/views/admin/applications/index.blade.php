<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Servant applications') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-7xl px-6 py-12">
        <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-indigo-700">{{ __('User management') }}</a>
        <h1 class="mt-2 text-2xl font-semibold">{{ __('Servant applications') }}</h1>
        @include('admin.users._feedback')

        <div class="mt-8 space-y-4">
            @forelse ($applications as $application)
                <article class="rounded-lg bg-white p-6 shadow">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 class="font-semibold">{{ $application->user->name }}</h2>
                            <p class="text-sm text-gray-600">{{ $application->user->email }}</p>
                            <p class="mt-2 text-sm">{{ __('Status') }}: {{ __($application->status) }}</p>
                        </div>
                        @if ($application->status === 'pending')
                            <div class="flex flex-col gap-3">
                                <form method="POST" action="{{ route('admin.applications.approve', $application) }}" class="space-y-2">
                                    @csrf
                                    @method('PATCH')
                                    @foreach (\App\Models\Service::query()->orderBy('name')->get() as $service)
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" class="rounded">
                                            {{ $service->name }}
                                        </label>
                                    @endforeach
                                    <button type="submit" class="rounded-md bg-green-700 px-3 py-2 text-sm font-semibold text-white">
                                        {{ __('Approve') }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.applications.reject', $application) }}" class="space-y-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text" name="rejection_reason" maxlength="2000" placeholder="{{ __('Reason') }}" class="block rounded-md border-gray-300 text-sm">
                                    <button type="submit" class="rounded-md bg-red-700 px-3 py-2 text-sm font-semibold text-white">
                                        {{ __('Reject') }}
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-lg bg-white p-8 text-center text-gray-600">{{ __('No applications found.') }}</p>
            @endforelse
        </div>

        <div class="mt-6">{{ $applications->links() }}</div>
    </main>
</body>
</html>
