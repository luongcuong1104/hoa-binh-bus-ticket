<section>
    <header class="flex items-center gap-3 pb-5 border-b border-sky-100">
        <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-base">
            <i class="fa-solid fa-address-card"></i>
        </div>
        <div>
            <h2 class="text-base sm:text-lg font-black text-slate-900">
                Thông Tin Cá Nhân
            </h2>
            <p class="text-xs text-slate-500">
                Cập nhật họ tên, số điện thoại và địa chỉ email liên hệ nhận vé điện tử.
            </p>
        </div>
    </header>

    @if (Route::has('verification.send'))
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>
    @endif

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Full Name -->
            <div class="sm:col-span-2">
                <label for="full_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Họ và tên <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-sky-500 text-sm">
                        <i class="fa-solid fa-user"></i>
                    </span>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $user->full_name) }}" required autofocus autocomplete="name"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-sky-200 rounded-xl text-sm font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent transition-all"
                        placeholder="Nhập họ và tên đầy đủ" />
                </div>
                <x-input-error class="mt-1.5" :messages="$errors->get('full_name')" />
            </div>

            <!-- Phone -->
            <div>
                <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Số điện thoại <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-sky-500 text-sm">
                        <i class="fa-solid fa-phone"></i>
                    </span>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" required autocomplete="tel"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-sky-200 rounded-xl text-sm font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent transition-all"
                        placeholder="0912 345 678" />
                </div>
                <x-input-error class="mt-1.5" :messages="$errors->get('phone')" />
            </div>

            <!-- Email -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Địa chỉ Email
                    </label>
                    @if($user->email)
                        @if($user->hasVerifiedEmail())
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                <i class="fa-solid fa-circle-check"></i> Đã xác minh
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-600 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">
                                <i class="fa-solid fa-clock"></i> Chờ xác minh
                            </span>
                        @endif
                    @endif
                </div>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400 text-sm">
                        <i class="fa-solid fa-envelope"></i>
                    </span>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="username"
                        @if($user->email && $user->hasVerifiedEmail()) readonly @endif
                        class="w-full pl-10 pr-4 py-2.5 {{ ($user->email && $user->hasVerifiedEmail()) ? 'bg-slate-100 text-slate-500 cursor-not-allowed border-slate-200' : 'bg-white text-slate-800 border-sky-200 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-transparent' }} border rounded-xl text-sm font-semibold placeholder-slate-400 focus:outline-none transition-all"
                        placeholder="name@example.com" />
                </div>
                @if($user->email && $user->hasVerifiedEmail())
                    <p class="mt-1 text-[11px] text-slate-500">Email đã xác minh, không thể thay đổi để đảm bảo bảo mật tài khoản.</p>
                @endif
                <x-input-error class="mt-1.5" :messages="$errors->get('email')" />
            </div>
        </div>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                <p>
                    {{ __('Email của bạn chưa được xác thực.') }}
                    @if (Route::has('verification.send'))
                    <button form="send-verification" class="underline font-bold text-amber-900 hover:text-amber-700 ml-1">
                        {{ __('Bấm vào đây để gửi lại email xác thực.') }}
                    </button>
                    @endif
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p class="mt-1.5 font-bold text-emerald-700">
                        {{ __('Một liên kết xác thực mới đã được gửi đến email của bạn.') }}
                    </p>
                @endif
            </div>
        @endif

        <div class="flex items-center gap-4 pt-2">
            <button type="submit" class="px-5 py-2.5 btn-sky-pink text-white rounded-xl font-bold text-xs shadow-md shadow-sky-500/20 transition-all flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Lưu thay đổi</span>
            </button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 3000)"
                    class="text-xs font-bold text-emerald-600 flex items-center gap-1.5"
                >
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Đã lưu thành công!</span>
                </p>
            @endif
        </div>
    </form>
</section>
