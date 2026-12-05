<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Kiểm tra người dùng đã đăng nhập, tài khoản còn hoạt động (status=1)
     * và role có nằm trong danh sách các role cho phép (admin, staff, customer).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để tiếp tục.');
        }

        $user = Auth::user();

        // Kiểm tra trạng thái tài khoản
        if ((int) $user->status !== 1) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')
                ->with('error', 'Tài khoản của bạn đã bị khóa hoặc ngừng hoạt động.');
        }

        // Kiểm tra vai trò
        if (!empty($roles)) {
            $allowedRoles = [];
            foreach ($roles as $roleItem) {
                foreach (explode(',', $roleItem) as $r) {
                    $r = trim($r);
                    if ($r !== '') {
                        $allowedRoles[] = $r;
                    }
                }
            }

            if (!in_array($user->role, $allowedRoles, true)) {
                abort(403, 'Bạn không có quyền truy cập chức năng này.');
            }
        }

        return $next($request);
    }
}
