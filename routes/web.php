<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\GradeController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::middleware(['auth', 'role:Admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('services', ServiceController::class)->except(['show', 'destroy']);
        Route::resource('grades', GradeController::class)->except(['show', 'destroy']);
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::resource('students', StudentController::class)->except(['destroy']);
        Route::resource('attendance', AttendanceController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])
            ->name('users.status');
        Route::get('students/{student}/photo', [StudentController::class, 'photo'])
            ->name('students.photo');
    });

require __DIR__.'/auth.php';
