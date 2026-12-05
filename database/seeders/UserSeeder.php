<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Tạo tài khoản mẫu theo schema.sql:
     * - admin: username, full_name, phone, password, role='admin', status=1
     * - staff: username, full_name, phone, password, role='staff', status=1
     * - customer: full_name, email, phone, password, role='customer', status=1
     */
    public function run(): void
    {
        // 1. Quản trị viên Bến xe (Admin)
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'full_name' => 'Quản trị viên Bến xe Hòa Bình',
                'email' => 'admin@gmail.com',
                'phone' => '02183852046',
                'password' => Hash::make('1234'),
                'role' => 'admin',
                'status' => 1,
            ]
        );

        // 2. Nhân viên bán vé (Staff)
        User::updateOrCreate(
            ['username' => 'staff'],
            [
                'full_name' => 'Nhân viên Bán vé Bến xe',
                'email' => 'staff@gmail.com',
                'phone' => '0934444555',
                'password' => Hash::make('1234'),
                'role' => 'staff',
                'status' => 1,
            ]
        );

        // 3. Khách hàng mẫu (Customer)
        User::updateOrCreate(
            ['phone' => '0912345678'],
            [
                'username' => null,
                'full_name' => 'Trần Thị Thu Hà',
                'email' => 'khachhang@gmail.com',
                'password' => Hash::make('1234'),
                'role' => 'customer',
                'status' => 1,
            ]
        );
    }
}
