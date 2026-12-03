@php $title = 'لوحة التحكم'; @endphp

<x-layouts.app :title="$title">

    @if (auth()->user()->hasRole('Admin') && isset($adminDashboard))

        {{-- ── Admin dashboard ──────────────────────────────── --}}
        <section aria-labelledby="dashboard-totals">
            <h2 id="dashboard-totals" class="sr-only">{{ __('الإحصاءات الرئيسية') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article class="rounded-xl border-s-4 border-brand-700 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-medium text-text-muted">{{ __('إجمالي المخدومين') }}</h3>
                    <p class="mt-3 text-3xl font-bold text-text-primary">{{ $adminDashboard['totalStudents'] }}</p>
                </article>
                <article class="rounded-xl border-s-4 border-steel-500 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-medium text-text-muted">{{ __('مخدومو إعدادي') }}</h3>
                    <p class="mt-3 text-3xl font-bold text-text-primary">{{ $adminDashboard['preparatoryStudents'] }}</p>
                </article>
                <article class="rounded-xl border-s-4 border-parchment-500 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-medium text-text-muted">{{ __('مخدومو ثانوي') }}</h3>
                    <p class="mt-3 text-3xl font-bold text-text-primary">{{ $adminDashboard['secondaryStudents'] }}</p>
                </article>
                <article class="rounded-xl border-s-4 border-green-500 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-medium text-text-muted">{{ __('إجمالي حسابات المستخدمين النشطة') }}</h3>
                    <p class="mt-3 text-3xl font-bold text-text-primary">{{ $adminDashboard['totalActiveAccounts'] }}</p>
                </article>
                <article class="rounded-xl border-s-4 border-amber-500 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-medium text-text-muted">{{ __('إجمالي الخدام') }}</h3>
                    <p class="mt-3 text-3xl font-bold text-text-primary">{{ $adminDashboard['totalServants'] }}</p>
                    <p class="mt-2 text-xs text-text-muted">
                        {{ __('إعدادي: :preparatory، ثانوي: :secondary، الخدمتان: :both', [
                            'preparatory' => $adminDashboard['preparatoryServants'],
                            'secondary'   => $adminDashboard['secondaryServants'],
                            'both'        => $adminDashboard['dualServiceServants'],
                        ]) }}
                    </p>
                </article>
            </div>
        </section>

        <section aria-labelledby="student-groups" class="mt-8">
            <h2 id="student-groups" class="text-lg font-bold text-text-primary">{{ __('توزيع المخدومين') }}</h2>
            <div class="mt-4 grid gap-5 lg:grid-cols-2">
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-text-primary">{{ __('المخدومون حسب الخدمة') }}</h3>
                    <div class="mt-4 divide-y divide-border">
                        @forelse ($adminDashboard['studentsByService'] as $service)
                            <div class="flex items-center justify-between gap-4 py-3">
                                <span class="font-medium text-text-secondary">{{ __($service['serviceName']) }}</span>
                                <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold text-brand-800">
                                    {{ $service['studentCount'] }}
                                </span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-sm text-text-muted">{{ __('لا توجد بيانات خدمات لعرضها.') }}</p>
                        @endforelse
                    </div>
                </article>

                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-text-primary">{{ __('المخدومون حسب الصف') }}</h3>
                    <div class="mt-4 divide-y divide-border">
                        @forelse ($adminDashboard['studentsByGrade'] as $grade)
                            <div class="flex items-center justify-between gap-4 py-3">
                                <div>
                                    <p class="font-medium text-text-secondary">{{ $grade['gradeName'] }}</p>
                                    <p class="mt-0.5 text-xs text-text-muted">{{ $grade['serviceName'] }}</p>
                                </div>
                                <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold text-brand-800">
                                    {{ $grade['studentCount'] }}
                                </span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-sm text-text-muted">{{ __('لا توجد بيانات صفوف لعرضها.') }}</p>
                        @endforelse
                    </div>
                </article>
            </div>
        </section>

        <section aria-labelledby="attendance-overview" class="mt-8">
            <h2 id="attendance-overview" class="text-lg font-bold text-text-primary">{{ __('ملخص الحضور') }}</h2>
            <div class="mt-4 grid gap-5 lg:grid-cols-2">
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-text-primary">{{ __('حضور الأسبوع الحالي') }}</h3>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-lg bg-green-50 p-4">
                            <p class="text-sm font-medium text-green-800">{{ __('حاضر') }}</p>
                            <p class="mt-2 text-2xl font-bold text-green-900">
                                {{ $adminDashboard['currentWeekAttendance']['present'] }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-red-50 p-4">
                            <p class="text-sm font-medium text-red-800">{{ __('غائب') }}</p>
                            <p class="mt-2 text-2xl font-bold text-red-900">
                                {{ $adminDashboard['currentWeekAttendance']['absent'] }}
                            </p>
                        </div>
                    </div>
                </article>

                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-text-primary">{{ __('ملخص الحضور الأسبوعي لآخر ستة أسابيع') }}</h3>
                    <div class="mt-4 divide-y divide-border">
                        @forelse ($adminDashboard['recentWeeklyAttendanceSummary'] as $attendance)
                            <div class="grid grid-cols-3 items-center gap-3 py-3 text-sm">
                                <time datetime="{{ $attendance['weekStart'] }}" dir="ltr" class="text-start text-text-muted">
                                    {{ $attendance['weekStart'] }} — {{ $attendance['weekEnd'] }}
                                </time>
                                <span class="{{ $attendance['status'] === 'present' ? 'text-green-700' : 'text-red-700' }}">
                                    {{ $attendance['status'] === 'present' ? __('حاضر') : __('غائب') }}
                                </span>
                                <span class="text-end font-semibold text-text-secondary">{{ $attendance['count'] }}</span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-sm text-text-muted">
                                {{ __('لا توجد سجلات حضور خلال الأسابيع الستة الماضية.') }}
                            </p>
                        @endforelse
                    </div>
                </article>
            </div>
        </section>

        <section aria-labelledby="dashboard-links" class="mt-8">
            <h2 id="dashboard-links" class="text-lg font-bold text-text-primary">{{ __('روابط الإدارة السريعة') }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <a href="{{ route('admin.students.index') }}"
                    class="rounded-xl border border-border bg-white p-5 font-semibold text-brand-700
                           shadow-sm transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                    {{ __('إدارة المخدومين') }}
                </a>
                <a href="{{ route('admin.attendance.index') }}"
                    class="rounded-xl border border-border bg-white p-5 font-semibold text-brand-700
                           shadow-sm transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                    {{ __('إدارة الحضور') }}
                </a>
                <a href="{{ route('admin.users.index') }}"
                    class="rounded-xl border border-border bg-white p-5 font-semibold text-brand-700
                           shadow-sm transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                    {{ __('إدارة الخدام') }}
                </a>
                <a href="{{ route('admin.services.index') }}"
                    class="rounded-xl border border-border bg-white p-5 font-semibold text-brand-700
                           shadow-sm transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                    {{ __('إدارة الخدمات') }}
                </a>
                <a href="{{ route('admin.grades.index') }}"
                    class="rounded-xl border border-border bg-white p-5 font-semibold text-brand-700
                           shadow-sm transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                    {{ __('إدارة الصفوف') }}
                </a>
            </div>
        </section>

    @elseif (auth()->user()->hasRole('Servant') && isset($servantDashboard))

        {{-- ── Servant dashboard ────────────────────────────── --}}
        <section aria-labelledby="servant-dashboard-totals">
            <h2 id="servant-dashboard-totals" class="sr-only">{{ __('إحصاءات الخدمات المصرح بها') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <article class="rounded-xl border-s-4 border-brand-700 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-medium text-text-muted">{{ __('إجمالي المخدومين في خدماتك') }}</h3>
                    <p class="mt-3 text-3xl font-bold text-text-primary">{{ $servantDashboard['totalStudents'] }}</p>
                </article>
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-text-primary">{{ __('المخدومون حسب الخدمة المصرح بها') }}</h3>
                    <div class="mt-3 divide-y divide-border">
                        @forelse ($servantDashboard['studentsByService'] as $service)
                            <div class="flex items-center justify-between gap-4 py-2">
                                <span class="text-text-secondary">{{ __($service['serviceName']) }}</span>
                                <span class="font-semibold text-text-primary">{{ $service['studentCount'] }}</span>
                            </div>
                        @empty
                            <p class="py-4 text-sm text-text-muted">{{ __('لا توجد بيانات لعرضها.') }}</p>
                        @endforelse
                    </div>
                </article>
            </div>
        </section>

        <section aria-labelledby="servant-attendance-overview" class="mt-8">
            <h2 id="servant-attendance-overview" class="text-lg font-bold text-text-primary">
                {{ __('ملخص الحضور لخدماتك') }}
            </h2>
            <div class="mt-4 grid gap-5 lg:grid-cols-2">
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-text-primary">{{ __('حضور الأسبوع الحالي') }}</h3>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-lg bg-green-50 p-4">
                            <p class="text-sm font-medium text-green-800">{{ __('حاضر') }}</p>
                            <p class="mt-2 text-2xl font-bold text-green-900">
                                {{ $servantDashboard['currentWeekAttendance']['present'] }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-red-50 p-4">
                            <p class="text-sm font-medium text-red-800">{{ __('غائب') }}</p>
                            <p class="mt-2 text-2xl font-bold text-red-900">
                                {{ $servantDashboard['currentWeekAttendance']['absent'] }}
                            </p>
                        </div>
                    </div>
                </article>
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-text-primary">{{ __('ملخص الحضور الأسبوعي لآخر ستة أسابيع') }}</h3>
                    <div class="mt-4 divide-y divide-border">
                        @forelse ($servantDashboard['recentWeeklyAttendanceSummary'] as $attendance)
                            <div class="grid grid-cols-3 items-center gap-3 py-3 text-sm">
                                <time datetime="{{ $attendance['weekStart'] }}" dir="ltr" class="text-start text-text-muted">
                                    {{ $attendance['weekStart'] }} — {{ $attendance['weekEnd'] }}
                                </time>
                                <span class="{{ $attendance['status'] === 'present' ? 'text-green-700' : 'text-red-700' }}">
                                    {{ $attendance['status'] === 'present' ? __('حاضر') : __('غائب') }}
                                </span>
                                <span class="text-end font-semibold text-text-secondary">{{ $attendance['count'] }}</span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-sm text-text-muted">
                                {{ __('لا توجد سجلات حضور خلال الأسابيع الستة الماضية.') }}
                            </p>
                        @endforelse
                    </div>
                </article>
            </div>
        </section>

        <section aria-label="{{ __('روابط إدارة الخدمات المصرح بها') }}" class="mt-8 grid gap-3 sm:grid-cols-2">
            <a href="{{ route('admin.students.index') }}"
                class="rounded-xl border border-border bg-white p-5 font-semibold text-brand-700
                       shadow-sm transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                {{ __('إدارة المخدومين') }}
            </a>
            <a href="{{ route('admin.attendance.index') }}"
                class="rounded-xl border border-border bg-white p-5 font-semibold text-brand-700
                       shadow-sm transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-900">
                {{ __('إدارة الحضور') }}
            </a>
        </section>

    @else
        <section class="rounded-xl bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-xl font-bold text-text-primary">{{ __('مرحبًا بك') }}</h2>
            <p class="mt-3 text-text-muted">{{ __('نتمنى لك يومًا موفقًا.') }}</p>
        </section>
    @endif

</x-layouts.app>
