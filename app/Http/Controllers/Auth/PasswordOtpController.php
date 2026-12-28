<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\SecurityOtpNotification;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PasswordOtpController extends Controller
{
    /**
     * Hiển thị form nhập Email để lấy mã OTP đặt lại mật khẩu.
     */
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Sinh và gửi mã OTP 6 chữ số về Email khách hàng.
     */
    public function sendOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:100'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ Email đã đăng ký.',
            'email.email' => 'Địa chỉ Email không đúng định dạng.',
        ]);

        $user = User::where('email', $validated['email'])
            ->where('role', 'customer')
            ->first();

        if (!$user) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Không tìm thấy tài khoản khách hàng sử dụng Email này.']);
        }

        if ((int) $user->status !== 1) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Tài khoản này đang bị khóa. Vui lòng liên hệ nhà xe.']);
        }

        $otpCode = $user->generateEmailVerificationCode();

        try {
            $user->notify(new SecurityOtpNotification($otpCode, 'reset_password'));
        } catch (\Throwable $e) {
            Log::warning('Không thể gửi email OTP quên mật khẩu: ' . $e->getMessage());
        }

        session()->forget(['password_reset_verified_email', 'password_reset_verified_at']);
        session(['password_reset_email' => $user->email]);

        return redirect()->route('password.verify')
            ->with('status', 'otp-sent')
            ->with('success', 'Mã OTP 6 chữ số đã được gửi tới Email của bạn.');
    }

    /**
     * Bước 1: Hiển thị form nhập mã OTP 6 chữ số để xác thực.
     */
    public function showVerifyOtpForm(Request $request): View|RedirectResponse
    {
        $email = old('email', $request->query('email', session('password_reset_email')));
        if (empty($email)) {
            return redirect()->route('password.request');
        }

        return view('auth.verify-reset-otp', compact('email'));
    }

    /**
     * Bước 1 (Submit): Kiểm tra mã OTP 6 chữ số; hợp lệ thì mở khóa sang form đổi mật khẩu.
     */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email'],
            'otp' => ['required', 'digits:6'],
        ], [
            'email.required' => 'Thiếu thông tin Email tài khoản.',
            'otp.required' => 'Vui lòng nhập đủ 6 chữ số mã OTP.',
            'otp.digits' => 'Mã OTP phải gồm đúng 6 chữ số.',
        ]);

        $sessionEmail = (string) session('password_reset_email');
        if ($sessionEmail !== '' && $sessionEmail !== $validated['email']) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Phiên đặt lại mật khẩu không hợp lệ. Vui lòng thử lại.']);
        }

        $user = User::where('email', $validated['email'])
            ->where('role', 'customer')
            ->first();

        if (!$user || empty($user->email_verification_code) || !hash_equals((string) $user->email_verification_code, (string) $validated['otp'])) {
            return back()
                ->withInput(['email' => $validated['email']])
                ->withErrors(['otp' => 'Mã OTP không chính xác. Vui lòng kiểm tra lại hộp thư.']);
        }

        if ($user->email_verification_expires_at && Carbon::now()->greaterThan($user->email_verification_expires_at)) {
            return back()
                ->withInput(['email' => $validated['email']])
                ->withErrors(['otp' => 'Mã OTP đã hết hạn (quá 3 phút). Vui lòng nhấn "Gửi lại mã OTP mới".']);
        }

        $user->forceFill([
            'email_verification_code' => null,
            'email_verification_expires_at' => null,
        ])->save();

        session([
            'password_reset_email' => $user->email,
            'password_reset_verified_email' => $user->email,
            'password_reset_verified_at' => Carbon::now()->timestamp,
        ]);

        return redirect()->route('password.reset')
            ->with('status', 'otp-verified');
    }

    /**
     * Gửi lại mã OTP đặt lại mật khẩu.
     */
    public function resendOtp(Request $request): RedirectResponse
    {
        $email = (string) ($request->input('email') ?: session('password_reset_email'));
        if ($email === '') {
            return redirect()->route('password.request');
        }

        $user = User::where('email', $email)->where('role', 'customer')->first();
        if (!$user) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Không tìm thấy tài khoản khách hàng tương ứng.']);
        }

        $otpCode = $user->generateEmailVerificationCode();
        try {
            $user->notify(new SecurityOtpNotification($otpCode, 'reset_password'));
        } catch (\Throwable $e) {
            Log::warning('Không thể gửi lại email OTP quên mật khẩu: ' . $e->getMessage());
        }

        session()->forget(['password_reset_verified_email', 'password_reset_verified_at']);
        session(['password_reset_email' => $user->email]);

        return redirect()->route('password.verify')->with('status', 'otp-sent');
    }

    /**
     * Bước 2: Hiển thị form đặt mật khẩu mới (chỉ cho vào sau khi đã xác thực OTP).
     */
    public function showResetForm(): View|RedirectResponse
    {
        $verifiedEmail = $this->getValidVerifiedResetEmail();
        if (!$verifiedEmail) {
            $pendingEmail = session('password_reset_email');
            if ($pendingEmail) {
                return redirect()->route('password.verify')
                    ->withErrors(['otp' => 'Vui lòng xác thực mã OTP trước khi đổi mật khẩu.']);
            }

            return redirect()->route('password.request');
        }

        return view('auth.reset-password', ['email' => $verifiedEmail]);
    }

    /**
     * Bước 2 (Submit): Lưu mật khẩu mới sau khi đã xác thực OTP.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $verifiedEmail = $this->getValidVerifiedResetEmail();
        if (!$verifiedEmail) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Phiên xác thực đã hết hạn. Vui lòng thực hiện lại.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:4', 'confirmed'],
        ], [
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 4 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        $user = User::where('email', $verifiedEmail)
            ->where('role', 'customer')
            ->first();

        if (!$user) {
            session()->forget(['password_reset_email', 'password_reset_verified_email', 'password_reset_verified_at']);

            return redirect()->route('password.request')
                ->withErrors(['email' => 'Không tìm thấy tài khoản khách hàng tương ứng.']);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'email_verification_code' => null,
            'email_verification_expires_at' => null,
        ])->save();

        session()->forget([
            'password_reset_email',
            'password_reset_verified_email',
            'password_reset_verified_at',
        ]);

        return redirect()->route('login')
            ->with('success', 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.');
    }

    /**
     * Trả về email đã xác thực OTP nếu phiên xác thực vẫn còn hiệu lực (tối đa 10 phút).
     */
    private function getValidVerifiedResetEmail(): ?string
    {
        $email = session('password_reset_verified_email');
        $verifiedAt = session('password_reset_verified_at');

        if (empty($email) || empty($verifiedAt)) {
            return null;
        }

        if (Carbon::now()->timestamp - (int) $verifiedAt > 600) {
            session()->forget(['password_reset_verified_email', 'password_reset_verified_at']);
            return null;
        }

        return (string) $email;
    }
}
