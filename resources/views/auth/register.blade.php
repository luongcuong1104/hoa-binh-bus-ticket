@extends('layouts.auth')

@section('title', 'Đăng ký | Bến xe Hòa Bình')
@section('card_style', 'background: #ffffff; border-width: 0; box-shadow: 0 24px 55px -12px rgba(15, 23, 42, 0.22);')
@section('brand_text_class', 'text-slate-800')

@section('auth-content')
<div class="space-y-4" style="margin-top: 4px;" x-data="{ showPass: false }">
    <h1 class="text-2xl font-black text-blue-600 tracking-tight text-center">Đăng ký tài khoản</h1>

    <div class="rounded-2xl border-0 p-5 shadow-[0_14px_38px_-4px_rgba(15,23,42,0.28),0_4px_12px_rgba(15,23,42,0.14)] space-y-4 bg-white">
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

        <form action="{{ route('register.submit') }}" method="POST" class="space-y-3.5">
            @csrf

            <div>
                <label for="full_name" class="block text-xs font-bold text-slate-800 mb-1">Họ và tên</label>
                <div class="relative">
                    <i class="fa-solid fa-id-card absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-900 text-xs pointer-events-none" aria-hidden="true"></i>
                    <input type="text" name="full_name" id="full_name" value="{{ old('full_name') }}" required autofocus
                           placeholder="Nguyễn Văn A"
                           class="w-full h-11 bg-white border border-slate-200 focus:border-blue-600 focus:ring-blue-600 rounded-xl pl-9 pr-3.5 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 transition-all">
                </div>
            </div>

            <div>
                <label for="email" class="block text-xs font-bold text-slate-800 mb-1">Email</label>
                <div class="relative">
                    <i class="fa-solid fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-900 text-xs pointer-events-none" aria-hidden="true"></i>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required
                           placeholder="email@example.com"
                           class="w-full h-11 bg-white border border-slate-200 focus:border-blue-600 focus:ring-blue-600 rounded-xl pl-9 pr-3.5 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 transition-all">
                </div>
            </div>

            <div>
                <label for="phone" class="block text-xs font-bold text-slate-800 mb-1">Số điện thoại</label>
                <div class="relative">
                    <i class="fa-solid fa-phone absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-900 text-xs pointer-events-none" aria-hidden="true"></i>
                    <input type="tel" name="phone" id="phone" value="{{ old('phone') }}" required
                           placeholder="0912345678"
                           class="w-full h-11 bg-white border border-slate-200 focus:border-blue-600 focus:ring-blue-600 rounded-xl pl-9 pr-3.5 text-sm font-mono font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 transition-all">
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-slate-800 mb-1">Mật khẩu</label>
                <div class="relative">
                    <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-900 text-xs pointer-events-none" aria-hidden="true"></i>
                    <input :type="showPass ? 'text' : 'password'" name="password" id="password" required
                           placeholder="Ít nhất 4 ký tự"
                           class="w-full h-11 bg-white border border-slate-200 focus:border-blue-600 focus:ring-blue-600 rounded-xl pl-9 pr-10 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 transition-all">
                    <button type="button" @click="showPass = !showPass"
                            :aria-label="showPass ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-500 hover:text-blue-600 cursor-pointer">
                        <i class="fa-solid text-xs" :class="showPass ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="auth-btn w-full h-11 bg-blue-600 hover:bg-blue-700 text-white font-extrabold rounded-xl text-sm shadow-md shadow-blue-600/30 flex items-center justify-center gap-2 mt-1 transition-colors cursor-pointer">
                <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                <span>Đăng ký</span>
            </button>
        </form>
    </div>

    <div class="pt-1 text-center text-xs text-slate-700 font-medium space-y-2">
        <div>
            Đã có tài khoản?
            <a href="{{ route('login') }}" class="font-extrabold text-blue-600 hover:text-blue-700 hover:underline ml-1 transition-colors">Đăng nhập</a>
        </div>
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 font-bold text-slate-700 hover:text-blue-600 transition-colors">
                <i class="fa-solid fa-arrow-left text-[11px]" aria-hidden="true"></i>
                <span>Quay về trang chủ</span>
            </a>
        </div>
    </div>
</div>
@endsection
