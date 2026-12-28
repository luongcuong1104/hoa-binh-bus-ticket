@php
    $useAdminLayout = auth()->user()?->isInternal() && session('active_workspace', 'admin') === 'admin';
@endphp
@extends($useAdminLayout ? 'layouts.admin' : 'layouts.main')

@section('title', 'Đổi mật khẩu - Bến Xe Khách Hòa Bình')
@section('page-title', 'Đổi mật khẩu')

@section($useAdminLayout ? 'admin-content' : 'content')
<div class="{{ $useAdminLayout ? 'py-4' : 'py-10 sm:py-14' }}">
    <div class="w-full max-w-2xl mx-auto px-4 space-y-6">
        <div>
            <h1 class="font-black text-[#5C4632] tracking-tight" style="font-size: 1.875rem; line-height: 1.2;">Đổi mật khẩu</h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1.5">
                {{ auth()->user()->isInternal() ? 'Cập nhật mật khẩu mới cho tài khoản nội bộ' : 'Cập nhật mật khẩu mới có xác thực OTP qua Email' }}
            </p>
        </div>

        <div class="bg-white rounded-3xl border border-[#DFD9C8] p-6 sm:p-8 shadow-[0_14px_38px_-12px_rgba(15,23,42,0.12)]">
            @include('user.profile.partials.update-password-form')
        </div>
    </div>
</div>
@endsection
