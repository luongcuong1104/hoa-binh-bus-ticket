@extends('layouts.admin')

@section('title', 'Quản Lý Tài Khoản Nội Bộ - Bến Xe Hòa Bình')
@section('page-title', 'Quản lý tài khoản nội bộ')

@section('admin-content')
<div class="space-y-3.5" x-data="{
    showAddStaffModal: false,
    showEditModal: false,
    showActionModal: false,
    editData: {
        id: '',
        full_name: '',
        username: '',
        phone: '',
        role: 'staff',
        password: ''
    },
    actionData: {
        id: '',
        full_name: '',
        email: '',
        actionType: 'lock',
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
            username: u.username || '',
            phone: u.phone || '',
            role: u.role,
            password: ''
        };
        this.showEditModal = true;
    },
    openAction(u, type) {
        this.actionData.id = u.id;
        this.actionData.full_name = u.full_name;
        this.actionData.email = u.username ? ('@' + u.username) : (u.phone || '');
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
    <style>
        @keyframes userSlideIn {
            from {
                opacity: 0;
                transform: translateY(6px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .user-row-card {
            animation: userSlideIn 0.28s cubic-bezier(0.22, 1, 0.36, 1) both;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }

        .user-row-card:hover {
            transform: translateY(-2px);
        }
    </style>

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

    <!-- Thanh Lọc Gọn Gàng -->
    <div class="bg-white rounded-2xl border border-[#DFD9C8] p-3.5 shadow-2xs">
        <form method="GET" action="{{ route('admin.employees') }}" class="flex flex-wrap items-center gap-2.5">
            <!-- Tìm kiếm -->
            <div class="relative flex-1 min-w-[220px]">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Tìm họ tên, tên đăng nhập, SĐT..."
                    class="w-full h-10 pl-9 pr-3 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
            </div>

            <!-- Vai trò -->
            <div class="relative w-full sm:w-48">
                <i class="fa-solid fa-user-tag absolute left-3 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <select name="role" aria-label="Lọc theo vai trò"
                    class="w-full h-10 pl-8 pr-7 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
                    <option value="">Tất cả vai trò</option>
                    <option value="admin" {{ ($role ?? '') === 'admin' ? 'selected' : '' }}>Quản trị viên</option>
                    <option value="staff" {{ ($role ?? '') === 'staff' ? 'selected' : '' }}>Nhân viên bán vé</option>
                </select>
            </div>

            <!-- Trạng thái -->
            <div class="relative w-full sm:w-44">
                <i class="fa-solid fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <select name="status" aria-label="Trạng thái tài khoản"
                    class="w-full h-10 pl-8 pr-7 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
                    <option value="">Tất cả trạng thái</option>
                    <option value="1" {{ ($status ?? '') === '1' ? 'selected' : '' }}>Hoạt động</option>
                    <option value="0" {{ ($status ?? '') === '0' ? 'selected' : '' }}>Đã khóa</option>
                </select>
            </div>

            <!-- Nút hành động -->
            <div class="flex items-center gap-2 ml-auto">
                <button type="submit"
                    class="h-10 px-4 rounded-xl btn-sky font-bold text-[13px] shadow-2xs transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                    <span>Lọc</span>
                </button>
                <a href="{{ route('admin.employees') }}" title="Đặt lại bộ lọc" aria-label="Đặt lại bộ lọc"
                    class="h-10 w-10 rounded-xl border border-[#DFD9C8] bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] flex items-center justify-center transition-colors">
                    <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                </a>
                @if(auth()->user()->isAdmin())
                <button type="button" @click="showAddStaffModal = true"
                    class="h-10 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-[13px] shadow-2xs transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                    <span>Thêm nhân viên</span>
                </button>
                @endif
            </div>
        </form>
    </div>

    <!-- Danh sách tài khoản theo chiều ngang -->
    <div class="bg-white rounded-2xl border border-[#DFD9C8] shadow-2xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#DFD9C8] flex items-center justify-between gap-2" style="background-color: #E7E2D2;">
            <h2 class="text-sm font-black text-[#5C4632] uppercase tracking-wide">Danh sách tài khoản nội bộ</h2>
            <span class="px-2.5 py-0.5 rounded-lg bg-white border border-[#DFD9C8] text-[#5C4632] font-bold text-xs">
                {{ $users->total() }} tài khoản
            </span>
        </div>

        <div class="p-3 space-y-2.5 bg-white">
            @forelse($users as $idx => $user)
            @php
            $isCurrent = $user->id === auth()->id();
            $isActive = (int) $user->status === 1;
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
            <div style="animation-delay: {{ min($idx * 25, 220) }}ms"
                class="user-row-card group bg-white rounded-xl border {{ $isCurrent ? 'border-sky-300 bg-sky-50' : 'border-slate-200' }} hover:border-sky-300 hover:shadow-md px-4 py-3.5 grid grid-cols-12 items-center gap-3">
                <!-- Thông tin tài khoản -->
                <div class="col-span-12 sm:col-span-5 lg:col-span-4 flex items-center gap-3 min-w-0">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center text-base flex-shrink-0 transition-all duration-200 group-hover:scale-105 {{ $user->role === 'admin' ? 'bg-purple-50 text-purple-600 border border-purple-200' : ($user->role === 'staff' ? 'bg-sky-50 text-sky-600 border border-sky-200' : 'bg-slate-100 text-slate-600 border border-slate-200') }}">
                        @if($user->role === 'admin')
                        <i class="fa-solid fa-user-shield"></i>
                        @elseif($user->role === 'staff')
                        <i class="fa-solid fa-headset"></i>
                        @else
                        <i class="fa-solid fa-user"></i>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="font-extrabold text-slate-900 text-sm truncate">{{ $user->full_name }}</span>
                            @if($isCurrent)
                            <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-700 font-extrabold text-[10px] uppercase">Bạn</span>
                            @endif
                        </div>
                        <div class="text-[11px] font-mono text-slate-400 flex items-center gap-1.5 mt-0.5 truncate">
                            <span>#{{ $user->id }}</span>
                            @if($user->username)
                            <span>•</span>
                            <span class="text-sky-700 font-bold">{{ $user->username }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Liên hệ -->
                <div class="col-span-6 sm:col-span-4 lg:col-span-3 min-w-0">
                    <div class="font-mono font-bold text-slate-800 text-xs flex items-center gap-1.5">
                        <i class="fa-solid fa-phone text-slate-400 text-[10px]"></i>
                        <span>{{ $user->phone }}</span>
                    </div>
                    <div class="text-xs font-mono text-slate-500 truncate mt-0.5 flex items-center gap-1.5">
                        <i class="fa-solid fa-at text-slate-400 text-[10px]"></i>
                        <span class="truncate">{{ $user->username ?? '---' }}</span>
                    </div>
                </div>

                <!-- Vai trò & Đơn vé -->
                <div class="col-span-6 sm:col-span-3 lg:col-span-3 flex flex-wrap items-center gap-2">
                    @if($user->role === 'admin')
                    <span class="px-2.5 py-1 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 font-bold text-xs inline-flex items-center gap-1">
                        <i class="fa-solid fa-shield-halved text-[10px]"></i> Quản trị viên
                    </span>
                    @elseif($user->role === 'staff')
                    <span class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 font-bold text-xs inline-flex items-center gap-1">
                        <i class="fa-solid fa-headset text-[10px]"></i> Nhân viên
                    </span>
                    @else
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 font-bold text-xs inline-flex items-center gap-1">
                        <i class="fa-solid fa-user text-[10px]"></i> Khách hàng
                    </span>
                    @endif

                    <span class="px-2 py-1 rounded-lg text-xs font-bold {{ $user->bookings_count > 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-50 text-slate-500 border border-slate-200' }}">
                        {{ $user->bookings_count }} đơn
                    </span>
                </div>

                <!-- Trạng thái & Thao tác -->
                <div class="col-span-12 lg:col-span-2 flex items-center justify-end gap-1.5">
                    @if($isActive)
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-xs inline-flex items-center gap-1.5 whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Hoạt động
                    </span>
                    @else
                    <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold text-xs inline-flex items-center gap-1.5 whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                        Đã khóa
                    </span>
                    @endif

                    <button type="button" @click="openEdit({{ json_encode($payload) }})" title="Cập nhật tài khoản"
                        class="w-8 h-8 rounded-lg bg-sky-50 hover:bg-sky-600 text-sky-600 hover:text-white flex items-center justify-center transition-all active:scale-90 cursor-pointer">
                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                    </button>

                    @if(!$isCurrent)
                    @if($isActive)
                    <button type="button" @click="openAction({{ json_encode($payload) }}, 'lock')" title="Khóa tài khoản"
                        class="w-8 h-8 rounded-lg bg-amber-50 hover:bg-amber-600 text-amber-600 hover:text-white flex items-center justify-center transition-all active:scale-90 cursor-pointer">
                        <i class="fa-solid fa-lock text-xs"></i>
                    </button>
                    @else
                    <button type="button" @click="openAction({{ json_encode($payload) }}, 'unlock')" title="Mở khóa tài khoản"
                        class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-600 hover:text-white flex items-center justify-center transition-all active:scale-90 cursor-pointer">
                        <i class="fa-solid fa-lock-open text-xs"></i>
                    </button>
                    @endif

                    <button type="button" @click="openAction({{ json_encode($payload) }}, 'delete')" title="Xóa tài khoản"
                        class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white flex items-center justify-center transition-all active:scale-90 cursor-pointer">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                    @endif
                </div>
            </div>
            @empty
            <div class="py-12 px-4 text-center bg-white rounded-xl border border-slate-200">
                <i class="fa-regular fa-user text-3xl mb-2 text-slate-300 block"></i>
                <div class="text-sm font-bold text-slate-700">Không tìm thấy tài khoản nào</div>
                <p class="text-xs text-slate-500 mt-0.5">Thử thay đổi từ khóa hoặc bộ lọc tìm kiếm.</p>
            </div>
            @endforelse
        </div>

        @if($users->hasPages())
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
            {{ $users->appends(request()->query())->links() }}
        </div>
        @endif
    </div>

    <!-- ================= MODAL 1: THÊM TÀI KHOẢN NHÂN VIÊN MỚI ================= -->
    <template x-teleport="body">
        <div x-show="showAddStaffModal" x-cloak
            @keydown.escape.window="showAddStaffModal = false"
            @click.self="showAddStaffModal = false"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-sm">
            <div x-show="showAddStaffModal"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                class="bg-white rounded-2xl border border-slate-200 max-w-md w-full shadow-2xl overflow-hidden">
                <div class="px-6 py-4 modal-header-sky-pink flex items-center justify-between">
                    <h3 class="text-base font-black tracking-wide">Thêm tài khoản nhân viên</h3>
                    <button type="button" @click="showAddStaffModal = false" aria-label="Đóng"
                        class="w-8 h-8 rounded-lg text-slate-700 hover:text-slate-950 hover:bg-black/10 flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form action="{{ route('admin.employees.store-staff') }}" method="POST">
                    @csrf
                    <div class="p-6 space-y-3.5 text-sm">
                        <div>
                            <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Họ và tên nhân viên <span class="text-rose-500">*</span></label>
                            <input type="text" name="full_name" required placeholder="VD: Nguyễn Văn A"
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Tên đăng nhập <span class="text-rose-500">*</span></label>
                            <input type="text" name="username" required placeholder="VD: nhanvien01"
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-mono font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Số điện thoại <span class="text-rose-500">*</span></label>
                            <input type="text" name="phone" required placeholder="VD: 0987654321"
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-mono font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Mật khẩu khởi tạo <span class="text-rose-500">*</span></label>
                            <input type="text" name="password" required value="123456" placeholder="Tối thiểu 6 ký tự"
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-mono font-bold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            <span class="text-[11px] text-slate-500 mt-1 block">Hệ thống sẽ mã hóa an toàn mật khẩu trước khi lưu.</span>
                        </div>
                    </div>

                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
                        <button type="button" @click="showAddStaffModal = false"
                            class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-sm transition-colors cursor-pointer">
                            Hủy
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl btn-sky-pink font-black text-sm shadow-md shadow-sky-500/20 transition-all active:scale-95 cursor-pointer">
                            Thêm mới
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- ================= MODAL 2: CẬP NHẬT TÀI KHOẢN & PHÂN QUYỀN ================= -->
    <template x-teleport="body">
        <div x-show="showEditModal" x-cloak
            @keydown.escape.window="showEditModal = false"
            @click.self="showEditModal = false"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-sm">
            <div x-show="showEditModal"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                class="bg-white rounded-2xl border border-slate-200 max-w-md w-full shadow-2xl overflow-hidden">
                <div class="px-6 py-4 modal-header-sky-pink flex items-center justify-between">
                    <h3 class="text-base font-black tracking-wide">Cập nhật tài khoản #<span x-text="editData.id"></span></h3>
                    <button type="button" @click="showEditModal = false" aria-label="Đóng"
                        class="w-8 h-8 rounded-lg text-slate-700 hover:text-slate-950 hover:bg-black/10 flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form :action="'{{ url('/admin/employees') }}/' + editData.id" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="p-6 space-y-3.5 text-sm">
                        <div>
                            <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Họ và tên <span class="text-rose-500">*</span></label>
                            <input type="text" name="full_name" x-model="editData.full_name" required
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Tên đăng nhập <span class="text-rose-500">*</span></label>
                            <input type="text" name="username" x-model="editData.username" required
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-mono font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Số điện thoại <span class="text-rose-500">*</span></label>
                            <input type="text" name="phone" x-model="editData.phone" required
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-mono font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Vai trò phân quyền <span class="text-rose-500">*</span></label>
                            <select name="role" x-model="editData.role" required
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                <option value="staff">Nhân viên bán vé</option>
                                <option value="admin">Quản trị viên</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Mật khẩu mới (Để trống nếu không đổi)</label>
                            <input type="password" name="password" x-model="editData.password" placeholder="Nhập mật khẩu mới (tối thiểu 6 ký tự)"
                                class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        </div>
                    </div>

                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
                        <button type="button" @click="showEditModal = false"
                            class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-sm transition-colors cursor-pointer">
                            Hủy
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl btn-sky-pink font-black text-sm shadow-md shadow-sky-500/20 transition-all active:scale-95 cursor-pointer">
                            Lưu cập nhật
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- ================= MODAL 3: XÁC NHẬN KHÓA / MỞ KHÓA / XÓA ================= -->
    <template x-teleport="body">
        <div x-show="showActionModal" x-cloak
            @keydown.escape.window="showActionModal = false"
            @click.self="showActionModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-sm">
            <div class="bg-white rounded-2xl border border-slate-200 max-w-sm w-full p-6 shadow-2xl text-xs space-y-4">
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

                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200 space-y-1.5 text-slate-700">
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
    </template>
</div>
@endsection