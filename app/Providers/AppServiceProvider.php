<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use App\Observers\AttendanceObserver;
use App\Observers\GradeObserver;
use App\Observers\ServiceObserver;
use App\Observers\StudentObserver;
use App\Observers\UserObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Student::observe(StudentObserver::class);
        Attendance::observe(AttendanceObserver::class);
        Grade::observe(GradeObserver::class);
        Service::observe(ServiceObserver::class);
        User::observe(UserObserver::class);
    }
}
