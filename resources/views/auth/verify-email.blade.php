@extends('layouts.auth')

@section('title', 'Xác minh Email | Bến xe Hòa Bình')
@section('card_style', 'background: #ffffff; border-width: 0; box-shadow: 0 24px 55px -12px rgba(15, 23, 42, 0.22);')
@section('brand_text_class', 'text-slate-800')

@section('auth-content')
<div class="space-y-4" style="margin-top: 4px;" x-data="otpVerification()">
    <h1 class="text-2xl font-black text-blue-600 tracking-tight text-center">Xác minh Email</h1>

    <div class="rounded-2xl border-0 p-5 shadow-[0_14px_38px_-4px_rgba(15,23,42,0.28),0_4px_12px_rgba(15,23,42,0.14)] space-y-4 bg-white">
        <div class="text-center space-y-1.5">
            <p class="text-xs font-medium text-slate-600 leading-relaxed">
                Chúng tôi đã gửi mã OTP gồm 6 chữ số tới:
            </p>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-slate-100 text-xs font-bold text-blue-700">
                <i class="fa-regular fa-envelope text-slate-500"></i>
                <span>{{ auth()->user()->email }}</span>
            </div>
        </div>

        @if(session('status') === 'verification-link-sent')
            <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span>Mã OTP xác minh mới đã được gửi tới Email của bạn.</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center gap-2 font-semibold">
                <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Form nhập 6 số OTP -->
        <form method="POST" action="{{ route('verification.otp') }}" @submit="prepareOtp()" class="space-y-4">
            @csrf
            <input type="hidden" name="otp" :value="digits.join('')">

            <div class="flex justify-center gap-2" @paste.prevent="handlePaste($event)">
                <template x-for="(digit, index) in digits" :key="index">
                    <input type="text" inputmode="numeric" maxlength="1"
                        x-model="digits[index]"
                        :id="'otp-' + index"
                        @input="onInput(index, $event)"
                        @keydown.backspace="onBackspace(index, $event)"
                        class="w-10 h-12 text-center text-xl font-black font-mono rounded-xl border border-slate-200 bg-slate-50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition-all">
                </template>
            </div>

            <button type="submit" :disabled="digits.join('').length < 6"
                class="auth-btn w-full h-11 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-extrabold text-sm shadow-md shadow-blue-600/30 flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-shield-check"></i>
                <span>Xác nhận mã OTP</span>
            </button>
        </form>

        <!-- Gửi lại mã -->
        <div class="space-y-2 pt-1">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" :disabled="cooldown > 0"
                    class="w-full py-2.5 px-4 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 disabled:opacity-60 disabled:cursor-not-allowed text-slate-700 font-bold text-xs transition-colors flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-paper-plane text-blue-600"></i>
                    <span x-text="cooldown > 0 ? 'Gửi lại mã sau ' + cooldown + 's' : 'Gửi lại mã xác minh mới'">Gửi lại mã xác minh mới</span>
                </button>
            </form>
        </div>

        <!-- Footer actions -->
        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
            <form method="POST" action="{{ route('verification.change_email') }}" data-no-confirm>
                @csrf
                <button type="submit" class="text-slate-500 hover:text-blue-600 font-semibold flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-pen"></i> Đổi Email khác
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-rose-600 hover:text-rose-700 font-bold hover:underline flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i> Đăng xuất
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function otpVerification() {
    return {
        digits: ['', '', '', '', '', ''],
        cooldown: 60,
        init() {
            const timer = setInterval(() => {
                if (this.cooldown > 0) this.cooldown--;
                else clearInterval(timer);
            }, 1000);
            this.$nextTick(() => document.getElementById('otp-0')?.focus());
        },
        onInput(index, e) {
            const val = e.target.value.replace(/\D/g, '');
            this.digits[index] = val ? val[0] : '';
            if (val && index < 5) {
                document.getElementById('otp-' + (index + 1))?.focus();
            }
        },
        onBackspace(index, e) {
            if (!this.digits[index] && index > 0) {
                document.getElementById('otp-' + (index - 1))?.focus();
            }
        },
        handlePaste(e) {
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (!pasted) return;
            for (let i = 0; i < 6; i++) {
                this.digits[i] = pasted[i] || '';
            }
            const nextIdx = Math.min(pasted.length, 5);
            document.getElementById('otp-' + nextIdx)?.focus();
        },
        prepareOtp() {}
    }
}
</script>
@endsection
