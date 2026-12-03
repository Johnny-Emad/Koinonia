@php $title = 'إدارة الصفوف'; @endphp

<x-layouts.app :title="$title">

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-text-primary">{{ __('إدارة الصفوف') }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.services.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-border bg-white
                       px-4 py-2 text-sm font-semibold text-text-secondary shadow-sm transition
                       hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                {{ __('إدارة الخدمات') }}
            </a>
            <a href="{{ route('admin.grades.create') }}"
                class="inline-flex items-center justify-center rounded-lg bg-brand-800 px-4 py-2
                       text-sm font-semibold text-white shadow-brand transition
                       hover:bg-brand-700 active:scale-[0.98]">
                {{ __('إنشاء صف') }}
            </a>
        </div>
    </header>

    @include('admin.users._feedback')

    <div class="mt-6 space-y-6">
        @forelse ($services as $service)
            <section class="overflow-hidden rounded-xl bg-white shadow-sm">
                <h2 class="border-b border-border px-6 py-4 text-base font-semibold text-text-primary">
                    {{ __($service->name) }}
                </h2>
                @if ($service->grades->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-border text-start text-sm">
                            <thead class="bg-parchment-50 text-xs font-semibold tracking-wide text-text-muted">
                                <tr>
                                    <th scope="col" class="px-6 py-3">{{ __('اسم الصف') }}</th>
                                    <th scope="col" class="px-6 py-3">{{ __('المستوى') }}</th>
                                    <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('الإجراءات') }}</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach ($service->grades as $grade)
                                    <tr class="transition hover:bg-brand-50/40">
                                        <td class="whitespace-nowrap px-6 py-4 font-medium text-text-primary">{{ $grade->name }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-text-secondary">{{ $grade->level }}</td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <a href="{{ route('admin.grades.edit', $grade) }}"
                                                class="font-medium text-brand-700 transition hover:text-brand-900">
                                                {{ __('تعديل') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="px-6 py-5 text-sm text-text-muted">{{ __('لا توجد صفوف مضافة لهذه الخدمة بعد.') }}</p>
                @endif
            </section>
        @empty
            <p class="rounded-xl bg-white p-6 text-center text-text-muted">
                {{ __('أضف خدمة أولًا لتبدأ إدارة الصفوف.') }}
            </p>
        @endforelse
    </div>

</x-layouts.app>
