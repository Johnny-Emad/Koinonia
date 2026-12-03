<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>لوحة التحكم - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-5 rounded-xl bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-2xl font-bold">{{ __('لوحة التحكم') }}</h1>
                <p class="mt-2 text-sm text-gray-600">
                    {{ __('مرحبًا، :name', ['name' => auth()->user()->name]) }}
                </p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="inline-flex items-center justify-center rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                    {{ __('تسجيل الخروج') }}
                </button>
            </form>
        </header>

        @if (auth()->user()->hasRole('Admin') && isset($adminDashboard))
            <section aria-labelledby="dashboard-totals" class="mt-6">
                <h2 id="dashboard-totals" class="sr-only">{{ __('الإحصاءات الرئيسية') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article class="rounded-xl border-s-4 border-indigo-500 bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-medium text-gray-600">{{ __('إجمالي المخدومين') }}</h3>
                        <p class="mt-3 text-3xl font-bold text-gray-900">{{ $adminDashboard['totalStudents'] }}</p>
                    </article>
                    <article class="rounded-xl border-s-4 border-blue-500 bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-medium text-gray-600">{{ __('مخدومو إعدادي') }}</h3>
                        <p class="mt-3 text-3xl font-bold text-gray-900">{{ $adminDashboard['preparatoryStudents'] }}</p>
                    </article>
                    <article class="rounded-xl border-s-4 border-purple-500 bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-medium text-gray-600">{{ __('مخدومو ثانوي') }}</h3>
                        <p class="mt-3 text-3xl font-bold text-gray-900">{{ $adminDashboard['secondaryStudents'] }}</p>
                    </article>
                    <article class="rounded-xl border-s-4 border-indigo-500 bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-medium text-gray-600">{{ __('إجمالي المخدومين') }}</h3>
                        <p class="mt-3 text-3xl font-bold text-gray-900">{{ $adminDashboard['totalStudents'] }}</p>
                    </article>
                    <article class="rounded-xl border-s-4 border-emerald-500 bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-medium text-gray-600">{{ __('إجمالي حسابات المستخدمين النشطة') }}</h3>
                        <p class="mt-3 text-3xl font-bold text-gray-900">{{ $adminDashboard['totalActiveAccounts'] }}</p>
                    </article>
                    <article class="rounded-xl border-s-4 border-amber-500 bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-medium text-gray-600">{{ __('إجمالي الخدام') }}</h3>
                        <p class="mt-3 text-3xl font-bold text-gray-900">{{ $adminDashboard['totalServants'] }}</p>
                        <p class="mt-2 text-sm text-gray-600">
                            {{ __('إعدادي: :preparatory، ثانوي: :secondary، الخدمتان: :both', [
                                'preparatory' => $adminDashboard['preparatoryServants'],
                                'secondary' => $adminDashboard['secondaryServants'],
                                'both' => $adminDashboard['dualServiceServants'],
                            ]) }}
                        </p>
                    </article>
                </div>
            </section>

            <section aria-labelledby="student-groups" class="mt-8">
                <h2 id="student-groups" class="text-xl font-bold">{{ __('توزيع المخدومين') }}</h2>
                <div class="mt-4 grid gap-5 lg:grid-cols-2">
                    <article class="rounded-xl bg-white p-5 shadow-sm">
                        <h3 class="text-lg font-semibold">{{ __('المخدومون حسب الخدمة') }}</h3>
                        <div class="mt-4 divide-y divide-gray-100">
                            @forelse ($adminDashboard['studentsByService'] as $service)
                                <div class="flex items-center justify-between gap-4 py-3">
                                    <span class="font-medium">{{ __($service['serviceName']) }}</span>
                                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-sm font-semibold text-indigo-700">
                                        {{ $service['studentCount'] }}
                                    </span>
                                </div>
                            @empty
                                <p class="py-6 text-center text-sm text-gray-600">{{ __('لا توجد بيانات خدمات لعرضها.') }}</p>
                            @endforelse
                        </div>
                    </article>

                    <article class="rounded-xl bg-white p-5 shadow-sm">
                        <h3 class="text-lg font-semibold">{{ __('المخدومون حسب الصف') }}</h3>
                        <div class="mt-4 divide-y divide-gray-100">
                            @forelse ($adminDashboard['studentsByGrade'] as $grade)
                                <div class="flex items-center justify-between gap-4 py-3">
                                    <div>
                                        <p class="font-medium">{{ $grade['gradeName'] }}</p>
                                        <p class="mt-1 text-xs text-gray-500">{{ $grade['serviceName'] }}</p>
                                    </div>
                                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-sm font-semibold text-indigo-700">
                                        {{ $grade['studentCount'] }}
                                    </span>
                                </div>
                            @empty
                                <p class="py-6 text-center text-sm text-gray-600">{{ __('لا توجد بيانات صفوف لعرضها.') }}</p>
                            @endforelse
                        </div>
                    </article>
                </div>
            </section>

            <section aria-labelledby="attendance-overview" class="mt-8">
                <h2 id="attendance-overview" class="text-xl font-bold">{{ __('ملخص الحضور') }}</h2>
                <div class="mt-4 grid gap-5 lg:grid-cols-2">
                    <article class="rounded-xl bg-white p-5 shadow-sm">
                        <h3 class="text-lg font-semibold">{{ __('حضور اليوم') }}</h3>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div class="rounded-lg bg-green-50 p-4">
                                <p class="text-sm font-medium text-green-800">{{ __('حاضر') }}</p>
                                <p class="mt-2 text-2xl font-bold text-green-900">
                                    {{ $adminDashboard['todayAttendance']['present'] }}
                                </p>
                            </div>
                            <div class="rounded-lg bg-red-50 p-4">
                                <p class="text-sm font-medium text-red-800">{{ __('غائب') }}</p>
                                <p class="mt-2 text-2xl font-bold text-red-900">
                                    {{ $adminDashboard['todayAttendance']['absent'] }}
                                </p>
                            </div>
                        </div>
                    </article>

                    <article class="rounded-xl bg-white p-5 shadow-sm">
                        <h3 class="text-lg font-semibold">{{ __('ملخص الحضور لآخر سبعة أيام') }}</h3>
                        <div class="mt-4 divide-y divide-gray-100">
                            @forelse ($adminDashboard['recentAttendanceSummary'] as $attendance)
                                <div class="grid grid-cols-3 items-center gap-3 py-3 text-sm">
                                    <time datetime="{{ $attendance['date'] }}" dir="ltr" class="text-start text-gray-600">
                                        {{ $attendance['date'] }}
                                    </time>
                                    <span class="{{ $attendance['status'] === 'present' ? 'text-green-700' : 'text-red-700' }}">
                                        {{ $attendance['status'] === 'present' ? __('حاضر') : __('غائب') }}
                                    </span>
                                    <span class="text-end font-semibold">{{ $attendance['count'] }}</span>
                                </div>
                            @empty
                                <p class="py-6 text-center text-sm text-gray-600">
                                    {{ __('لا توجد سجلات حضور خلال الأيام السبعة الماضية.') }}
                                </p>
                            @endforelse
                        </div>
                    </article>
                </div>
            </section>

            <section aria-labelledby="dashboard-links" class="mt-8">
                <h2 id="dashboard-links" class="text-xl font-bold">{{ __('روابط الإدارة السريعة') }}</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <a href="{{ route('admin.students.index') }}"
                        class="rounded-xl border border-gray-200 bg-white p-5 font-semibold text-indigo-700 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50">
                        {{ __('إدارة المخدومين') }}
                    </a>
                    <a href="{{ route('admin.attendance.index') }}"
                        class="rounded-xl border border-gray-200 bg-white p-5 font-semibold text-indigo-700 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50">
                        {{ __('إدارة الحضور') }}
                    </a>
                    <a href="{{ route('admin.users.index') }}"
                        class="rounded-xl border border-gray-200 bg-white p-5 font-semibold text-indigo-700 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50">
                        {{ __('إدارة الخدام') }}
                    </a>
                    <a href="{{ route('admin.services.index') }}"
                        class="rounded-xl border border-gray-200 bg-white p-5 font-semibold text-indigo-700 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50">
                        {{ __('إدارة الخدمات') }}
                    </a>
                    <a href="{{ route('admin.grades.index') }}"
                        class="rounded-xl border border-gray-200 bg-white p-5 font-semibold text-indigo-700 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50">
                        {{ __('إدارة الصفوف') }}
                    </a>
                </div>
            </section>
        @elseif (auth()->user()->hasRole('Servant') && isset($servantDashboard))
            <section aria-labelledby="servant-dashboard-totals" class="mt-6">
                <h2 id="servant-dashboard-totals" class="sr-only">{{ __('إحصاءات الخدمات المصرح بها') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <article class="rounded-xl border-s-4 border-indigo-500 bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-medium text-gray-600">{{ __('إجمالي المخدومين في خدماتك') }}</h3>
                        <p class="mt-3 text-3xl font-bold text-gray-900">{{ $servantDashboard['totalStudents'] }}</p>
                    </article>
                    <article class="rounded-xl bg-white p-5 shadow-sm">
                        <h3 class="text-lg font-semibold">{{ __('المخدومون حسب الخدمة المصرح بها') }}</h3>
                        <div class="mt-3 divide-y divide-gray-100">
                            @forelse ($servantDashboard['studentsByService'] as $service)
                                <div class="flex items-center justify-between gap-4 py-2">
                                    <span>{{ __($service['serviceName']) }}</span>
                                    <span class="font-semibold">{{ $service['studentCount'] }}</span>
                                </div>
                            @empty
                                <p class="py-4 text-sm text-gray-600">{{ __('لا توجد بيانات لعرضها.') }}</p>
                            @endforelse
                        </div>
                    </article>
                </div>
            </section>

            <section aria-labelledby="servant-attendance-overview" class="mt-8">
                <h2 id="servant-attendance-overview" class="text-xl font-bold">{{ __('ملخص الحضور لخدماتك') }}</h2>
                <div class="mt-4 grid gap-5 lg:grid-cols-2">
                    <article class="rounded-xl bg-white p-5 shadow-sm">
                        <h3 class="text-lg font-semibold">{{ __('حضور اليوم') }}</h3>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div class="rounded-lg bg-green-50 p-4">
                                <p class="text-sm font-medium text-green-800">{{ __('حاضر') }}</p>
                                <p class="mt-2 text-2xl font-bold text-green-900">
                                    {{ $servantDashboard['todayAttendance']['present'] }}
                                </p>
                            </div>
                            <div class="rounded-lg bg-red-50 p-4">
                                <p class="text-sm font-medium text-red-800">{{ __('غائب') }}</p>
                                <p class="mt-2 text-2xl font-bold text-red-900">
                                    {{ $servantDashboard['todayAttendance']['absent'] }}
                                </p>
                            </div>
                        </div>
                    </article>
                    <article class="rounded-xl bg-white p-5 shadow-sm">
                        <h3 class="text-lg font-semibold">{{ __('ملخص الحضور لآخر سبعة أيام') }}</h3>
                        <div class="mt-4 divide-y divide-gray-100">
                            @forelse ($servantDashboard['recentAttendanceSummary'] as $attendance)
                                <div class="grid grid-cols-3 items-center gap-3 py-3 text-sm">
                                    <time datetime="{{ $attendance['date'] }}" dir="ltr" class="text-start text-gray-600">
                                        {{ $attendance['date'] }}
                                    </time>
                                    <span class="{{ $attendance['status'] === 'present' ? 'text-green-700' : 'text-red-700' }}">
                                        {{ $attendance['status'] === 'present' ? __('حاضر') : __('غائب') }}
                                    </span>
                                    <span class="text-end font-semibold">{{ $attendance['count'] }}</span>
                                </div>
                            @empty
                                <p class="py-6 text-center text-sm text-gray-600">
                                    {{ __('لا توجد سجلات حضور خلال الأيام السبعة الماضية.') }}
                                </p>
                            @endforelse
                        </div>
                    </article>
                </div>
            </section>

            <section aria-label="{{ __('روابط إدارة الخدمات المصرح بها') }}" class="mt-8 grid gap-3 sm:grid-cols-2">
                <a href="{{ route('admin.students.index') }}"
                    class="rounded-xl border border-gray-200 bg-white p-5 font-semibold text-indigo-700 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50">
                    {{ __('إدارة المخدومين') }}
                </a>
                <a href="{{ route('admin.attendance.index') }}"
                    class="rounded-xl border border-gray-200 bg-white p-5 font-semibold text-indigo-700 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50">
                    {{ __('إدارة الحضور') }}
                </a>
            </section>
        @else
            <section class="mt-8 rounded-xl bg-white p-6 shadow-sm sm:p-8">
                <h2 class="text-xl font-bold">{{ __('مرحبًا بك') }}</h2>
                <p class="mt-3 text-gray-600">{{ __('نتمنى لك يومًا موفقًا.') }}</p>
            </section>
        @endif
    </main>
</body>
</html>
