@php $title = 'تأكيد حذف المخدوم'; @endphp

<x-layouts.app :title="$title">

    <div class="mx-auto max-w-2xl">
        <a href="{{ route('admin.students.index') }}"
           class="text-sm font-medium text-brand-700 transition hover:text-brand-900">
            {{ __('العودة إلى المخدومين') }}
        </a>

        <section class="mt-6 rounded-xl border border-red-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold text-text-primary">{{ __('تأكيد حذف المخدوم') }}</h1>
            <p class="mt-4 text-lg font-semibold text-text-primary">{{ $student->full_name }}</p>
            <p class="mt-1 text-sm text-text-muted">
                {{ __($student->grade->service->name) }} — {{ $student->grade->name }}
            </p>
            <p class="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-800">
                {{ __('سيُحذف سجل هذا المخدوم من القوائم المعتادة، مع الاحتفاظ به وبسجل الحضور لإمكانية استعادته بواسطة مسؤول النظام.') }}
            </p>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.students.destroy', $student) }}" class="mt-6 space-y-5">
                @csrf
                @method('DELETE')
                <label class="flex items-start gap-3 text-sm font-medium text-text-secondary">
                    <input type="checkbox" name="confirmation" value="1" required
                        class="mt-0.5 rounded border-border text-red-700 focus:ring-red-300">
                    <span>{{ __('أؤكد حذف سجل المخدوم :name.', ['name' => $student->full_name]) }}</span>
                </label>
                <div class="flex flex-wrap gap-3">
                    <button type="submit"
                        class="rounded-lg bg-red-700 px-5 py-2.5 text-sm font-semibold text-white
                               transition hover:bg-red-800 active:scale-[0.98]">
                        {{ __('تأكيد الحذف') }}
                    </button>
                    <a href="{{ route('admin.students.index') }}"
                        class="rounded-lg border border-border bg-white px-5 py-2.5 text-sm font-semibold
                               text-text-secondary transition hover:bg-gray-50">
                        {{ __('إلغاء') }}
                    </a>
                </div>
            </form>
        </section>
    </div>

</x-layouts.app>
