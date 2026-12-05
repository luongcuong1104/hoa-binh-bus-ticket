<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class EmailVerificationController extends Controller
{
    /**
     * Hiển thị màn hình chờ xác minh Email (nhập mã OTP 6 số hoặc bấm link).
     */
    public function notice(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        // Nếu chưa có mã OTP hoặc đã hết hạn thì sinh sẵn mã mới
        if (empty($user->email_verification_code) || ($user->email_verification_expires_at && Carbon::now()->greaterThan($user->email_verification_expires_at))) {
            $user->generateEmailVerificationCode();
        }

        return view('auth.verify-email');
    }

    /**
     * Xác minh bằng đường dẫn ký số (Signed URL) từ Email.
     */
    public function verifyLink(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home')->with('info', 'Email của bạn đã được xác minh trước đó.');
        }

        if ($user->markEmailAsVerified()) {
            $user->forceFill([
                'email_verification_code' => null,
                'email_verification_expires_at' => null,
            ])->save();

            event(new Verified($user));
        }

        return redirect()->route('home')
            ->with('success', 'Xác minh Email thành công! Tài khoản của bạn đã được kích hoạt đầy đủ.');
    }

    /**
     * Xác minh bằng mã OTP 6 chữ số nhập trực tiếp trên giao diện web.
     */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Vui lòng nhập đủ 6 chữ số xác minh.',
            'otp.digits' => 'Mã xác minh phải gồm đúng 6 chữ số.',
        ]);

        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        if (empty($user->email_verification_code) || !hash_equals((string) $user->email_verification_code, (string) $request->otp)) {
            return back()->withErrors(['otp' => 'Mã xác minh không chính xác. Vui lòng kiểm tra lại hộp thư.']);
        }

        if ($user->email_verification_expires_at && Carbon::now()->greaterThan($user->email_verification_expires_at)) {
            return back()->withErrors(['otp' => 'Mã xác minh đã hết hạn (quá 10 phút). Vui lòng nhấn "Gửi lại mã mới".']);
        }

        if ($user->markEmailAsVerified()) {
            $user->forceFill([
                'email_verification_code' => null,
                'email_verification_expires_at' => null,
            ])->save();

            event(new Verified($user));
        }

        return redirect()->route('home')
            ->with('success', 'Xác minh Email thành công! Chào mừng bạn đến với Bến xe Khách Hòa Bình.');
    }

    /**
     * Gửi lại Email chứa mã OTP 6 số và đường dẫn xác thực.
     */
    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::warning('Lỗi gửi lại email xác minh: ' . $e->getMessage());
            $user->generateEmailVerificationCode();
        }

        return back()->with('status', 'verification-link-sent');
    }

    /**
     * Kích hoạt nhanh dành riêng cho môi trường local (demo/testing không có SMTP).
     */
    public function quickVerifyLocal(Request $request): RedirectResponse
    {
        abort_unless(app()->environment('local'), 403);

        $user = $request->user();

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            $user->forceFill([
                'email_verification_code' => null,
                'email_verification_expires_at' => null,
            ])->save();

            event(new Verified($user));
        }

        return redirect()->route('home')
            ->with('success', 'Đã kích hoạt xác minh Email nhanh (Chế độ Local Demo).');
    }

    /**
     * Hủy phiên chờ xác minh để khách hàng quay lại form Đăng ký nhập Email khác.
     */
    public function changeEmailAndRegister(Request $request): RedirectResponse
    {
        $user = $request->user();
        $fullName = $user?->full_name;
        $phone = $user?->phone;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user && !$user->hasVerifiedEmail() && $user->isCustomer() && !$user->bookings()->exists()) {
            $user->delete();
        }

        return redirect()->route('register')
            ->withInput([
                'full_name' => $fullName,
                'phone' => $phone,
            ])
            ->with('info', 'Vui lòng nhập lại Email mới để đăng ký!');
    }
}
