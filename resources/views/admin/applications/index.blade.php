@php $title = 'طلبات الانضمام'; @endphp

<x-layouts.app :title="$title">

    <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.users.index') }}"
               class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
                {{ __('إدارة الخدام') }}
            </a>
            <h1 class="mt-2 text-2xl font-bold text-text-primary">{{ __('طلبات الانضمام') }}</h1>
        </div>
    </header>

    @include('admin.users._feedback')

    <div class="space-y-4">
        @forelse ($applications as $application)
            <article class="rounded-xl bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="font-semibold text-text-primary">{{ $application->user->name }}</h2>
                        <p dir="ltr" class="text-start text-sm text-text-muted">{{ $application->user->email }}</p>
                        <p class="mt-2 text-sm text-text-secondary">{{ __('الحالة') }}: {{ __($application->status) }}</p>
                    </div>
                    @if ($application->status === 'pending')
                        <div class="flex flex-col gap-3">
                            <form method="POST" action="{{ route('admin.applications.approve', $application) }}" class="space-y-2">
                                @csrf
                                @method('PATCH')
                                @foreach (\App\Models\Service::query()->orderBy('name')->get() as $service)
                                    <label class="flex items-center gap-2 text-sm text-text-secondary">
                                        <input type="checkbox" name="service_ids[]" value="{{ $service->id }}"
                                               class="rounded border-border text-brand-700 focus:ring-brand-300">
                                        {{ __($service->name) }}
                                    </label>
                                @endforeach
                                <button type="submit"
                                    class="rounded-lg bg-green-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-green-800">
                                    {{ __('قبول') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.applications.reject', $application) }}" class="space-y-2">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="rejection_reason" maxlength="2000"
                                       placeholder="{{ __('سبب الرفض') }}"
                                       class="block w-full rounded-lg border border-border px-3.5 py-2 text-sm
                                              focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                                <button type="submit"
                                    class="rounded-lg bg-red-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-red-800">
                                    {{ __('رفض') }}
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <p class="rounded-xl bg-white p-8 text-center text-text-muted">{{ __('لا توجد طلبات.') }}</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $applications->links() }}</div>

</x-layouts.app>
