<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminAuthController extends Controller
{
    /**
     * Hiển thị cổng đăng nhập Quản trị viên & Nhân viên.
     */
    public function showLoginForm()
    {
        if (Auth::check() && in_array(Auth::user()->role, ['admin', 'staff'], true)) {
            return $this->redirectInternal(Auth::user());
        }

        return view('auth.admin-login');
    }

    /**
     * Xử lý đăng nhập nội bộ bằng Username + Mật khẩu.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $throttleKey = 'admin_login|' . Str::lower($credentials['username']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'rate_limit' => ["Bạn đã thử đăng nhập sai quá nhiều lần. Vui lòng thử lại sau {$seconds} giây."],
            ]);
        }

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'username' => ['Tên đăng nhập hoặc mật khẩu không chính xác.'],
            ]);
        }

        $user = Auth::user();

        if (!in_array($user->role, ['admin', 'staff'], true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'username' => ['Tài khoản khách hàng vui lòng đăng nhập tại cổng Khách hàng.'],
            ]);
        }

        if ((int) $user->status !== 1) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'username' => ['Tài khoản này đã bị khóa. Vui lòng liên hệ quản trị hệ thống.'],
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return $this->redirectInternal($user)
            ->with('success', 'Đăng nhập thành công!');
    }

    protected function redirectInternal($user)
    {
        if ($user->role === 'admin') {
            return redirect()->intended(route('admin.dashboard'));
        }
        if ($user->role === 'staff') {
            return redirect()->intended(route('admin.counter.index'));
        }

        return redirect()->intended(route('home'));
    }
}
