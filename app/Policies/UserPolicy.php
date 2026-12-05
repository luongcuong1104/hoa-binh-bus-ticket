<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Kiểm tra quyền xem danh sách nhân viên.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isCompanyManager();
    }

    /**
     * Chỉ Admin mới được tạo tài khoản Quản lý nhà xe (manager).
     */
    public function createManager(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Admin hoặc Quản lý nhà xe mới được tạo Nhân viên bán vé (ticket_staff).
     */
    public function createStaff(User $user): bool
    {
        return $user->isAdmin() || ($user->isCompanyManager() && !empty($user->bus_company_id));
    }

    /**
     * Kiểm tra quyền khóa / mở khóa tài khoản.
     */
    public function toggleActive(User $actor, User $target): bool
    {
        // Không được phép tự khóa chính mình
        if ($actor->id === $target->id) {
            return false;
        }

        // Admin có quyền khóa/mở bất kỳ tài khoản nào (trừ chính mình)
        if ($actor->isAdmin()) {
            return true;
        }

        // Quản lý nhà xe chỉ được khóa/mở nhân viên bán vé cùng nhà xe của mình
        if ($actor->isCompanyManager()) {
            return $target->isTicketStaff() && $target->bus_company_id === $actor->bus_company_id;
        }

        return false;
    }

    /**
     * Kiểm tra quyền đặt lại mật khẩu cho tài khoản nhân viên.
     */
    public function resetPassword(User $actor, User $target): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if ($actor->isCompanyManager()) {
            return $target->bus_company_id === $actor->bus_company_id && !$target->isAdmin();
        }

        return false;
    }
}

