<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Api\GoogleAuthController;

Route::get('/', function () {
    return response()->file(public_path('index.html'));
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'createLogin'])->name('login');
    Route::get('/admin/login', [AuthController::class, 'createAdminLogin'])->name('admin.login');
    Route::post('/login', [AuthController::class, 'storeLogin'])
        ->middleware('throttle:5,1')
        ->name('login.store');
    Route::get('/register', [AuthController::class, 'createRegistration'])->name('register');
    Route::post('/register', [AuthController::class, 'storeRegistration'])
        ->middleware('throttle:5,1')
        ->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'createForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetLink'])
        ->middleware('password-reset.throttle')
        ->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'createResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::get('/api/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
Route::get('/api/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

Route::middleware(['auth', 'account.active', 'auth.session'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('candidate')->name('candidate.')->middleware('role:candidate')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'candidate'])->name('dashboard');
    });

    Route::prefix('employer')->name('employer.')->middleware('role:employer')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'employer'])->name('dashboard');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
    });
});
