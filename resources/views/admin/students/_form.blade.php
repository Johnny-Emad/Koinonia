<form method="POST"
    action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}"
    enctype="multipart/form-data"
    class="space-y-5 rounded-xl bg-white p-6 shadow-sm sm:p-8">
    @csrf
    @if ($student->exists)
        @method('PUT')
    @endif

    <div>
        <label for="full_name" class="mb-1.5 block text-sm font-medium text-text-secondary">
            {{ __('الاسم الكامل للمخدوم') }}
        </label>
        <input id="full_name" name="full_name" type="text"
            value="{{ old('full_name', $student->full_name) }}" required maxlength="255"
            class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                   shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
        @error('full_name')
            <p class="mt-1.5 text-xs text-brand-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="grade_id" class="mb-1.5 block text-sm font-medium text-text-secondary">
            {{ __('الخدمة والصف') }}
        </label>
        <select id="grade_id" name="grade_id" required
            class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                   shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
            <option value="">{{ __('اختر الصف') }}</option>
            @foreach ($grades as $grade)
                <option value="{{ $grade->id }}"
                    @selected((string) old('grade_id', $student->grade_id) === (string) $grade->id)>
                    {{ __($grade->service->name) }} — {{ $grade->name }}
                </option>
            @endforeach
        </select>
        @error('grade_id')
            <p class="mt-1.5 text-xs text-brand-700">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="birth_date" class="mb-1.5 block text-sm font-medium text-text-secondary">
                {{ __('تاريخ الميلاد') }}
            </label>
            <input id="birth_date" name="birth_date" type="date" required
                max="{{ today()->toDateString() }}"
                value="{{ old('birth_date', optional($student->birth_date)->format('Y-m-d')) }}"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
            @error('birth_date')
                <p class="mt-1.5 text-xs text-brand-700">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="phone" class="mb-1.5 block text-sm font-medium text-text-secondary">
                {{ __('الهاتف الشخصي') }}
            </label>
            <input id="phone" name="phone" type="tel"
                value="{{ old('phone', $student->phone) }}" maxlength="255" dir="ltr"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       text-start shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
            @error('phone')
                <p class="mt-1.5 text-xs text-brand-700">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="guardian_phone" class="mb-1.5 block text-sm font-medium text-text-secondary">
                {{ __('هاتف ولي الأمر الإضافي') }}
            </label>
            <input id="guardian_phone" name="guardian_phone" type="tel"
                value="{{ old('guardian_phone', $student->guardian_phone) }}" maxlength="255" dir="ltr"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       text-start shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
            @error('guardian_phone')
                <p class="mt-1.5 text-xs text-brand-700">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-text-secondary">
                {{ __('البريد الإلكتروني') }}
            </label>
            <input id="email" name="email" type="email"
                value="{{ old('email', $student->email) }}" maxlength="255" dir="ltr"
                class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                       text-start shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
            @error('email')
                <p class="mt-1.5 text-xs text-brand-700">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="address" class="mb-1.5 block text-sm font-medium text-text-secondary">
            {{ __('العنوان') }}
        </label>
        <textarea id="address" name="address" rows="3" maxlength="2000"
            class="block w-full rounded-lg border border-border bg-white px-3.5 py-2.5 text-sm
                   shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">{{ old('address', $student->address) }}</textarea>
        @error('address')
            <p class="mt-1.5 text-xs text-brand-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="profile_photo" class="mb-1.5 block text-sm font-medium text-text-secondary">
            {{ __('الصورة الشخصية') }}
        </label>
        @if ($student->exists && $student->profile_photo_path)
            <img src="{{ route('admin.students.photo', $student) }}" alt=""
                class="mb-3 h-24 w-24 rounded-full object-cover ring-2 ring-brand-200">
        @endif
        <input id="profile_photo" name="profile_photo" type="file"
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            class="block w-full text-sm text-text-muted">
        @error('profile_photo')
            <p class="mt-1.5 text-xs text-brand-700">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit"
        class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white shadow-brand
               transition hover:bg-brand-700 active:scale-[0.98]">
        {{ $student->exists ? __('حفظ التغييرات') : __('إضافة مخدوم') }}
    </button>
</form>
