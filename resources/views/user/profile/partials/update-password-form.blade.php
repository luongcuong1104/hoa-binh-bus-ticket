<section x-data="profilePasswordOtp('{{ route('password.send_otp') }}', '{{ csrf_token() }}')">
    <header class="flex items-center gap-3 pb-5 border-b border-[#DFD9C8]">
        <div class="w-10 h-10 rounded-xl bg-[#F3F0E6] text-[#5C4632] border border-[#DFD9C8] flex items-center justify-center text-base">
            <i class="fa-solid fa-key"></i>
        </div>
        <div>
            <h2 class="text-base sm:text-lg font-black text-slate-900">
                Đổi Mật Khẩu
            </h2>
            <p class="text-xs text-slate-500">
                @if(auth()->user()->isInternal())
                    Nhập mật khẩu hiện tại và mật khẩu mới để cập nhật tài khoản nội bộ.
                @else
                    Yêu cầu nhập mật khẩu hiện tại và xác thực mã OTP gửi về Email tài khoản.
                @endif
            </p>
        </div>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                Mật khẩu hiện tại
            </label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400 text-sm">
                    <i class="fa-solid fa-lock"></i>
                </span>
                <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                    class="w-full pl-10 pr-4 py-2.5 bg-white border border-[#DFD9C8] rounded-xl text-sm font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#5C4632]/20 focus:border-[#5C4632] transition-all"
                    placeholder="••••••••" />
            </div>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="update_password_password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Mật khẩu mới
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400 text-sm">
                        <i class="fa-solid fa-shield-halved"></i>
                    </span>
                    <input id="update_password_password" name="password" type="password" autocomplete="new-password"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-[#DFD9C8] rounded-xl text-sm font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#5C4632]/20 focus:border-[#5C4632] transition-all"
                        placeholder="Tối thiểu 4 ký tự" />
                </div>
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
            </div>

            <div>
                <label for="update_password_password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Xác nhận mật khẩu mới
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400 text-sm">
                        <i class="fa-solid fa-check-double"></i>
                    </span>
                    <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-[#DFD9C8] rounded-xl text-sm font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#5C4632]/20 focus:border-[#5C4632] transition-all"
                        placeholder="Nhập lại mật khẩu mới" />
                </div>
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
            </div>
        </div>

        <!-- Xác thực OTP Email (chỉ dành cho tài khoản khách hàng) -->
        @if(!auth()->user()->isInternal())
        <div class="rounded-2xl bg-sky-50/70 p-4 space-y-2.5 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="update_password_otp" class="block text-xs font-bold text-slate-800 uppercase tracking-wider">
                    Mã OTP xác thực Email
                </label>
                <span class="text-[11px] text-slate-500 font-medium">
                    Email: <strong class="text-sky-700">{{ auth()->user()->email ?: 'Chưa cập nhật' }}</strong>
                </span>
            </div>

            <div class="flex flex-col sm:flex-row gap-2.5">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400 text-sm">
                        <i class="fa-solid fa-shield-check"></i>
                    </span>
                    <input id="update_password_otp" name="otp" type="text" inputmode="numeric" maxlength="6" x-model="otp"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-sky-200 rounded-xl text-sm font-mono font-black tracking-widest text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500 transition-all"
                        placeholder="Nhập 6 số OTP" />
                </div>
                <button type="button" @click="sendOtp()" :disabled="sending || cooldown > 0"
                        class="px-4 py-2.5 rounded-xl bg-white hover:bg-sky-100 border border-sky-200 text-sky-700 font-bold text-xs shadow-2xs transition-colors flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer whitespace-nowrap">
                    <i class="fa-solid" :class="sending ? 'fa-spinner fa-spin' : 'fa-paper-plane'"></i>
                    <span x-text="cooldown > 0 ? 'Gửi lại (' + cooldown + 's)' : 'Lấy mã OTP'"></span>
                </button>
            </div>

            <template x-if="otpMessage">
                <p class="text-xs font-semibold flex items-center gap-1.5"
                   :class="otpOk ? 'text-emerald-700' : 'text-rose-600'">
                    <i class="fa-solid" :class="otpOk ? 'fa-circle-check' : 'fa-circle-exclamation'"></i>
                    <span x-text="otpMessage"></span>
                </p>
            </template>

            <x-input-error :messages="$errors->updatePassword->get('otp')" class="mt-1" />
        </div>
        @endif

        <div class="flex items-center justify-end gap-4 pt-2">
            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 3000)"
                    class="text-xs font-bold text-emerald-600 flex items-center gap-1.5"
                >
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Mật khẩu đã được cập nhật!</span>
                </p>
            @endif

            <button type="submit" class="px-6 py-2.5 btn-sky-pink rounded-xl font-bold text-sm transition-all cursor-pointer">
                Cập nhật mật khẩu
            </button>
        </div>
    </form>
</section>

<script>
function profilePasswordOtp(sendUrl, csrfToken) {
    return {
        otp: '',
        sending: false,
        cooldown: 0,
        otpMessage: '',
        otpOk: false,
        demoOtp: '',
        timer: null,
        async sendOtp() {
            if (this.sending || this.cooldown > 0) return;
            this.sending = true;
            this.otpMessage = '';
            try {
                const res = await fetch(sendUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await res.json();
                this.otpOk = Boolean(res.ok && data.ok);
                this.otpMessage = data.message || (this.otpOk ? 'Đã gửi mã OTP.' : 'Không thể gửi mã OTP.');
                if (data.demo_otp) this.demoOtp = data.demo_otp;
                if (this.otpOk) {
                    this.cooldown = 60;
                    clearInterval(this.timer);
                    this.timer = setInterval(() => {
                        if (this.cooldown > 0) this.cooldown--;
                        else clearInterval(this.timer);
                    }, 1000);
                }
            } catch (e) {
                this.otpOk = false;
                this.otpMessage = 'Có lỗi kết nối khi gửi mã OTP.';
            } finally {
                this.sending = false;
            }
        }
    };
}
</script>
