<?php

use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Customer\TripCatalogController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Trang chủ công khai
Route::get('/', [HomeController::class, 'index'])->name('home');

// Dashboard Redirect theo Role
Route::middleware('auth')->get('/dashboard', function () {
    $user = Auth::user();
    if ($user->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }
    if ($user->role === 'staff') {
        return redirect()->route('admin.counter.index');
    }

    return redirect()->route('booking.my-bookings');
})->name('dashboard');

// Phân hệ Khách hàng (yêu cầu đăng nhập & đã xác minh email nếu là customer)
Route::middleware(['auth', 'verified.customer'])->group(function () {
    // Tra cứu & chọn ghế
    Route::get('/tim-chuyen', [TripCatalogController::class, 'search'])->name('trips.search');
    Route::get('/chuyen-xe/{id}', [TripCatalogController::class, 'show'])->name('trips.show');

    // Luồng đặt vé & thanh toán
    Route::get('/dat-ve/xac-nhan', [BookingController::class, 'checkout'])->name('booking.checkout');
    Route::post('/dat-ve', [BookingController::class, 'store'])
        ->middleware('throttle:12,1')
        ->name('booking.store');
    Route::get('/dat-ve/thanh-toan/{code}', [BookingController::class, 'showPaymentGateway'])->name('booking.payment');
    Route::post('/dat-ve/thanh-toan/{code}', [BookingController::class, 'processPayment'])
        ->middleware('throttle:12,1')
        ->name('booking.payment.process');
    Route::get('/ve-xe/{code}', [BookingController::class, 'ticket'])->name('booking.ticket');

    // Quản lý vé cá nhân
    Route::middleware('role:customer,admin,staff')->group(function () {
        Route::get('/ve-cua-toi', [BookingController::class, 'myBookings'])->name('booking.my-bookings');
        Route::get('/ve-cua-toi-legacy', [BookingController::class, 'myBookings'])->name('booking.my');
        Route::post('/huy-ve/{id}', [BookingController::class, 'cancel'])->name('booking.cancel');
    });
});

// Hồ sơ cá nhân (cho phép truy cập kể cả khi đổi email đang chờ xác minh)
Route::middleware(['auth', 'role:customer,admin,staff'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
