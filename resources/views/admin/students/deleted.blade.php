@php $title = 'المخدومون المحذوفون'; @endphp

<x-layouts.app :title="$title">

    <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.students.index') }}"
               class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
                {{ __('العودة إلى المخدومين') }}
            </a>
            <h1 class="mt-2 text-2xl font-bold text-text-primary">{{ __('المخدومون المحذوفون') }}</h1>
        </div>
    </header>

    @include('admin.students._feedback')

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full divide-y divide-border text-start text-sm">
            <thead class="bg-parchment-50 text-xs font-semibold tracking-wide text-text-muted">
                <tr>
                    <th scope="col" class="px-6 py-3">{{ __('المخدوم') }}</th>
                    <th scope="col" class="px-6 py-3">{{ __('الخدمة والصف') }}</th>
                    <th scope="col" class="px-6 py-3">{{ __('تاريخ الحذف') }}</th>
                    <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($students as $student)
                    <tr class="transition hover:bg-brand-50/40">
                        <td class="px-6 py-4 font-medium text-text-primary">{{ $student->full_name }}</td>
                        <td class="px-6 py-4 text-text-secondary">
                            {{ __($student->grade->service->name) }} — {{ $student->grade->name }}
                        </td>
                        <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start text-text-muted">
                            {{ $student->deleted_at->format('Y-m-d H:i') }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <form method="POST" action="{{ route('admin.students.restore', $student->id) }}">
                                @csrf
                                <button type="submit"
                                    class="font-medium text-brand-700 transition hover:text-brand-900">
                                    {{ __('استعادة المخدوم') }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-text-muted">
                            {{ __('لا توجد سجلات مخدومين محذوفة.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $students->links() }}</div>

</x-layouts.app>
