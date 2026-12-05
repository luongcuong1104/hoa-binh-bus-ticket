<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    /**
     * Hiển thị trang đăng nhập khách hàng.
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.login');
    }

    /**
     * Xử lý đăng nhập khách hàng bằng Email hoặc Số điện thoại.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Vui lòng nhập email hoặc số điện thoại của bạn.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $loginInput = trim($validated['login']);
        $throttleKey = 'customer_login|' . Str::lower($loginInput) . '|' . $request->ip();
        $this->ensureIsNotRateLimited($throttleKey);

        $fieldType = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $credentials = [
            $fieldType => $loginInput,
            'password' => $validated['password'],
        ];

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'login' => ['Thông tin đăng nhập hoặc mật khẩu không chính xác.'],
            ]);
        }

        $user = Auth::user();

        if ((int) $user->status !== 1) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'login' => ['Tài khoản của bạn đã bị khóa hoặc ngừng hoạt động. Vui lòng liên hệ Bến xe.'],
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        // Nếu là khách hàng có email nhưng chưa xác minh -> đưa thẳng tới trang xác minh
        if ($user->isCustomer() && !empty($user->email) && !$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('warning', 'Vui lòng xác minh Email!');
        }

        return $this->redirectBasedOnRole($user)
            ->with('success', 'Đăng nhập thành công!');
    }

    /**
     * Hiển thị trang đăng ký tài khoản khách hàng.
     */
    public function showRegisterForm()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.register');
    }

    /**
     * Xử lý khách hàng đăng ký mới & gửi mã xác minh Email.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:15', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:4'],
        ], [
            'full_name.required' => 'Vui lòng nhập họ và tên của bạn.',
            'full_name.max' => 'Họ và tên không được quá 100 ký tự.',
            'email.required' => 'Vui lòng nhập địa chỉ Email để xác minh tài khoản.',
            'email.email' => 'Địa chỉ Email không đúng định dạng.',
            'email.unique' => 'Địa chỉ Email này đã được sử dụng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'phone.max' => 'Số điện thoại không hợp lệ.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 4 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
        ]);

        $user = new User([
            'username' => null,
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->forceFill([
            'email_verified_at' => null,
            'role' => 'customer',
            'status' => 1,
        ])->save();

        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            Log::warning('Không thể gửi email xác minh ngay lúc đăng ký: ' . $e->getMessage());
            // Đảm bảo vẫn sinh mã OTP trong DB để người dùng có thể xác minh/gửi lại
            if (empty($user->email_verification_code)) {
                $user->generateEmailVerificationCode();
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')
            ->with('status', 'verification-link-sent')
            ->with('success', 'Tạo tài khoản thành công!');
    }

    /**
     * Đăng xuất khỏi hệ thống.
     */
    public function logout(Request $request)
    {
        $redirectTo = route('login');

        if (Auth::check() && Auth::user()->isInternal()) {
            $redirectTo = route('admin.login');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($redirectTo);
    }

    protected function ensureIsNotRateLimited(string $throttleKey, int $maxAttempts = 5): void
    {
        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'rate_limit' => ["Bạn đã thử đăng nhập sai quá {$maxAttempts} lần. Vui lòng thử lại sau {$seconds} giây."],
            ]);
        }
    }

    public function redirectBasedOnRole($user)
    {
        if ($user->role === 'admin') {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($user->role === 'staff') {
            return redirect()->intended(route('admin.bookings'));
        }

        return redirect()->intended(route('home'));
    }
}
