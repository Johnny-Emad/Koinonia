@php $title = 'إدارة الخدام'; @endphp

<x-layouts.app :title="$title">

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-text-primary">{{ __('إدارة الخدام') }}</h1>
        <div class="flex gap-3">
            <a href="{{ route('admin.applications.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-border bg-white
                       px-4 py-2 text-sm font-semibold text-text-secondary shadow-sm transition
                       hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                {{ __('طلبات الانضمام') }}
            </a>
        </div>
    </header>

    @include('admin.users._feedback')

    <div dir="ltr" class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm">
        <table dir="rtl" class="min-w-full divide-y divide-border text-start text-sm">
            <thead class="bg-parchment-50 text-xs font-semibold tracking-wide text-text-muted">
                <tr>
                    <th scope="col" class="px-6 py-3">{{ __('الاسم') }}</th>
                    <th scope="col" class="px-6 py-3">{{ __('البريد الإلكتروني') }}</th>
                    <th scope="col" class="px-6 py-3">{{ __('الهاتف') }}</th>
                    <th scope="col" class="px-6 py-3">{{ __('الدور') }}</th>
                    <th scope="col" class="px-6 py-3">{{ __('الحالة') }}</th>
                    <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('الإجراءات') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($users as $user)
                    <tr class="transition hover:bg-brand-50/40">
                        <td class="whitespace-nowrap px-6 py-4 font-medium text-text-primary">{{ $user->name }}</td>
                        <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start text-text-secondary">{{ $user->email }}</td>
                        <td dir="ltr" class="whitespace-nowrap px-6 py-4 text-start text-text-secondary">{{ $user->phone ?: '—' }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-text-secondary">{{ __($user->roles->first()?->name ?? '—') }}</td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ $user->account_status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                {{ ucfirst(__($user->account_status ?: ($user->is_active ? 'active' : 'deactivated'))) }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="flex items-center gap-3">
                                @if (! $user->hasRole('Admin'))
                                    <a href="{{ route('admin.users.edit', $user) }}"
                                        class="font-medium text-brand-700 transition hover:text-brand-900">
                                        {{ __('تعديل') }}
                                    </a>
                                    @if ($user->is_active)
                                        <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="0">
                                            <button type="submit" class="font-medium text-text-muted transition hover:text-text-secondary">
                                                {{ __('تعطيل') }}
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <span class="text-xs text-text-muted">{{ __('حساب محمي') }}</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-text-muted">
                            {{ __('لا يوجد مستخدمون.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $users->links() }}</div>

</x-layouts.app>
