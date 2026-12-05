<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerEmailIsVerified
{
    /**
     * Yêu cầu tài khoản khách hàng (customer) phải đang hoạt động và đã xác minh email trước khi đặt vé.
     * Tài khoản nội bộ (admin, staff) được miễn kiểm tra xác minh email.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && (int) $user->status !== 1) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Tài khoản của bạn đã bị khóa hoặc ngừng hoạt động.');
        }

        if ($user && $user->isCustomer() && !empty($user->email) && !$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('warning', 'Vui lòng xác minh địa chỉ Email của bạn để tiếp tục sử dụng đầy đủ tính năng đặt vé.');
        }

        return $next($request);
    }
}
