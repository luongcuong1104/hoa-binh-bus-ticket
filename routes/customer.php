<?php

use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Customer\TripCatalogController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Trang chủ công khai & Tra cứu chuyến xe
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tim-chuyen', [TripCatalogController::class, 'search'])->name('trips.search');
Route::get('/dat-ve-online', [TripCatalogController::class, 'onlineBooking'])->name('booking.online');
Route::get('/chuyen-xe/{id}', [TripCatalogController::class, 'show'])->name('trips.show');
Route::get('/ban-do/lo-trinh', [NotificationController::class, 'roadGeometry'])->name('map.roadGeometry');
Route::get('/vnpay-ipn', [BookingController::class, 'vnpayIpn'])->name('booking.vnpay.ipn');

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
    // Luồng đặt vé & thanh toán
    Route::get('/dat-ve/xac-nhan', [BookingController::class, 'checkout'])->name('booking.checkout');
    Route::post('/dat-ve', [BookingController::class, 'store'])
        ->middleware('throttle:12,1')
        ->name('booking.store');
    Route::get('/dat-ve/thanh-toan/{code}', [BookingController::class, 'showPaymentGateway'])->name('booking.payment');
    Route::post('/dat-ve/thanh-toan/{code}', [BookingController::class, 'processPayment'])
        ->middleware('throttle:12,1')
        ->name('booking.payment.process');
    Route::post('/dat-ve/vnpay/{code}', [BookingController::class, 'redirectToVnPay'])
        ->middleware('throttle:12,1')
        ->name('booking.vnpay.redirect');
    Route::get('/dat-ve/vnpay-return', [BookingController::class, 'vnpayReturn'])->name('booking.vnpay.return');
    Route::get('/ve-xe/{code}', [BookingController::class, 'ticket'])->name('booking.ticket');

    // Quản lý vé cá nhân
    Route::middleware('role:customer,admin,staff')->group(function () {
        Route::get('/ve-cua-toi/{code}/chinh-sua', [BookingController::class, 'editPassenger'])->name('booking.passenger.edit');
        Route::patch('/ve-cua-toi/{code}/chinh-sua', [BookingController::class, 'updatePassenger'])->name('booking.passenger.update');
        Route::get('/ve-cua-toi', [BookingController::class, 'myBookings'])->name('booking.my-bookings');
        Route::get('/ve-cua-toi-legacy', [BookingController::class, 'myBookings'])->name('booking.my');
        Route::post('/huy-ve/{id}', [BookingController::class, 'cancel'])->name('booking.cancel');
        Route::post('/ve-cua-toi/{code}/yeu-cau-huy', [BookingController::class, 'requestCancellation'])->name('booking.cancelRequest');
    });
});

// Hệ thống thông báo (dùng chung cho Customer, Staff & Admin)
Route::middleware(['auth', 'role:customer,admin,staff'])->group(function () {
    Route::get('/trang-chu', [HomeController::class, 'dashboard'])->name('customer.home');
    Route::get('/thong-bao', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/thong-bao/moi-nhat', [NotificationController::class, 'latest'])->name('notifications.latest');
    Route::post('/thong-bao/{id}/doc', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/thong-bao/doc-tat-ca', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
});

// Tài khoản & Đổi mật khẩu (cho phép truy cập kể cả khi đổi email đang chờ xác minh)
Route::middleware(['auth', 'role:customer,admin,staff'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password');
    Route::post('/profile/password/send-otp', [ProfileController::class, 'sendPasswordOtp'])
        ->middleware('throttle:6,1')
        ->name('password.send_otp');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
