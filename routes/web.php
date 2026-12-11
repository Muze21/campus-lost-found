<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnonymousReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Anonymous Report Submission ONLY — Inventory is Staff-Only)
|--------------------------------------------------------------------------
*/

// Root '/' goes straight to the public Lost & Found submission form
Route::get('/', [AnonymousReportController::class, 'create'])->name('home');
Route::get('/anonymous/create', [AnonymousReportController::class, 'create'])->name('anonymous.create');
Route::post('/anonymous', [AnonymousReportController::class, 'store'])->name('anonymous.store');
Route::get('/report-submitted', [AnonymousReportController::class, 'submitted'])->name('anonymous.submitted');
Route::get('/anonymous/{report}/edit/{token}', [AnonymousReportController::class, 'edit'])->name('anonymous.edit');
Route::put('/anonymous/{report}/{token}', [AnonymousReportController::class, 'update'])->name('anonymous.update');

/*
|--------------------------------------------------------------------------
| Staff / Admin Authentication Routes (No Public Registration)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.store');
});

/*
|--------------------------------------------------------------------------
| Authenticated Staff / Admin Routes (Full Inventory, Contacts & Matching)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'admin'])->group(function () {
    // Redirect /dashboard directly to Admin Console
    Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))->name('dashboard');

    // Staff Account Settings
    Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::put('/change-password', [AuthController::class, 'changePassword'])->name('password.update');

    // Admin-Only Report Inventory & CRUD
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports.index');
    Route::get('/reports/new/create', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/reports/{report}/edit', [ReportController::class, 'edit'])->name('reports.edit');
    Route::put('/reports/{report}', [ReportController::class, 'update'])->name('reports.update');
    Route::post('/reports/{report}/resolve', [ReportController::class, 'markResolved'])->name('reports.resolve');
    Route::post('/reports/{report}/status', [ReportController::class, 'updateStatus'])->name('reports.status');
    Route::delete('/reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');

    // Admin Console
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
        Route::post('/reports/{report}/moderate', [AdminController::class, 'moderateReport'])->name('reports.moderate');
        Route::post('/reports/{report}/resolve', [AdminController::class, 'resolveDispute'])->name('reports.resolve');
        Route::get('/audit-logs', [AdminController::class, 'auditLogs'])->name('audit-logs');
    });
});
