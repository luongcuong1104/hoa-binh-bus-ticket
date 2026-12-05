@extends('layouts.auth')

@section('title', 'Đăng ký | Bến xe Hòa Bình')

@section('auth-content')
<div class="space-y-4" x-data="{ showPass: false }">
    <h1 class="text-xl font-black text-slate-900 text-center">Đăng Ký</h1>

    <form action="{{ route('register.submit') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label for="full_name" class="block text-xs font-bold text-slate-800 mb-1">Họ và tên</label>
            <input type="text" name="full_name" id="full_name" value="{{ old('full_name') }}" required autofocus
                placeholder="Nguyễn Văn A"
                class="w-full h-11 bg-white border border-slate-900 rounded-xl px-3.5 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 transition-all">
        </div>

        <div>
            <label for="email" class="block text-xs font-bold text-slate-800 mb-1">Email</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required
                placeholder="email@example.com"
                class="w-full h-11 bg-white border border-slate-900 rounded-xl px-3.5 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 transition-all">
        </div>

        <div>
            <label for="phone" class="block text-xs font-bold text-slate-800 mb-1">Số điện thoại</label>
            <input type="tel" name="phone" id="phone" value="{{ old('phone') }}" required
                placeholder="0912345678"
                class="w-full h-11 bg-white border border-slate-900 rounded-xl px-3.5 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 transition-all">
        </div>

        <div>
            <label for="password" class="block text-xs font-bold text-slate-800 mb-1">Mật khẩu</label>
            <div class="relative">
                <input :type="showPass ? 'text' : 'password'" name="password" id="password" required
                    placeholder="Ít nhất 4 ký tự"
                    class="w-full h-11 bg-white border border-slate-900 rounded-xl pl-3.5 pr-10 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 transition-all">
                <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 hover:text-slate-900 cursor-pointer">
                    <i class="fa-solid text-xs" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="auth-btn w-full h-11 bg-[#143d6b] hover:bg-[#0f3056] text-white font-bold rounded-xl text-sm shadow-md mt-1 cursor-pointer">
            Đăng Ký
        </button>
    </form>

    <div class="pt-3 border-t border-sky-300/70 text-center text-xs text-slate-700">
        Đã có tài khoản?
        <a href="{{ route('login') }}" class="font-bold text-[#143d6b] hover:underline ml-1">Đăng nhập</a>
    </div>
</div>
@endsection
