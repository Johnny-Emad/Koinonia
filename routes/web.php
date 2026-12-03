<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\GradeController;
use App\Http\Controllers\Admin\ServantApplicationController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'role:Admin|Servant'])
    ->name('dashboard');

Route::middleware(['auth', 'role:Admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('students/deleted', [StudentController::class, 'deleted'])
            ->name('students.deleted');
        Route::get('students/{student}/delete', [StudentController::class, 'confirmDestroy'])
            ->name('students.confirm-destroy');
        Route::delete('students/{student}', [StudentController::class, 'destroy'])
            ->name('students.destroy');
        Route::post('students/{studentId}/undo', [StudentController::class, 'undo'])
            ->name('students.undo');
        Route::post('students/{studentId}/restore', [StudentController::class, 'restore'])
            ->name('students.restore');
    });

Route::middleware(['auth', 'role:Admin|Servant'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('students', StudentController::class)->except(['destroy']);
        Route::resource('attendance', AttendanceController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);
        Route::get('students/{student}/photo', [StudentController::class, 'photo'])
            ->name('students.photo');
    });

Route::middleware(['auth', 'role:Admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('services', ServiceController::class)->except(['show', 'destroy']);
        Route::resource('grades', GradeController::class)->except(['show', 'destroy']);
        Route::resource('users', UserController::class)->except(['show', 'destroy', 'create', 'store']);
        Route::get('applications', [ServantApplicationController::class, 'index'])
            ->name('applications.index');
        Route::patch('applications/{application}/approve', [ServantApplicationController::class, 'approve'])
            ->name('applications.approve');
        Route::patch('applications/{application}/reject', [ServantApplicationController::class, 'reject'])
            ->name('applications.reject');
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])
            ->name('users.status');
    });

require __DIR__.'/auth.php';
