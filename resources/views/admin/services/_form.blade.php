<form method="POST"
    action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}"
    class="space-y-5 rounded-lg bg-white p-6 shadow sm:p-8">
    @csrf
    @if ($service->exists)
        @method('PUT')
    @endif

    <div>
        <label for="name" class="mb-1 block text-sm font-medium">اسم الخدمة</label>
        <input id="name" name="name" type="text" value="{{ old('name', $service->name) }}" required maxlength="255"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('name')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="slug" class="mb-1 block text-sm font-medium">المعرّف (Slug)</label>
        <input id="slug" name="slug" type="text" value="{{ old('slug', $service->slug) }}" required maxlength="255"
            dir="ltr"
            class="block w-full rounded-md border-gray-300 text-start shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('slug')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit"
        class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
        {{ $service->exists ? 'حفظ التعديلات' : 'إنشاء الخدمة' }}
    </button>
</form>
