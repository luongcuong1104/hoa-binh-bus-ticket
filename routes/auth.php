<?php

use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use Illuminate\Support\Facades\Route;

// 1. Cổng Khách hàng (Đăng nhập & Đăng ký)
Route::middleware('guest')->group(function () {
    Route::get('/login', [CustomerAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->name('login.submit');

    Route::get('/register', [CustomerAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [CustomerAuthController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register.submit');

    // 2. Cổng Quản trị viên & Nhân viên
    Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');

    Route::get('/nhaxe/login', [AdminAuthController::class, 'showLoginForm'])->name('nhaxe.login');
    Route::post('/nhaxe/login', [AdminAuthController::class, 'login'])->name('nhaxe.login.submit');
});

// 3. Xác minh Email (OTP 6 số & Link ký số)
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verifyLink'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('/email/verify-otp', [EmailVerificationController::class, 'verifyOtp'])
        ->middleware('throttle:10,1')
        ->name('verification.otp');

    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::post('/email/verify-quick', [EmailVerificationController::class, 'quickVerifyLocal'])
        ->name('verification.quick');

    Route::post('/email/change-register', [EmailVerificationController::class, 'changeEmailAndRegister'])
        ->name('verification.change_email');

    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');
});
