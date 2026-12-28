@php
    $useAdminLayout = auth()->user()?->isInternal() && session('active_workspace', 'admin') === 'admin';
    $emailLocked = !empty($user->email) && $user->hasVerifiedEmail();
@endphp
@extends($useAdminLayout ? 'layouts.admin' : 'layouts.main')

@section('title', 'Tài khoản - Bến Xe Khách Hòa Bình')
@section('page-title', 'Tài khoản')

@section($useAdminLayout ? 'admin-content' : 'content')
<div class="{{ $useAdminLayout ? 'py-4' : 'py-10 sm:py-14' }}">
    <div class="w-full max-w-2xl mx-auto px-4 space-y-6">
        <!-- Tiêu đề tối giản -->
        <div>
            <h1 class="font-black text-[#5C4632] tracking-tight" style="font-size: 1.875rem; line-height: 1.2;">Thông tin cá nhân</h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1.5">Quản lý tài khoản của bạn</p>
        </div>

        <!-- Khung form tối giản -->
        <div class="bg-white rounded-3xl border border-[#DFD9C8] p-6 sm:p-8 shadow-[0_14px_38px_-12px_rgba(15,23,42,0.12)]">
            @if (Route::has('verification.send'))
                <form id="send-verification" method="post" action="{{ route('verification.send') }}">
                    @csrf
                </form>
            @endif

            <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
                @csrf
                @method('patch')

                <!-- Tên đăng nhập (nội bộ) hoặc Email (khách hàng) -->
                @if($user->isInternal())
                    <div>
                        <label for="username" class="block text-sm font-bold text-slate-800 mb-1.5">
                            Tên đăng nhập
                        </label>
                        <input id="username" type="text" value="{{ $user->username }}" readonly
                               class="w-full px-4 py-2.5 rounded-xl border text-sm font-mono font-semibold bg-slate-50 text-slate-500 border-slate-200 cursor-not-allowed focus:outline-none" />
                    </div>
                @else
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="email" class="block text-sm font-bold text-slate-800">
                                Email
                            </label>
                            @if($user->email)
                                @if($user->hasVerifiedEmail())
                                    <span class="text-[11px] font-semibold text-emerald-600">Đã xác minh</span>
                                @else
                                    <span class="text-[11px] font-semibold text-amber-600">Chưa xác minh</span>
                                @endif
                            @endif
                        </div>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="username"
                               @if($emailLocked) readonly @endif
                               class="w-full px-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none transition-all {{ $emailLocked ? 'bg-slate-50 text-slate-500 border-slate-200 cursor-not-allowed' : 'bg-white text-slate-800 border-sky-200 focus:ring-2 focus:ring-sky-500 focus:border-transparent' }}"
                               placeholder="name@example.com" />
                        <x-input-error class="mt-1.5" :messages="$errors->get('email')" />
                    </div>
                @endif

                <!-- Họ và tên -->
                <div>
                    <label for="full_name" class="block text-sm font-bold text-slate-800 mb-1.5">
                        Họ và tên
                    </label>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $user->full_name) }}" required autofocus autocomplete="name"
                           class="w-full px-4 py-2.5 bg-white border border-[#DFD9C8] rounded-xl text-sm font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#5C4632]/20 focus:border-[#5C4632] transition-all"
                           placeholder="Nhập họ và tên" />
                    <x-input-error class="mt-1.5" :messages="$errors->get('full_name')" />
                </div>

                <!-- Số điện thoại -->
                <div>
                    <label for="phone" class="block text-sm font-bold text-slate-800 mb-1.5">
                        Số điện thoại
                    </label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" required autocomplete="tel"
                           class="w-full px-4 py-2.5 bg-white border border-[#DFD9C8] rounded-xl text-sm font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#5C4632]/20 focus:border-[#5C4632] transition-all"
                           placeholder="0912 345 678" />
                    <x-input-error class="mt-1.5" :messages="$errors->get('phone')" />
                </div>

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                        Email của bạn chưa được xác thực.
                        @if (Route::has('verification.send'))
                            <button form="send-verification" class="underline font-bold text-amber-900 hover:text-amber-700 ml-1 cursor-pointer">
                                Gửi lại mã xác thực
                            </button>
                        @endif
                    </div>
                @endif

                <div class="flex items-center justify-end gap-4 pt-2">
                    @if (session('status') === 'profile-updated')
                        <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)"
                           class="text-xs font-bold text-emerald-600 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>Đã cập nhật thành công!</span>
                        </p>
                    @endif

                    <button type="submit" class="px-6 py-2.5 btn-sky-pink rounded-xl font-bold text-sm transition-all cursor-pointer">
                        Cập nhật
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
