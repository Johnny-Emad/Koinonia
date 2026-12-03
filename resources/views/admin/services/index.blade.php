@php $title = 'إدارة الخدمات'; @endphp

<x-layouts.app :title="$title">

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-text-primary">{{ __('إدارة الخدمات') }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.grades.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-border bg-white
                       px-4 py-2 text-sm font-semibold text-text-secondary shadow-sm transition
                       hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                {{ __('إدارة الصفوف') }}
            </a>
            <a href="{{ route('admin.services.create') }}"
                class="inline-flex items-center justify-center rounded-lg bg-brand-800 px-4 py-2
                       text-sm font-semibold text-white shadow-brand transition
                       hover:bg-brand-700 active:scale-[0.98]">
                {{ __('إنشاء خدمة') }}
            </a>
        </div>
    </header>

    @include('admin.users._feedback')

    <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full divide-y divide-border text-start text-sm">
            <thead class="bg-parchment-50 text-xs font-semibold tracking-wide text-text-muted">
                <tr>
                    <th scope="col" class="px-6 py-3">{{ __('اسم الخدمة') }}</th>
                    <th scope="col" class="px-6 py-3">{{ __('المعرّف') }}</th>
                    <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('الإجراءات') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($services as $service)
                    <tr class="transition hover:bg-brand-50/40">
                        <td class="whitespace-nowrap px-6 py-4 font-medium text-text-primary">{{ __($service->name) }}</td>
                        <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start text-text-secondary">{{ $service->slug }}</td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <a href="{{ route('admin.services.edit', $service) }}"
                                class="font-medium text-brand-700 transition hover:text-brand-900">
                                {{ __('تعديل') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-10 text-center text-text-muted">
                            {{ __('لا توجد خدمات بعد.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $services->links() }}</div>

</x-layouts.app>
