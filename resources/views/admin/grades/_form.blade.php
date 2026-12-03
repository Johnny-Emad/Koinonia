<form method="POST"
    action="{{ $grade->exists ? route('admin.grades.update', $grade) : route('admin.grades.store') }}"
    class="space-y-5 rounded-lg bg-white p-6 shadow sm:p-8">
    @csrf
    @if ($grade->exists)
        @method('PUT')
    @endif

    <div>
        <label for="service_id" class="mb-1 block text-sm font-medium">الخدمة</label>
        <select id="service_id" name="service_id" required
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">اختر الخدمة</option>
            @foreach ($services as $service)
                <option value="{{ $service->id }}"
                    @selected((string) old('service_id', $grade->service_id) === (string) $service->id)>
                    {{ __($service->name) }}
                </option>
            @endforeach
        </select>
        @error('service_id')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="level" class="mb-1 block text-sm font-medium">المستوى</label>
        <select id="level" name="level" required
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @foreach ([1, 2, 3] as $level)
                <option value="{{ $level }}" @selected((string) old('level', $grade->level ?? 1) === (string) $level)>
                    المستوى {{ $level }}
                </option>
            @endforeach
        </select>
        @error('level')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
        <p class="mt-1 text-sm text-gray-600">
            تُحدد الأسماء تلقائيًا: أولى إعدادي، تانية إعدادي، تالتة إعدادي، أولى ثانوي، تانية ثانوي، تالتة ثانوي.
        </p>
    </div>

    <button type="submit"
        class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
        {{ $grade->exists ? 'حفظ التعديلات' : 'إنشاء الصف' }}
    </button>
</form>
