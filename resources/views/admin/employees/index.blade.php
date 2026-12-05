@extends('layouts.admin')

@section('title', 'Quản Lý Tài Khoản - Bến Xe Hòa Bình')
@section('page-title', 'Quản lý tài khoản người dùng')

@section('admin-content')
<div class="space-y-4" x-data="{
    showAddStaffModal: false,
    showEditModal: false,
    showActionModal: false,
    editData: {
        id: '',
        full_name: '',
        email: '',
        phone: '',
        role: 'staff',
        password: ''
    },
    actionData: {
        id: '',
        full_name: '',
        email: '',
        actionType: 'lock', // 'lock', 'unlock', 'delete'
        title: '',
        message: '',
        confirmText: '',
        btnClass: '',
        formAction: '',
        formMethod: 'POST'
    },
    openEdit(u) {
        this.editData = {
            id: u.id,
            full_name: u.full_name,
            email: u.email || '',
            phone: u.phone || '',
            role: u.role,
            password: ''
        };
        this.showEditModal = true;
    },
    openAction(u, type) {
        this.actionData.id = u.id;
        this.actionData.full_name = u.full_name;
        this.actionData.email = u.email || u.phone;
        this.actionData.actionType = type;

        if (type === 'lock') {
            this.actionData.title = 'Xác nhận khóa tài khoản';
            this.actionData.message = 'Bạn có chắc chắn muốn khóa quyền truy cập của tài khoản này không? Người dùng sẽ không thể đăng nhập vào hệ thống.';
            this.actionData.confirmText = 'Khóa tài khoản';
            this.actionData.btnClass = 'bg-amber-600 hover:bg-amber-700 shadow-amber-500/20';
            this.actionData.formAction = '{{ url('/admin/employees') }}/' + u.id + '/toggle-active';
            this.actionData.formMethod = 'POST';
        } else if (type === 'unlock') {
            this.actionData.title = 'Xác nhận mở khóa tài khoản';
            this.actionData.message = 'Khôi phục quyền truy cập cho tài khoản này. Người dùng có thể đăng nhập bình thường trở lại.';
            this.actionData.confirmText = 'Mở khóa tài khoản';
            this.actionData.btnClass = 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-500/20';
            this.actionData.formAction = '{{ url('/admin/employees') }}/' + u.id + '/toggle-active';
            this.actionData.formMethod = 'POST';
        } else if (type === 'delete') {
            this.actionData.title = 'Xác nhận xóa tài khoản người dùng';
            this.actionData.message = 'Thao tác này sẽ xóa vĩnh viễn tài khoản khỏi hệ thống (chỉ áp dụng cho tài khoản chưa phát sinh giao dịch vé). Bạn có chắc chắn muốn xóa?';
            this.actionData.confirmText = 'Xác nhận xóa';
            this.actionData.btnClass = 'bg-rose-600 hover:bg-rose-700 shadow-rose-500/20';
            this.actionData.formAction = '{{ url('/admin/employees') }}/' + u.id;
            this.actionData.formMethod = 'DELETE';
        }
        this.showActionModal = true;
    }
}">

    {{-- Thông báo lỗi --}}
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 text-xs text-rose-700 font-medium flex items-center shadow-xs">
            <i class="fa-solid fa-circle-xmark text-rose-600 mr-2 text-base"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 text-xs text-rose-700 shadow-xs">
            <div class="font-bold mb-1 flex items-center gap-1.5">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Dữ liệu nhập không hợp lệ, vui lòng kiểm tra lại:</span>
            </div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header & Thao tác tìm kiếm / Lọc tài khoản -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-users-gear text-blue-600"></i>
                    <span>Danh sách tài khoản hệ thống</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Quản lý phân quyền Quản trị viên (Admin), Nhân viên bán vé (Staff) và Khách hàng (Customer)</p>
            </div>

            @if(auth()->user()->isAdmin())
            <button @click="showAddStaffModal = true" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 flex items-center gap-2 transition-all cursor-pointer">
                <i class="fa-solid fa-user-plus text-xs"></i>
                <span>Thêm tài khoản nhân viên</span>
            </button>
            @endif
        </div>

        <!-- Filter / Search Form -->
        <form method="GET" action="{{ route('admin.employees') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 pt-3 border-t border-slate-100 text-xs">
            <div class="sm:col-span-2">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Tìm theo họ tên, email, số điện thoại, username..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-blue-500 transition-all">
            </div>

            <div>
                <select name="role" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Tất cả vai trò --</option>
                    <option value="admin" {{ ($role ?? '') === 'admin' ? 'selected' : '' }}>Quản trị viên (Admin)</option>
                    <option value="staff" {{ ($role ?? '') === 'staff' ? 'selected' : '' }}>Nhân viên bán vé (Staff)</option>
                    <option value="customer" {{ ($role ?? '') === 'customer' ? 'selected' : '' }}>Khách hàng (Customer)</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <select name="status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Trạng thái --</option>
                    <option value="1" {{ ($status ?? '') === '1' ? 'selected' : '' }}>Đang hoạt động</option>
                    <option value="0" {{ ($status ?? '') === '0' ? 'selected' : '' }}>Đã khóa</option>
                </select>

                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold whitespace-nowrap shadow-xs cursor-pointer">
                    <i class="fa-solid fa-filter mr-1"></i> Lọc
                </button>

                @if(!empty($search) || !empty($role) || ($status !== null && $status !== ''))
                    <a href="{{ route('admin.employees') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold whitespace-nowrap" title="Bỏ lọc">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table Users -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead>
                    <tr class="text-slate-500 border-b border-slate-200 uppercase tracking-wider text-[11px] bg-slate-50/80">
                        <th class="py-3 px-3.5 rounded-l-xl">Người dùng</th>
                        <th class="py-3 px-3.5">Liên hệ</th>
                        <th class="py-3 px-3.5">Vai trò</th>
                        <th class="py-3 px-3.5">Giao dịch vé</th>
                        <th class="py-3 px-3.5">Trạng thái</th>
                        <th class="py-3 px-3.5 text-right rounded-r-xl">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                        @php
                            $isCurrent = $user->id === auth()->id();
                            $payload = [
                                'id' => $user->id,
                                'full_name' => $user->full_name,
                                'email' => $user->email,
                                'phone' => $user->phone,
                                'role' => $user->role,
                                'status' => (int)$user->status,
                                'bookings_count' => $user->bookings_count ?? 0,
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors {{ $isCurrent ? 'bg-blue-50/30' : '' }}">
                            <td class="py-3 px-3.5">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold flex-shrink-0 shadow-2xs {{ $user->role === 'admin' ? 'bg-purple-100 text-purple-700 border border-purple-200' : ($user->role === 'staff' ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-600 border border-slate-200') }}">
                                        @if($user->role === 'admin')
                                            <i class="fa-solid fa-user-shield"></i>
                                        @elseif($user->role === 'staff')
                                            <i class="fa-solid fa-headset"></i>
                                        @else
                                            <i class="fa-solid fa-user"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                            <span>{{ $user->full_name }}</span>
                                            @if($isCurrent)
                                                <span class="px-1.5 py-0.2 rounded bg-blue-100 text-blue-800 font-extrabold text-[9px] uppercase">Bạn</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-400 font-mono flex items-center gap-2 mt-0.5">
                                            <span>ID: #{{ $user->id }}</span>
                                            @if($user->username)
                                                <span>•</span>
                                                <span class="text-blue-600 font-semibold">{{ $user->username }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-800 flex items-center gap-1.5">
                                    <i class="fa-solid fa-phone text-slate-400 text-[10px]"></i>
                                    <span class="font-mono">{{ $user->phone }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1.5">
                                    <i class="fa-solid fa-envelope text-slate-400 text-[10px]"></i>
                                    <span>{{ $user->email ?? 'Chưa cập nhật' }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-3.5 whitespace-nowrap">
                                @if($user->role === 'admin')
                                    <span class="px-2.5 py-1 rounded-full bg-purple-50 text-purple-700 border border-purple-200 font-bold text-[11px] inline-flex items-center gap-1">
                                        <i class="fa-solid fa-shield-halved text-[10px]"></i> Quản trị viên
                                    </span>
                                @elseif($user->role === 'staff')
                                    <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 font-bold text-[11px] inline-flex items-center gap-1">
                                        <i class="fa-solid fa-headset text-[10px]"></i> Nhân viên bán vé
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-bold text-[11px] inline-flex items-center gap-1">
                                        <i class="fa-solid fa-user text-[10px]"></i> Khách hàng
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-xl text-xs font-bold {{ $user->bookings_count > 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-50 text-slate-500 border border-slate-200' }}">
                                    {{ $user->bookings_count }} đơn vé
                                </span>
                            </td>
                            <td class="py-3 px-3.5 whitespace-nowrap">
                                @if((int)$user->status === 1)
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-300 font-bold text-[11px] inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Đang hoạt động
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-300 font-bold text-[11px] inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Đã khóa
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3.5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end space-x-1.5">
                                    {{-- Nút Cập nhật (Bảng 2) --}}
                                    <button type="button" @click="openEdit({{ json_encode($payload) }})" class="p-2 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white transition-colors cursor-pointer" title="Cập nhật thông tin & vai trò">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>

                                    {{-- Nút Khóa / Mở khóa (Bảng 3) --}}
                                    @if(!$isCurrent)
                                        @if((int)$user->status === 1)
                                            <button type="button" @click="openAction({{ json_encode($payload) }}, 'lock')" class="p-2 rounded-xl bg-amber-50 hover:bg-amber-600 text-amber-600 hover:text-white transition-colors cursor-pointer" title="Khóa quyền truy cập">
                                                <i class="fa-solid fa-lock text-xs"></i>
                                            </button>
                                        @else
                                            <button type="button" @click="openAction({{ json_encode($payload) }}, 'unlock')" class="p-2 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-600 hover:text-white transition-colors cursor-pointer" title="Mở khóa tài khoản">
                                                <i class="fa-solid fa-lock-open text-xs"></i>
                                            </button>
                                        @endif

                                        {{-- Nút Xóa (Bảng 3) --}}
                                        <button type="button" @click="openAction({{ json_encode($payload) }}, 'delete')" class="p-2 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white transition-colors cursor-pointer" title="Xóa tài khoản">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">
                                <i class="fa-regular fa-user text-3xl mb-2 text-slate-300 block"></i>
                                Không tìm thấy người dùng nào phù hợp.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="pt-4 border-t border-slate-100 mt-4">
                {{ $users->appends(request()->query())->links() }}
            </div>
        @endif
    </div>

    <!-- ================= MODAL 1: THÊM TÀI KHOẢN NHÂN VIÊN MỚI (Bảng 1) ================= -->
    <div x-show="showAddStaffModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showAddStaffModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl text-xs space-y-4 animate-in fade-in zoom-in-95 duration-150">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center space-x-2.5">
                    <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                        <i class="fa-solid fa-user-plus text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Thêm tài khoản nhân viên</h3>
                        <p class="text-[11px] text-slate-400">Tạo tài khoản nhân viên bán vé quầy</p>
                    </div>
                </div>
                <button type="button" @click="showAddStaffModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form action="{{ route('admin.employees.store-staff') }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Họ và tên nhân viên <span class="text-rose-500">*</span></label>
                    <input type="text" name="full_name" required placeholder="VD: Nguyễn Văn A" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 text-xs font-medium">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Địa chỉ Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" required placeholder="VD: nhanvien@benxehoabinh.vn" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 text-xs font-medium">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Số điện thoại <span class="text-rose-500">*</span></label>
                    <input type="text" name="phone" required placeholder="VD: 0987654321" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 text-xs font-medium">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Mật khẩu khởi tạo <span class="text-rose-500">*</span></label>
                    <input type="text" name="password" required value="123456" placeholder="Tối thiểu 6 ký tự" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 text-xs font-mono font-bold">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">Hệ thống sẽ mã hóa an toàn mật khẩu trước khi lưu.</span>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end space-x-2.5">
                    <button type="button" @click="showAddStaffModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition-colors cursor-pointer">Hủy</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md shadow-blue-500/20 transition-all cursor-pointer">Thêm mới</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL 2: CẬP NHẬT TÀI KHOẢN & PHÂN QUYỀN (Bảng 2) ================= -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showEditModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl text-xs space-y-4 animate-in fade-in zoom-in-95 duration-150">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center space-x-2.5">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center font-bold">
                        <i class="fa-solid fa-user-pen text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Cập nhật tài khoản #<span x-text="editData.id"></span></h3>
                        <p class="text-[11px] text-slate-400">Chỉnh sửa thông tin cá nhân và phân quyền</p>
                    </div>
                </div>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form :action="'{{ url('/admin/employees') }}/' + editData.id" method="POST" class="space-y-3.5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Họ và tên <span class="text-rose-500">*</span></label>
                    <input type="text" name="full_name" x-model="editData.full_name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 text-xs font-medium">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Địa chỉ Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" x-model="editData.email" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 text-xs font-medium">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Số điện thoại <span class="text-rose-500">*</span></label>
                    <input type="text" name="phone" x-model="editData.phone" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 text-xs font-medium">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Vai trò phân quyền <span class="text-rose-500">*</span></label>
                    <select name="role" x-model="editData.role" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 text-xs font-semibold">
                        <option value="staff">Nhân viên bán vé (Staff)</option>
                        <option value="admin">Quản trị viên (Admin)</option>
                        <option value="customer">Khách hàng (Customer)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Mật khẩu mới (Để trống nếu không đổi)</label>
                    <input type="password" name="password" x-model="editData.password" placeholder="Nhập mật khẩu mới (tối thiểu 6 ký tự)" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 text-xs">
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end space-x-2.5">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition-colors cursor-pointer">Hủy</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md shadow-blue-500/20 transition-all cursor-pointer">Lưu cập nhật</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL 3: XÁC NHẬN KHÓA / MỞ KHÓA / XÓA (Bảng 3) ================= -->
    <div x-show="showActionModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showActionModal = false" class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl text-xs space-y-4 animate-in fade-in zoom-in-95 duration-150">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl flex items-center justify-center font-bold text-base flex-shrink-0"
                     :class="{
                         'bg-amber-100 text-amber-600': actionData.actionType === 'lock',
                         'bg-emerald-100 text-emerald-600': actionData.actionType === 'unlock',
                         'bg-rose-100 text-rose-600': actionData.actionType === 'delete'
                     }">
                    <template x-if="actionData.actionType === 'lock'"><i class="fa-solid fa-lock"></i></template>
                    <template x-if="actionData.actionType === 'unlock'"><i class="fa-solid fa-lock-open"></i></template>
                    <template x-if="actionData.actionType === 'delete'"><i class="fa-solid fa-triangle-exclamation"></i></template>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900" x-text="actionData.title"></h3>
                    <p class="text-[11px] text-slate-400">Xác nhận thao tác trên tài khoản người dùng</p>
                </div>
            </div>

            <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 space-y-1.5 text-slate-700">
                <div class="flex justify-between">
                    <span class="text-slate-400">Tài khoản:</span>
                    <strong class="text-slate-900" x-text="actionData.full_name"></strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Email/Phone:</span>
                    <span class="font-mono text-slate-700" x-text="actionData.email"></span>
                </div>
            </div>

            <p class="text-slate-600 leading-relaxed" x-text="actionData.message"></p>

            <form :action="actionData.formAction" method="POST" class="flex justify-end gap-2.5 pt-2">
                @csrf
                <template x-if="actionData.formMethod === 'DELETE'">
                    @method('DELETE')
                </template>
                <button type="button" @click="showActionModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-700 cursor-pointer">
                    Hủy
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-white font-bold shadow-md transition-all cursor-pointer"
                        :class="actionData.btnClass"
                        x-text="actionData.confirmText">
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
