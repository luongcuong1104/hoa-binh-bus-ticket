@extends('layouts.auth')

@section('title', 'Đặt lại mật khẩu | Bến xe Hòa Bình')
@section('card_style', 'background: #ffffff; border-width: 0; box-shadow: 0 24px 55px -12px rgba(15, 23, 42, 0.22);')
@section('brand_text_class', 'text-slate-800')

@section('auth-content')
<div class="space-y-4" style="margin-top: 4px;" x-data="{ showPass: false }">
    <h1 class="text-2xl font-black text-blue-600 tracking-tight text-center">Đặt lại mật khẩu</h1>

    <div class="rounded-2xl border-0 p-5 shadow-[0_14px_38px_-4px_rgba(15,23,42,0.28),0_4px_12px_rgba(15,23,42,0.14)] space-y-4 bg-white">
        <div class="text-center space-y-1.5">
            <p class="text-base text-slate-700 font-semibold">
                Tạo mật khẩu mới cho tài khoản:
            </p>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-slate-100 text-xs font-bold text-blue-700">
                <i class="fa-regular fa-envelope text-slate-500"></i>
                <span>{{ $email }}</span>
            </div>
        </div>

        @if(session('status') === 'otp-verified')
            <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span>Xác thực OTP thành công. Vui lòng nhập mật khẩu mới.</span>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-start gap-2">
                <i class="fa-solid fa-circle-exclamation text-rose-600 mt-0.5 flex-shrink-0" aria-hidden="true"></i>
                <div class="space-y-0.5">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <form action="{{ route('password.store') }}" method="POST" class="space-y-3.5">
            @csrf

            <div>
                <label for="password" class="block text-xs font-bold text-slate-800 mb-1">Mật khẩu mới</label>
                <div class="relative">
                    <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-900 text-xs pointer-events-none"></i>
                    <input :type="showPass ? 'text' : 'password'" name="password" id="password" required autofocus
                           placeholder="Ít nhất 4 ký tự"
                           class="w-full h-11 bg-white border border-slate-200 focus:border-blue-600 focus:ring-blue-600 rounded-xl pl-9 pr-10 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 transition-all">
                    <button type="button" @click="showPass = !showPass"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-500 hover:text-blue-600 cursor-pointer">
                        <i class="fa-solid text-xs" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                    </button>
                </div>
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-slate-800 mb-1">Xác nhận mật khẩu mới</label>
                <div class="relative">
                    <i class="fa-solid fa-check-double absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-900 text-xs pointer-events-none"></i>
                    <input :type="showPass ? 'text' : 'password'" name="password_confirmation" id="password_confirmation" required
                           placeholder="Nhập lại mật khẩu mới"
                           class="w-full h-11 bg-white border border-slate-200 focus:border-blue-600 focus:ring-blue-600 rounded-xl pl-9 pr-3.5 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 transition-all">
                </div>
            </div>

            <button type="submit"
                    class="auth-btn w-full h-11 bg-blue-600 hover:bg-blue-700 text-white font-extrabold rounded-xl text-sm shadow-md shadow-blue-600/30 flex items-center justify-center transition-colors cursor-pointer">
                <span>Xác nhận</span>
            </button>
        </form>
    </div>

    <div class="pt-1 text-center text-xs text-slate-700 font-medium space-y-2">
        <div>
            <a href="{{ route('login') }}" class="font-bold text-slate-700 hover:text-blue-600">Quay lại</a>
        </div>
    </div>
</div>
@endsection
