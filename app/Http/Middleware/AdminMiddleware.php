<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Cho phép tài khoản nội bộ (admin hoặc staff) có status = 1 truy cập.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')->with('error', 'Vui lòng đăng nhập quyền quản trị.');
        }

        $user = Auth::user();

        if (!in_array($user->role, ['admin', 'staff'], true)) {
            abort(403, 'Bạn không có quyền truy cập trang quản trị Bến xe.');
        }

        if ((int) $user->status !== 1) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('admin.login')
                ->with('error', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị hệ thống.');
        }

        session(['active_workspace' => 'admin']);

        return $next($request);
    }
}
