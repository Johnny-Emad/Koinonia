<form method="POST"
    action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}"
    enctype="multipart/form-data"
    class="space-y-5 rounded-lg bg-white p-6 shadow sm:p-8">
    @csrf
    @if ($student->exists)
        @method('PUT')
    @endif

    <div>
        <label for="full_name" class="mb-1 block text-sm font-medium">{{ __('الاسم الكامل') }}</label>
        <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $student->full_name) }}" required maxlength="255"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('full_name')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="grade_id" class="mb-1 block text-sm font-medium">{{ __('الخدمة والصف') }}</label>
        <select id="grade_id" name="grade_id" required
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">{{ __('اختر الصف') }}</option>
            @foreach ($grades as $grade)
                <option value="{{ $grade->id }}" @selected((string) old('grade_id', $student->grade_id) === (string) $grade->id)>
                    {{ $grade->service->name }} — {{ $grade->name }}
                </option>
            @endforeach
        </select>
        @error('grade_id')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="birth_date" class="mb-1 block text-sm font-medium">{{ __('تاريخ الميلاد') }}</label>
            <input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date', optional($student->birth_date)->format('Y-m-d')) }}"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('birth_date')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="status" class="mb-1 block text-sm font-medium">{{ __('الحالة') }}</label>
            <select id="status" name="status" required
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="active" @selected(old('status', $student->status ?: 'active') === 'active')>{{ __('نشط') }}</option>
                <option value="inactive" @selected(old('status', $student->status) === 'inactive')>{{ __('غير نشط') }}</option>
            </select>
            @error('status')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="phone" class="mb-1 block text-sm font-medium">{{ __('الهاتف') }}</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', $student->phone) }}" maxlength="255"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('phone')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="email" class="mb-1 block text-sm font-medium">{{ __('البريد الإلكتروني') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $student->email) }}" maxlength="255"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('email')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="address" class="mb-1 block text-sm font-medium">{{ __('العنوان') }}</label>
        <textarea id="address" name="address" rows="3" maxlength="2000"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('address', $student->address) }}</textarea>
        @error('address')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="profile_photo" class="mb-1 block text-sm font-medium">{{ __('الصورة الشخصية') }}</label>
        @if ($student->exists && $student->profile_photo_path)
            <img src="{{ route('admin.students.photo', $student) }}" alt="" class="mb-3 h-24 w-24 rounded-full object-cover">
        @endif
        <input id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            class="block w-full text-sm text-gray-700">
        @error('profile_photo')
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit"
        class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
        {{ $student->exists ? __('حفظ التغييرات') : __('إضافة الطالب') }}
    </button>
</form>
