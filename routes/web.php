<?php

/*
|--------------------------------------------------------------------------
| Web Routes - Hệ thống Bán vé Xe khách Bến xe Hòa Bình
|--------------------------------------------------------------------------
| Các nhóm route được phân tách khoa học theo từng phân hệ:
| - auth.php:     Đăng nhập, Đăng ký, Xác minh Email OTP/Link, Đăng xuất
| - customer.php: Trang chủ, Tìm chuyến, Đặt vé, Vé cá nhân, Hồ sơ
| - admin.php:    Điều hành doanh thu, Bán vé quầy, Quản lý chuyến/xe/tuyến
*/

require __DIR__ . '/auth.php';
require __DIR__ . '/customer.php';
require __DIR__ . '/admin.php';
