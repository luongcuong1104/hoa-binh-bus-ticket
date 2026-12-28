<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * Danh sách tài khoản nội bộ (chỉ Admin và Staff, ẩn hoàn toàn tài khoản khách hàng).
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $role = $request->input('role');
        $status = $request->input('status');

        $query = User::withCount('bookings')->whereIn('role', ['admin', 'staff']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (in_array($role, ['admin', 'staff'], true)) {
            $query->where('role', $role);
        }

        if ($status !== null && $status !== '') {
            $query->where('status', (int)$status);
        }

        $users = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('admin.employees.index', compact('users', 'search', 'role', 'status'));
    }

    /**
     * Thêm tài khoản nhân viên bán vé mới (Bảng 1)
     */
    public function storeStaff(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'phone' => ['required', 'string', 'max:15', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['nullable', 'in:admin,staff'],
        ], [
            'full_name.required' => 'Vui lòng nhập họ và tên nhân viên.',
            'full_name.max' => 'Họ và tên không vượt quá 100 ký tự.',
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'username.alpha_dash' => 'Tên đăng nhập chỉ gồm chữ, số, dấu gạch ngang hoặc gạch dưới.',
            'username.unique' => 'Tên đăng nhập này đã tồn tại trên hệ thống.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không đúng định dạng số.',
            'phone.unique' => 'Số điện thoại này đã tồn tại trên hệ thống.',
            'password.required' => 'Vui lòng nhập mật khẩu khởi tạo.',
            'password.min' => 'Mật khẩu phải có độ dài tối thiểu từ 6 ký tự trở lên.',
        ]);

        $role = $validated['role'] ?? 'staff';

        $user = new User([
            'username' => strtolower(trim($validated['username'])),
            'full_name' => trim($validated['full_name']),
            'email' => null,
            'phone' => trim($validated['phone']),
            'password' => Hash::make($validated['password']),
        ]);
        $user->forceFill([
            'role' => $role,
            'status' => 1,
        ])->save();

        return back()->with('success', 'Tạo tài khoản thành công!');
    }

    /**
     * Chỉnh sửa thông tin cá nhân và phân quyền của tài khoản (Bảng 2)
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'customer') {
            return back()->with('error', 'Không được phép chỉnh sửa tài khoản khách hàng!');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username,' . $user->id],
            'phone' => ['required', 'string', 'max:15', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'unique:users,phone,' . $user->id],
            'role' => ['required', 'in:admin,staff'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'full_name.required' => 'Vui lòng nhập họ và tên.',
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'username.alpha_dash' => 'Tên đăng nhập chỉ gồm chữ, số, dấu gạch ngang hoặc gạch dưới.',
            'username.unique' => 'Tên đăng nhập này đã trùng với tài khoản khác trong hệ thống.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không hợp lệ.',
            'phone.unique' => 'Số điện thoại này đã trùng với tài khoản khác trong hệ thống.',
            'role.required' => 'Vui lòng chọn vai trò phân quyền.',
            'password.min' => 'Mật khẩu mới phải có tối thiểu 6 ký tự.',
        ]);

        // Nếu đang chỉnh sửa chính mình, không cho phép tự giáng quyền xuống nếu là admin duy nhất
        if ($user->id === auth()->id() && $user->role === 'admin' && $validated['role'] !== 'admin') {
            $otherAdminCount = User::where('role', 'admin')->where('id', '!=', $user->id)->count();
            if ($otherAdminCount === 0) {
                return back()->withInput()->with('error', 'Cần giữ ít nhất 1 Quản trị viên!');
            }
        }

        $updateData = [
            'full_name' => trim($validated['full_name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => null,
            'phone' => trim($validated['phone']),
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->forceFill(array_merge($updateData, [
            'role' => $validated['role'],
        ]))->save();

        return back()->with('success', 'Cập nhật tài khoản thành công!');
    }

    /**
     * Khóa hoặc Mở khóa quyền truy cập của tài khoản (Bảng 3)
     */
    public function toggleActive(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'customer') {
            return back()->with('error', 'Không được phép khóa hoặc mở khóa tài khoản khách hàng!');
        }

        // 4a. Không cho phép khóa tài khoản đang đăng nhập
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Không thể tự khóa tài khoản đang đăng nhập!');
        }

        $newStatus = (int)$user->status === 1 ? 0 : 1;
        $user->forceFill(['status' => $newStatus])->save();

        return back()->with('success', $newStatus === 1 ? 'Đã mở khóa tài khoản!' : 'Đã khóa tài khoản!');
    }

    /**
     * Xóa tài khoản người dùng khỏi hệ thống (Bảng 3)
     */
    public function destroy(Request $request, $id)
    {
        $user = User::withCount('bookings')->findOrFail($id);

        if ($user->role === 'customer') {
            return back()->with('error', 'Không được phép xóa tài khoản khách hàng!');
        }

        // 4a. Kiểm tra điều kiện: Không được xóa tài khoản đang đăng nhập
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Không thể tự xóa tài khoản đang đăng nhập!');
        }

        // 4a. Kiểm tra nếu tài khoản đã phát sinh giao dịch đặt vé / mua vé
        if ($user->bookings_count > 0 || Booking::where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Không thể xóa tài khoản đã có giao dịch vé!');
        }

        $user->delete();

        return back()->with('success', 'Xóa tài khoản thành công!');
    }

    /**
     * Đặt lại mật khẩu về mặc định (123456)
     */
    public function resetPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'customer') {
            return back()->with('error', 'Không được phép đặt lại mật khẩu tài khoản khách hàng!');
        }

        $user->update([
            'password' => Hash::make('123456'),
        ]);

        return back()->with('success', 'Đã đặt lại mật khẩu mặc định (123456)!');
    }
}
