<?php

use App\Http\Controllers\Admin\BookingManageController;
use App\Http\Controllers\Admin\CancellationRequestController;
use App\Http\Controllers\Admin\CounterTicketController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RouteManageController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\TripManageController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VehicleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin,staff'])->prefix('admin')->name('admin.')->group(function () {
    // 1. Tổng quan điều hành & doanh thu: Chỉ Admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    });

    // 2. Quản lý vé đặt & bán vé tại quầy (Admin, Staff)
    Route::get('/bookings', [BookingManageController::class, 'index'])->name('bookings');
    Route::post('/bookings/counter', [BookingManageController::class, 'storeCounterBooking'])->name('bookings.counter');
    Route::post('/bookings/{id}/status', [BookingManageController::class, 'updateStatus'])->name('bookings.status');

    // 2.1 Bán vé tại quầy POS
    Route::get('/ban-ve-quay', [CounterTicketController::class, 'index'])->name('counter.index');
    Route::post('/ban-ve-quay', [CounterTicketController::class, 'store'])->name('counter.store');

    // 2.2 Quản lý vé xe
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{id}/print', [TicketController::class, 'print'])->name('tickets.print');
    Route::post('/tickets/{id}/record-print', [TicketController::class, 'recordPrint'])->name('tickets.recordPrint');
    Route::post('/tickets/{id}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
    Route::patch('/tickets/{id}/passenger', [TicketController::class, 'updatePassenger'])->name('tickets.passenger.update');

    // 2.3 Quản lý yêu cầu hủy đơn (Chỉ Admin)
    Route::middleware('role:admin')->group(function () {
        Route::get('/cancellation-requests', [CancellationRequestController::class, 'index'])->name('cancellation_requests.index');
        Route::post('/cancellation-requests/{id}/approve', [CancellationRequestController::class, 'approve'])->name('cancellation_requests.approve');
        Route::post('/cancellation-requests/{id}/reject', [CancellationRequestController::class, 'reject'])->name('cancellation_requests.reject');
    });

    // 3. Lịch trình chuyến xe
    Route::get('/trips', [TripManageController::class, 'index'])->name('trips');
    Route::get('/trips/group-days', [TripManageController::class, 'groupDays'])->name('trips.groupDays');
    Route::get('/trips/check-vehicles', [TripManageController::class, 'checkAvailableVehicles'])->name('trips.checkVehicles');
    Route::middleware('role:admin')->group(function () {
        Route::post('/trips', [TripManageController::class, 'store'])->name('trips.store');
        Route::post('/trips/bulk-action', [TripManageController::class, 'bulkAction'])->name('trips.bulkAction');
        Route::match(['put', 'post'], '/trips/{id}', [TripManageController::class, 'update'])->name('trips.update');
        Route::delete('/trips/{id}', [TripManageController::class, 'destroy'])->name('trips.destroy');
    });

    // 4. Quản lý phương tiện & sơ đồ ghế mẫu
    Route::get('/operators', [VehicleController::class, 'index'])->name('operators');
    Route::middleware('role:admin')->group(function () {
        Route::post('/operators', [VehicleController::class, 'store'])->name('operators.store');
        Route::match(['put', 'post'], '/operators/{id}', [VehicleController::class, 'update'])->name('operators.update');
        Route::delete('/operators/{id}', [VehicleController::class, 'destroy'])->name('operators.destroy');
        Route::post('/operators/{id}/seat-template', [VehicleController::class, 'updateSeatTemplate'])->name('operators.seat-template');
    });

    // 5. Quản lý tuyến đường
    Route::get('/routes', [RouteManageController::class, 'index'])->name('routes');
    Route::middleware('role:admin')->group(function () {
        Route::post('/routes', [RouteManageController::class, 'store'])->name('routes.store');
        Route::match(['put', 'post'], '/routes/{id}', [RouteManageController::class, 'update'])->name('routes.update');
        Route::delete('/routes/{id}', [RouteManageController::class, 'destroy'])->name('routes.destroy');
    });

    // 6. Quản lý tài khoản người dùng (Chỉ Admin)
    Route::middleware('role:admin')->group(function () {
        Route::get('/employees', [UserController::class, 'index'])->name('employees');
        Route::post('/employees/staff', [UserController::class, 'storeStaff'])->name('employees.store-staff');
        Route::match(['put', 'post'], '/employees/{id}', [UserController::class, 'update'])->name('employees.update');
        Route::post('/employees/{id}/toggle-active', [UserController::class, 'toggleActive'])->name('employees.toggle-active');
        Route::delete('/employees/{id}', [UserController::class, 'destroy'])->name('employees.destroy');
        Route::post('/employees/{id}/reset-password', [UserController::class, 'resetPassword'])->name('employees.reset-password');
    });
});
