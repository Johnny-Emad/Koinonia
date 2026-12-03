<form method="POST"
    action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}"
    enctype="multipart/form-data"
    class="space-y-6 rounded-2xl border border-border/70 bg-white p-5 shadow-sm sm:p-7">
    @csrf
    @if ($student->exists)
        @method('PUT')
    @endif

    <fieldset class="min-w-0 space-y-5">
        <legend class="mb-4 w-full border-b border-border/70 pb-3 text-base font-bold text-text-primary">
            {{ __('البيانات الأساسية') }}
        </legend>

        <div class="grid min-w-0 gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="full_name" class="mb-2 block text-sm font-semibold text-text-secondary">
                    {{ __('الاسم الكامل للمخدوم') }}
                </label>
                <input id="full_name" name="full_name" type="text"
                    value="{{ old('full_name', $student->full_name) }}" required maxlength="255"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-3 text-sm text-text-primary
                           shadow-sm transition placeholder:text-text-muted
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                @error('full_name')
                    <p class="mt-2 text-xs font-medium text-brand-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="grade_id" class="mb-2 block text-sm font-semibold text-text-secondary">
                    {{ __('الخدمة والصف') }}
                </label>
                <select id="grade_id" name="grade_id" required
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-3 text-sm text-text-primary
                           shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                    <option value="">{{ __('اختر الصف') }}</option>
                    @foreach ($grades as $grade)
                        <option value="{{ $grade->id }}"
                            @selected((string) old('grade_id', $student->grade_id) === (string) $grade->id)>
                            {{ __($grade->service->name) }} — {{ $grade->name }}
                        </option>
                    @endforeach
                </select>
                @error('grade_id')
                    <p class="mt-2 text-xs font-medium text-brand-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="birth_date" class="mb-2 block text-sm font-semibold text-text-secondary">
                    {{ __('تاريخ الميلاد') }}
                </label>
                <input id="birth_date" name="birth_date" type="date" required
                    max="{{ today()->toDateString() }}"
                    value="{{ old('birth_date', optional($student->birth_date)->format('Y-m-d')) }}"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-3 text-sm text-text-primary
                           shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                @error('birth_date')
                    <p class="mt-2 text-xs font-medium text-brand-700">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="min-w-0 space-y-5">
        <legend class="mb-4 w-full border-b border-border/70 pb-3 text-base font-bold text-text-primary">
            {{ __('بيانات التواصل') }}
        </legend>

        <div class="grid min-w-0 gap-5 sm:grid-cols-2">
            <div>
                <label for="phone" class="mb-2 block text-sm font-semibold text-text-secondary">
                    {{ __('الهاتف الشخصي') }}
                </label>
                <input id="phone" name="phone" type="tel"
                    value="{{ old('phone', $student->phone) }}" maxlength="255" dir="ltr"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-3 text-sm
                           text-start text-text-primary shadow-sm transition
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                @error('phone')
                    <p class="mt-2 text-xs font-medium text-brand-700">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="guardian_phone" class="mb-2 block text-sm font-semibold text-text-secondary">
                    {{ __('هاتف ولي الأمر الإضافي') }}
                </label>
                <input id="guardian_phone" name="guardian_phone" type="tel"
                    value="{{ old('guardian_phone', $student->guardian_phone) }}" maxlength="255" dir="ltr"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-3 text-sm
                           text-start text-text-primary shadow-sm transition
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                @error('guardian_phone')
                    <p class="mt-2 text-xs font-medium text-brand-700">{{ $message }}</p>
                @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="email" class="mb-2 block text-sm font-semibold text-text-secondary">
                    {{ __('البريد الإلكتروني') }}
                </label>
                <input id="email" name="email" type="email"
                    value="{{ old('email', $student->email) }}" maxlength="255" dir="ltr"
                    class="block w-full rounded-lg border border-border bg-white px-3.5 py-3 text-sm
                           text-start text-text-primary shadow-sm transition
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">
                @error('email')
                    <p class="mt-2 text-xs font-medium text-brand-700">{{ $message }}</p>
                @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="address" class="mb-2 block text-sm font-semibold text-text-secondary">
                    {{ __('العنوان') }}
                </label>
                <textarea id="address" name="address" rows="3" maxlength="2000"
                    class="block w-full resize-y rounded-lg border border-border bg-white px-3.5 py-3 text-sm
                           text-text-primary shadow-sm transition
                           focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none">{{ old('address', $student->address) }}</textarea>
                @error('address')
                    <p class="mt-2 text-xs font-medium text-brand-700">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="min-w-0">
        <legend class="mb-4 w-full border-b border-border/70 pb-3 text-base font-bold text-text-primary">
            {{ __('الصورة الشخصية') }}
        </legend>

        <div class="flex flex-col items-start gap-4 rounded-xl border border-dashed border-brand-300 bg-brand-50/40 p-4 sm:flex-row sm:items-center">
            <div class="shrink-0">
                @if ($student->exists && $student->profile_photo_path)
                    <img id="profile_photo_preview"
                        src="{{ route('admin.students.photo', $student) }}"
                        alt="{{ __('معاينة الصورة الشخصية') }}"
                        class="h-24 w-24 rounded-xl object-cover ring-2 ring-brand-200">
                @else
                    <div id="profile_photo_preview"
                        role="img"
                        aria-label="{{ __('لا توجد صورة شخصية محددة') }}"
                        class="flex h-24 w-24 items-center justify-center rounded-xl border border-border bg-white text-center text-xs font-medium leading-5 text-text-muted">
                        {{ __('لا توجد صورة') }}
                    </div>
                @endif
            </div>

            <div class="min-w-0">
                <input id="profile_photo" name="profile_photo" type="file"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="peer sr-only"
                    onchange="previewProfilePhoto(this)">
                <label id="profile_photo_label" for="profile_photo"
                    class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-lg bg-brand-800 px-4 py-2.5
                           text-sm font-semibold text-white shadow-brand transition
                           hover:bg-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-600 peer-focus-visible:ring-offset-2
                           active:scale-[0.98]">
                    {{ ($student->exists && $student->profile_photo_path) ? __('استبدال الصورة') : __('اختيار صورة') }}
                </label>
                <p id="profile_photo_status" class="mt-2 max-w-full break-words text-xs text-text-muted" aria-live="polite">
                    {{ __('JPG أو PNG أو WebP') }}
                </p>
            </div>
        </div>
        @error('profile_photo')
            <p class="mt-2 text-xs font-medium text-brand-700">{{ $message }}</p>
        @enderror
    </fieldset>

    <div class="flex justify-start border-t border-border/70 pt-5">
        <button type="submit"
            class="w-full rounded-lg bg-brand-800 px-5 py-3 text-sm font-semibold text-white shadow-brand
                   transition hover:bg-brand-700 focus-visible:ring-2 focus-visible:ring-brand-600
                   focus-visible:ring-offset-2 active:scale-[0.98] sm:w-auto">
            {{ $student->exists ? __('حفظ التغييرات') : __('إضافة مخدوم') }}
        </button>
    </div>

    <script>
        function previewProfilePhoto(input) {
            const preview = document.getElementById('profile_photo_preview');
            const status = document.getElementById('profile_photo_status');
            if (!input.files || !input.files[0]) {
                return;
            }

            const file = input.files[0];
            status.textContent = file.name;
            document.getElementById('profile_photo_label').textContent = @json(__('استبدال الصورة'));

            const image = preview.tagName === 'IMG'
                ? preview
                : document.createElement('img');

            if (window.profilePhotoPreviewUrl) {
                URL.revokeObjectURL(window.profilePhotoPreviewUrl);
            }
            window.profilePhotoPreviewUrl = URL.createObjectURL(file);
            image.src = window.profilePhotoPreviewUrl;
            image.alt = @json(__('معاينة الصورة الشخصية'));
            image.className = 'h-24 w-24 rounded-xl object-cover ring-2 ring-brand-200';
            image.id = 'profile_photo_preview';

            if (preview.tagName !== 'IMG') {
                preview.replaceWith(image);
            }
        }
    </script>
</form>
