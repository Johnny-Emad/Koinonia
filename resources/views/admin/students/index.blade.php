@php $title = 'إدارة المخدومين'; @endphp

<x-layouts.app :title="$title">

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-text-primary">{{ __('إدارة المخدومين') }}</h1>
        <div class="flex flex-wrap gap-3">
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.students.deleted') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-border bg-white
                           px-4 py-2 text-sm font-semibold text-text-secondary shadow-sm transition
                           hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                    {{ __('المخدومون المحذوفون') }}
                </a>
            @endif
            <a href="{{ route('admin.students.create') }}"
                class="inline-flex items-center justify-center rounded-lg bg-brand-800 px-4 py-2
                       text-sm font-semibold text-white shadow-brand transition
                       hover:bg-brand-700 active:scale-[0.98]">
                {{ __('إضافة مخدوم') }}
            </a>
        </div>
    </header>

    @include('admin.students._feedback')

    @foreach ($undoStudents as $undoStudent)
        <div class="mt-4 flex flex-col gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3
                    text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between">
            <p>
                {{ __('تم حذف سجل المخدوم :name من القوائم المعتادة. يمكنك التراجع خلال 30 ثانية.', ['name' => $undoStudent->full_name]) }}
            </p>
            <form method="POST" action="{{ route('admin.students.undo', $undoStudent->id) }}">
                @csrf
                <button type="submit"
                    class="rounded-lg bg-amber-800 px-4 py-2 font-semibold text-white hover:bg-amber-700">
                    {{ __('تراجع عن الحذف') }}
                </button>
            </form>
        </div>
    @endforeach

    <form method="GET" action="{{ route('admin.students.index') }}"
        class="mt-6 grid gap-4 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="search" class="mb-1 block text-sm font-medium text-text-secondary">{{ __('البحث بالاسم') }}</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
        </div>
        <div>
            <label for="service_id" class="mb-1 block text-sm font-medium text-text-secondary">{{ __('الخدمة') }}</label>
            <select id="service_id" name="service_id"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                <option value="">{{ __('كل الخدمات') }}</option>
                @foreach ($services as $service)
                    <option value="{{ $service->id }}" @selected((string) ($filters['service_id'] ?? '') === (string) $service->id)>
                        {{ __($service->name) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="grade_id" class="mb-1 block text-sm font-medium text-text-secondary">{{ __('الصف') }}</label>
            <select id="grade_id" name="grade_id"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                <option value="">{{ __('كل الصفوف') }}</option>
                @foreach ($grades as $grade)
                    <option value="{{ $grade->id }}" @selected((string) ($filters['grade_id'] ?? '') === (string) $grade->id)>
                        {{ $grade->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit"
                class="rounded-lg bg-brand-800 px-4 py-2.5 text-sm font-semibold text-white
                       shadow-brand transition hover:bg-brand-700">
                {{ __('تصفية') }}
            </button>
            <a href="{{ route('admin.students.index') }}"
                class="rounded-lg border border-border bg-white px-4 py-2.5 text-sm font-semibold
                       text-text-secondary transition hover:bg-gray-50">
                {{ __('إعادة تعيين') }}
            </a>
        </div>
    </form>

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full divide-y divide-border text-start text-sm">
            <thead class="bg-parchment-50 text-xs font-semibold tracking-wide text-text-muted">
                <tr>
                    <th scope="col" class="px-6 py-3">{{ __('الاسم') }}</th>
                    <th scope="col" class="px-6 py-3">{{ __('الخدمة') }}</th>
                    <th scope="col" class="px-6 py-3">{{ __('الصف') }}</th>
                    <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($students as $student)
                    <tr class="transition hover:bg-brand-50/40">
                        <td class="whitespace-nowrap px-6 py-4 font-medium">
                            <a href="{{ route('admin.students.show', $student) }}"
                               class="text-brand-700 transition hover:text-brand-900">
                                {{ $student->full_name }}
                            </a>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-text-secondary">{{ __($student->grade->service->name) }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-text-secondary">{{ $student->grade->name }}</td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <a href="{{ route('admin.students.edit', $student) }}"
                               class="font-medium text-brand-700 transition hover:text-brand-900">
                                {{ __('تعديل') }}
                            </a>
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.students.confirm-destroy', $student) }}"
                                    class="ms-4 font-medium text-red-700 transition hover:text-red-900">
                                    {{ __('حذف') }}
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-text-muted">
                            {{ __('مفيش مخدومين متاحين لعرضهم.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $students->links() }}</div>

</x-layouts.app>
