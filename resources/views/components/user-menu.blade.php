@auth
@php
    $fullName = trim((string) (auth()->user()->full_name ?? 'User'));
    $words = preg_split('/\s+/u', $fullName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($words) >= 2) {
        $initials = mb_strtoupper(mb_substr($words[0], 0, 1, 'UTF-8') . mb_substr($words[count($words) - 1], 0, 1, 'UTF-8'), 'UTF-8');
    } else {
        $initials = mb_strtoupper(mb_substr($fullName, 0, 2, 'UTF-8'), 'UTF-8');
    }
@endphp
<div class="relative" x-data="{ userOpen: false }" @click.outside="userOpen = false" @keydown.escape.window="userOpen = false">
    <button type="button"
            @click="userOpen = !userOpen"
            :aria-expanded="userOpen.toString()"
            aria-haspopup="true"
            title="{{ $fullName }}"
            aria-label="Mở menu tài khoản"
            class="w-10 h-10 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] text-slate-900 border border-[#DFD9C8] font-black text-xs tracking-wider flex items-center justify-center shadow-2xs transition-colors cursor-pointer flex-shrink-0">
        {{ $initials ?: 'U' }}
    </button>

    <div x-show="userOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
         class="absolute right-0 top-full mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-200 py-1.5 z-50 text-xs">
        <div class="px-3.5 py-2 border-b border-slate-100 mb-1">
            <div class="font-extrabold text-slate-900 truncate">{{ $fullName }}</div>
            <div class="text-[10px] font-bold text-sky-700 uppercase">{{ auth()->user()->role_label }}</div>
        </div>
        <a href="{{ route('home') }}" class="flex items-center px-3.5 py-2.5 text-slate-700 hover:bg-[#F9F8F4] font-semibold">
            <i class="fa-solid fa-house w-4 mr-2 text-slate-400"></i>
            <span>Trang chủ</span>
        </a>
        <a href="{{ route('profile.edit') }}" class="flex items-center px-3.5 py-2.5 text-slate-700 hover:bg-[#F9F8F4] font-semibold">
            <i class="fa-solid fa-user-pen w-4 mr-2 text-slate-400"></i>
            <span>Tài khoản</span>
        </a>
        <a href="{{ route('profile.password') }}" class="flex items-center px-3.5 py-2.5 text-slate-700 hover:bg-[#F9F8F4] font-semibold">
            <i class="fa-solid fa-key w-4 mr-2 text-slate-400"></i>
            <span>Đổi mật khẩu</span>
        </a>
        <div class="border-t border-slate-100 my-1"></div>
        <form method="POST" action="{{ route('logout') }}" class="m-0">
            @csrf
            <button type="submit" class="w-full text-left flex items-center px-3.5 py-2.5 text-rose-600 hover:bg-rose-50 font-bold cursor-pointer">
                <i class="fa-solid fa-arrow-right-from-bracket w-4 mr-2"></i>
                <span>Đăng xuất</span>
            </button>
        </form>
    </div>
</div>
@else
<div class="flex items-center gap-2 text-xs">
    <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold shadow-2xs transition-colors">
        Đăng nhập
    </a>
    <a href="{{ route('register') }}" class="hidden sm:inline-flex px-3.5 py-2 rounded-xl bg-white hover:bg-sky-50 text-slate-800 border border-slate-200 font-bold transition-colors">
        Đăng ký
    </a>
</div>
@endauth
