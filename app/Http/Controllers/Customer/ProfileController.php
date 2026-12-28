<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Notifications\SecurityOtpNotification;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Hiển thị trang Tài khoản.
     */
    public function edit(Request $request): View
    {
        return view('user.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Hiển thị trang Đổi mật khẩu riêng biệt.
     */
    public function editPassword(Request $request): View
    {
        return view('user.profile.password', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Cập nhật thông tin cá nhân (khóa đổi Email nếu tài khoản đã xác minh Email).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldEmail = $user->email;
        $validated = $request->validated();

        if ($user->hasVerifiedEmail() && !empty($oldEmail) && isset($validated['email']) && strcasecmp(trim((string) $validated['email']), trim((string) $oldEmail)) !== 0) {
            return Redirect::route('profile.edit')
                ->withErrors(['email' => 'Email đã được xác minh nên không thể thay đổi để đảm bảo an toàn tài khoản.']);
        }

        if ($user->hasVerifiedEmail() && !empty($oldEmail)) {
            $validated['email'] = $oldEmail;
        }

        $user->fill($validated);

        if ($user->isCustomer() && $user->email !== $oldEmail) {
            $user->email_verified_at = null;
            $user->save();

            if (!empty($user->email)) {
                $user->sendEmailVerificationNotification();
            }

            return Redirect::route('verification.notice')
                ->with('info', 'Bạn vừa thay đổi địa chỉ Email. Vui lòng nhập mã xác minh đã gửi tới hộp thư mới.');
        }

        $user->save();

        return Redirect::route('profile.edit')
            ->with('status', 'profile-updated')
            ->with('success', 'Đã cập nhật thông tin hồ sơ thành công!');
    }

    /**
     * Gửi mã OTP 6 chữ số về Email để xác thực thao tác đổi mật khẩu.
     */
    public function sendPasswordOtp(Request $request): JsonResponse
    {
        $user = $request->user();

        if (empty($user->email)) {
            return response()->json([
                'ok' => false,
                'message' => 'Tài khoản chưa có địa chỉ Email. Vui lòng cập nhật Email ở mục Thông tin cá nhân trước.',
            ], 422);
        }

        $otpCode = $user->generateEmailVerificationCode();

        try {
            $user->notify(new SecurityOtpNotification($otpCode, 'change_password'));
        } catch (\Throwable $e) {
            Log::warning('Không thể gửi email OTP đổi mật khẩu: ' . $e->getMessage());
        }

        return response()->json([
            'ok' => true,
            'message' => "Đã gửi mã OTP 6 chữ số tới {$user->email}.",
        ]);
    }

    /**
     * Đổi mật khẩu tài khoản (Khách hàng bắt buộc OTP Email; Admin/Staff đổi trực tiếp bằng mật khẩu hiện tại).
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isInternal()) {
            $validated = $request->validateWithBag('updatePassword', [
                'current_password' => ['required', 'current_password'],
                'password' => ['required', 'string', 'min:4', 'confirmed'],
            ], [
                'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
                'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
                'password.required' => 'Vui lòng nhập mật khẩu mới.',
                'password.min' => 'Mật khẩu mới phải có ít nhất 4 ký tự.',
                'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
            ]);

            $user->forceFill([
                'password' => $validated['password'],
            ])->save();

            return Redirect::route('profile.password')
                ->with('status', 'password-updated')
                ->with('success', 'Mật khẩu đã được thay đổi thành công!');
        }

        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:4', 'confirmed'],
            'otp' => ['required', 'digits:6'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 4 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
            'otp.required' => 'Vui lòng nhập mã OTP xác thực Email.',
            'otp.digits' => 'Mã OTP phải gồm đúng 6 chữ số.',
        ]);

        if (empty($user->email_verification_code) || !hash_equals((string) $user->email_verification_code, (string) $validated['otp'])) {
            return back()->withErrors([
                'otp' => 'Mã OTP không chính xác. Vui lòng nhấn "Lấy mã OTP" và kiểm tra hộp thư.',
            ], 'updatePassword');
        }

        if ($user->email_verification_expires_at && Carbon::now()->greaterThan($user->email_verification_expires_at)) {
            return back()->withErrors([
                'otp' => 'Mã OTP đã hết hạn (quá 3 phút). Vui lòng lấy mã OTP mới.',
            ], 'updatePassword');
        }

        $user->forceFill([
            'password' => $validated['password'],
            'email_verification_code' => null,
            'email_verification_expires_at' => null,
        ])->save();

        return Redirect::route('profile.password')
            ->with('status', 'password-updated')
            ->with('success', 'Mật khẩu đã được thay đổi thành công!');
    }

    /**
     * Xóa vĩnh viễn tài khoản người dùng.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Vui lòng nhập mật khẩu xác nhận.',
            'password.current_password' => 'Mật khẩu xác nhận không chính xác.',
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('info', 'Tài khoản của bạn đã được xóa khỏi hệ thống.');
    }
}
