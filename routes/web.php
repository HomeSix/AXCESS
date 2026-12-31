<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StandbyController;
use App\Models\Branch;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'show'])->name('login');
    Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login'])->middleware('throttle:5,1');

    Route::get('/auth/google', [App\Http\Controllers\Auth\GoogleController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [App\Http\Controllers\Auth\GoogleController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');
Route::post('/today/branch', [DashboardController::class, 'selectBranch'])->middleware('auth')->name('dashboard.branch');

Route::middleware(['auth'])->group(function () {
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
    Route::view('/help', 'help.index')->name('help');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/leave', [LeaveController::class, 'index'])->name('leave.index');
    Route::post('/leave', [LeaveController::class, 'store'])->name('leave.store');
    Route::patch('/leave/{leaveRequest}/cancel', [LeaveController::class, 'cancel'])->name('leave.cancel');
});

Route::middleware(['auth', 'role:admin,manager'])->group(function () {
    Route::patch('/leave/{leaveRequest}/approve', [LeaveController::class, 'approve'])->name('leave.approve');
    Route::patch('/leave/{leaveRequest}/reject', [LeaveController::class, 'reject'])->name('leave.reject');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
});

Route::middleware(['auth', 'role:admin,manager'])->group(function () {
    Route::get('/schedule/create', [ScheduleController::class, 'create'])->name('schedule.create');
    Route::post('/schedule', [ScheduleController::class, 'store'])->name('schedule.store');
    Route::get('/schedule/{shift}/edit', [ScheduleController::class, 'edit'])->name('schedule.edit');
    Route::put('/schedule/{shift}', [ScheduleController::class, 'update'])->name('schedule.update');
    Route::delete('/schedule/{shift}', [ScheduleController::class, 'destroy'])->name('schedule.destroy');
    Route::get('/schedule/{shift}/reassign', [ScheduleController::class, 'reassignForm'])->name('schedule.reassign');
    Route::post('/schedule/{shift}/reassign', [ScheduleController::class, 'reassign'])->name('schedule.reassign.store');
});

Route::middleware(['auth', 'role:admin,manager'])->group(function () {
    Route::get('/standby', [StandbyController::class, 'index'])->name('standby.index');
    Route::get('/standby/create', [StandbyController::class, 'create'])->name('standby.create');
    Route::post('/standby', [StandbyController::class, 'store'])->name('standby.store');
    Route::get('/standby/{standby}/edit', [StandbyController::class, 'edit'])->name('standby.edit');
    Route::put('/standby/{standby}', [StandbyController::class, 'update'])->name('standby.update');
    Route::delete('/standby/{standby}', [StandbyController::class, 'destroy'])->name('standby.destroy');
});

Route::middleware(['auth', 'role:admin,manager'])->group(function () {
    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
    Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/requirements', [SettingsController::class, 'updateRequirements'])->name('settings.requirements.update');
    Route::put('/settings/positions', [SettingsController::class, 'updatePositions'])->name('settings.positions.update');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/branches/create', [BranchController::class, 'create'])->name('branches.create');
    Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
    Route::get('/branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit');
    Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
});
