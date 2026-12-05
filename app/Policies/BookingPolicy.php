<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /**
     * Xem chi tiết vé:
     * - Admin: xem tất cả
     * - Nhà xe (manager & staff): chỉ xem vé chuyến xe thuộc nhà xe mình
     * - Khách hàng: chỉ xem vé của chính mình
     */
    public function view(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isBusCompany()) {
            return $booking->trip && $booking->trip->bus_operator_id === $user->bus_company_id;
        }

        return $booking->user_id === $user->id;
    }

    /**
     * Cập nhật trạng thái vé:
     * - Admin: tất cả
     * - Quản lý / Nhân viên: vé thuộc nhà xe mình
     */
    public function updateStatus(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isBusCompany()) {
            return $booking->trip && $booking->trip->bus_operator_id === $user->bus_company_id;
        }

        return false;
    }

    /**
     * Hủy vé:
     * - Admin: có thể hủy
     * - Khách hàng: chỉ hủy vé của chính mình nếu vé chưa thanh toán hoặc theo chính sách
     */
    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $booking->user_id === $user->id;
    }
}

