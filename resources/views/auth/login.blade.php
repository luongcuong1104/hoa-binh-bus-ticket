@extends('layouts.auth')

@section('title', 'Đăng nhập | Bến xe Hòa Bình')

@section('auth-content')
<div class="space-y-4" x-data="{ showPass: false }">
    <h1 class="text-xl font-black text-slate-900 text-center">Đăng Nhập</h1>

    <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label for="login" class="block text-xs font-bold text-slate-800 mb-1">Email hoặc SĐT</label>
            <input type="text" name="login" id="login" value="{{ old('login') }}" required autofocus
                placeholder="Email hoặc SĐT"
                class="w-full h-11 bg-white border border-slate-900 rounded-xl px-3.5 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 transition-all">
        </div>

        <div>
            <label for="password" class="block text-xs font-bold text-slate-800 mb-1">Mật khẩu</label>
            <div class="relative">
                <input :type="showPass ? 'text' : 'password'" name="password" id="password" required
                    placeholder="Nhập mật khẩu"
                    class="w-full h-11 bg-white border border-slate-900 rounded-xl pl-3.5 pr-11 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 transition-all">
                <button type="button" @click="showPass = !showPass"
                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-900 cursor-pointer">
                    <i class="fa-solid" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                </button>
            </div>
        </div>

        <label class="inline-flex items-center gap-2 cursor-pointer text-xs text-slate-700 font-medium select-none">
            <input type="checkbox" name="remember" class="rounded border-slate-900 text-[#143d6b] focus:ring-[#143d6b]">
            <span>Ghi nhớ đăng nhập</span>
        </label>

        <button type="submit" class="auth-btn w-full h-11 bg-[#143d6b] hover:bg-[#0f3056] text-white font-bold rounded-xl text-sm shadow-md cursor-pointer">
            Đăng Nhập
        </button>
    </form>

    <div class="pt-3 border-t border-sky-300/70 text-center text-xs text-slate-700">
        Chưa có tài khoản?
        <a href="{{ route('register') }}" class="font-bold text-[#143d6b] hover:underline ml-1">Đăng ký</a>
    </div>
</div>
@endsection
