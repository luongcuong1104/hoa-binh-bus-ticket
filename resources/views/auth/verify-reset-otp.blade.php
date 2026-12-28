@extends('layouts.auth')

@section('title', 'Xác thực OTP | Bến xe Hòa Bình')
@section('card_style', 'background: #ffffff; border-width: 0; box-shadow: 0 24px 55px -12px rgba(15, 23, 42, 0.22);')
@section('brand_text_class', 'text-slate-800')

@section('auth-content')
<div class="space-y-4" style="margin-top: 4px;" x-data="verifyResetOtpForm()">
    <h1 class="text-2xl font-black text-blue-600 tracking-tight text-center">Xác thực mã OTP</h1>

    <div class="rounded-2xl border-0 p-5 shadow-[0_14px_38px_-4px_rgba(15,23,42,0.28),0_4px_12px_rgba(15,23,42,0.14)] space-y-4 bg-white">
        <div class="text-center space-y-1.5">
            <p class="text-base text-slate-700 font-semibold">
                Nhập mã OTP 6 chữ số đã gửi về Email:
            </p>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-slate-100 text-xs font-bold text-blue-700">
                <i class="fa-regular fa-envelope text-slate-500"></i>
                <span>{{ $email }}</span>
            </div>
        </div>

        @if(session('status') === 'otp-sent')
            <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span>Mã OTP mới đã được gửi về hộp thư của bạn.</span>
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

        <form action="{{ route('password.verify.submit') }}" method="POST" class="space-y-3.5">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            <input type="hidden" name="otp" :value="digits.join('')">

            <div class="py-1">
                <div class="flex justify-center gap-2" @paste.prevent="handlePaste($event)">
                    <template x-for="(digit, index) in digits" :key="index">
                        <input type="text" inputmode="numeric" maxlength="1"
                               x-model="digits[index]"
                               :id="'reset-otp-' + index"
                               @input="onInput(index, $event)"
                               @keydown.backspace="onBackspace(index, $event)"
                               class="w-10 h-11 text-center text-lg font-black font-mono rounded-xl border border-slate-200 bg-slate-50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none transition-all">
                    </template>
                </div>
            </div>

            <button type="submit" form="resend-otp-form" :disabled="cooldown > 0"
                    class="w-full py-2.5 px-4 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 disabled:opacity-60 disabled:cursor-not-allowed text-slate-700 font-bold text-xs transition-colors flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-paper-plane text-blue-600"></i>
                <span x-text="cooldown > 0 ? 'Gửi lại mã sau ' + cooldown + 's' : 'Gửi lại mã OTP mới'">Gửi lại mã OTP mới</span>
            </button>

            <button type="submit" :disabled="digits.join('').length < 6"
                    class="auth-btn w-full h-11 bg-blue-600 hover:bg-blue-700 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-extrabold rounded-xl text-sm shadow-md shadow-blue-600/30 flex items-center justify-center transition-colors cursor-pointer">
                <span>Xác nhận</span>
            </button>
        </form>

        <form id="resend-otp-form" method="POST" action="{{ route('password.resend') }}" class="hidden">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
        </form>
    </div>

    <div class="pt-1 text-center text-xs text-slate-700 font-medium space-y-2">
        <div>
            <a href="{{ route('login') }}" class="font-bold text-slate-700 hover:text-blue-600">Quay lại</a>
        </div>
    </div>
</div>

<script>
function verifyResetOtpForm() {
    return {
        digits: ['', '', '', '', '', ''],
        cooldown: 60,
        init() {
            const timer = setInterval(() => {
                if (this.cooldown > 0) this.cooldown--;
                else clearInterval(timer);
            }, 1000);
            this.$nextTick(() => document.getElementById('reset-otp-0')?.focus());
        },
        onInput(index, e) {
            const val = e.target.value.replace(/\D/g, '');
            this.digits[index] = val ? val[0] : '';
            if (val && index < 5) document.getElementById('reset-otp-' + (index + 1))?.focus();
        },
        onBackspace(index) {
            if (!this.digits[index] && index > 0) document.getElementById('reset-otp-' + (index - 1))?.focus();
        },
        handlePaste(e) {
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (!pasted) return;
            for (let i = 0; i < 6; i++) this.digits[i] = pasted[i] || '';
            document.getElementById('reset-otp-' + Math.min(pasted.length, 5))?.focus();
        }
    };
}
</script>
@endsection
