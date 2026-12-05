@extends(auth()->user()?->isInternal() ? 'layouts.admin' : 'layouts.main')

@section('title', 'Hồ Sơ Cá Nhân - Bến Xe Khách Hòa Bình')
@section('page-title', 'Hồ Sơ Cá Nhân')

@section(auth()->user()?->isInternal() ? 'admin-content' : 'content')
<div class="{{ auth()->user()?->isInternal() ? '' : 'bg-slate-50 py-10 min-h-screen' }}">
    <div class="{{ auth()->user()?->isInternal() ? 'max-w-5xl mx-auto space-y-6' : 'max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8' }}">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-6 border-b border-slate-200">
            <div>
                <nav class="flex items-center text-xs text-slate-500 mb-2 space-x-2">
                    <a href="{{ route('home') }}" class="hover:text-blue-600 flex items-center gap-1 transition-colors">
                        <i class="fa-solid fa-house"></i>
                        <span>Trang chủ</span>
                    </a>
                    <span>/</span>
                    <span class="text-slate-800 font-semibold">Tài khoản & Cài đặt</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                    <span class="p-2.5 bg-blue-600 text-white rounded-2xl shadow-md shadow-blue-500/20 text-lg flex items-center justify-center w-11 h-11">
                        <i class="fa-solid fa-user-gear"></i>
                    </span>
                    <span>Hồ Sơ Tài Khoản</span>
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Quản lý hồ sơ cá nhân, lịch sử tài khoản và tùy chọn bảo mật.</p>
            </div>

            <!-- Role Badge & Quick Actions -->
            <div class="flex items-center gap-3">
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-900 text-white hover:bg-slate-800 transition-all flex items-center gap-2 shadow-sm">
                        <i class="fa-solid fa-gauge-high"></i>
                        <span>Trang Quản Trị</span>
                    </a>
                @elseif(auth()->user()->isStaff())
                    <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-amber-600 text-white hover:bg-amber-700 transition-all flex items-center gap-2 shadow-sm">
                        <i class="fa-solid fa-id-badge"></i>
                        <span>Bàn Làm Việc Nhân Viên</span>
                    </a>
                @endif
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold uppercase tracking-wider {{ auth()->user()->isAdmin() ? 'bg-rose-50 text-rose-700 border border-rose-200' : (auth()->user()->isStaff() ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-blue-50 text-blue-700 border border-blue-200') }}">
                    <span class="w-2 h-2 rounded-full {{ auth()->user()->isAdmin() ? 'bg-rose-500' : (auth()->user()->isStaff() ? 'bg-amber-500' : 'bg-blue-500') }}"></span>
                    Vai trò: {{ auth()->user()->role ?? 'Khách hàng' }}
                </span>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Left Column: User Summary Card -->
            <div class="lg:col-span-4 space-y-6">
                <!-- User Profile Card -->
                <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm overflow-hidden relative">
                    <div class="absolute -top-12 -right-12 w-32 h-32 bg-blue-50 rounded-full blur-2xl pointer-events-none"></div>
                    
                    <div class="flex flex-col items-center text-center">
                        <div class="relative mb-4">
                            <div class="w-20 h-20 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-500 text-white flex items-center justify-center text-2xl font-black shadow-lg shadow-blue-500/30 uppercase">
                                {{ mb_substr(auth()->user()->full_name ?? 'U', 0, 1, 'UTF-8') }}
                            </div>
                            <span class="absolute bottom-0 right-0 w-5 h-5 bg-emerald-500 border-2 border-white rounded-full" title="Tài khoản đang hoạt động"></span>
                        </div>

                        <h2 class="text-lg font-black text-slate-900 leading-snug">{{ auth()->user()->full_name }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5">{{ auth()->user()->email ?? 'Chưa cập nhật Email' }}</p>

                        <div class="mt-4 w-full pt-4 border-t border-slate-100 flex flex-col gap-2.5 text-left text-xs">
                            <div class="flex items-center justify-between py-1 px-2.5 rounded-lg bg-slate-50">
                                <span class="text-slate-500 flex items-center gap-2">
                                    <i class="fa-solid fa-phone text-slate-400 w-4"></i> Điện thoại
                                </span>
                                <span class="font-semibold text-slate-800">{{ auth()->user()->phone ?? 'Chưa cập nhật' }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1 px-2.5 rounded-lg bg-slate-50">
                                <span class="text-slate-500 flex items-center gap-2">
                                    <i class="fa-solid fa-calendar-check text-slate-400 w-4"></i> Ngày tham gia
                                </span>
                                <span class="font-semibold text-slate-800">{{ auth()->user()->created_at ? auth()->user()->created_at->format('d/m/Y') : 'N/A' }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1 px-2.5 rounded-lg bg-slate-50">
                                <span class="text-slate-500 flex items-center gap-2">
                                    <i class="fa-solid fa-shield-halved text-slate-400 w-4"></i> Trạng thái
                                </span>
                                <span class="font-bold text-emerald-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-check text-[10px]"></i> Đã kích hoạt
                                </span>
                            </div>
                        </div>

                        <!-- Shortcut links -->
                        <div class="mt-5 w-full">
                            <a href="{{ route('booking.my-bookings') }}" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-xs transition-colors">
                                <i class="fa-solid fa-ticket"></i>
                                <span>Lịch sử vé đã đặt</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Security advice / tip -->
                <div class="bg-indigo-50/70 border border-indigo-100 rounded-3xl p-5 text-xs text-indigo-900 space-y-2">
                    <div class="flex items-center gap-2 font-black text-indigo-950">
                        <i class="fa-solid fa-shield-cat text-indigo-600 text-sm"></i>
                        <span>Bảo vệ tài khoản</span>
                    </div>
                    <p class="text-indigo-800/80 leading-relaxed">
                        Nên sử dụng mật khẩu có độ dài tối thiểu 8 ký tự, bao gồm chữ số và ký tự đặc biệt để đảm bảo an toàn cho tài khoản vé xe của bạn.
                    </p>
                </div>

                <!-- Danger Zone / Delete Account (Minimized to the smallest footprint) -->
                <div class="pt-4 border-t border-slate-200">
                    @include('user.profile.partials.delete-user-form')
                </div>
            </div>

            <!-- Right Column: Settings Forms -->
            <div class="lg:col-span-8 space-y-6">
                <!-- 1. Cập nhật thông tin cá nhân -->
                <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
                    @include('user.profile.partials.update-profile-information-form')
                </div>

                <!-- 2. Đổi mật khẩu -->
                <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
                    @include('user.profile.partials.update-password-form')
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
