<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Hiển thị trang hồ sơ cá nhân.
     */
    public function edit(Request $request): View
    {
        return view('user.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Cập nhật thông tin cá nhân (nếu đổi email của khách hàng thì đặt lại xác minh email).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldEmail = $user->email;

        $user->fill($request->validated());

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
     * Đổi mật khẩu tài khoản.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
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

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return Redirect::route('profile.edit')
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
