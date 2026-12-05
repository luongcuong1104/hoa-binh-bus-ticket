@extends('layouts.auth')

@section('title', 'Đăng nhập nội bộ | Bến xe Hòa Bình')
@section('card_style', 'background-color: #fed7aa; border-color: #fb923c;')
@section('brand_text_class', 'text-slate-900')

@section('auth-content')
<div class="space-y-4" x-data="{ showPass: false }">
    <h1 class="text-xl font-black text-slate-900 text-center">Đăng Nhập Nội Bộ</h1>

    <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label for="username" class="block text-xs font-bold text-slate-800 mb-1">Tên đăng nhập</label>
            <input type="text" name="username" id="username" value="{{ old('username') }}" required autofocus
                placeholder="Nhập tên đăng nhập"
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

        <button type="submit" class="auth-btn w-full h-11 bg-orange-600 hover:bg-orange-700 text-white font-bold rounded-xl text-sm shadow-md cursor-pointer">
            Đăng Nhập
        </button>
    </form>
</div>
@endsection
