@props(['align' => 'right'])
@auth
<div class="relative" x-data="notificationBellApp('{{ route('notifications.latest') }}', '{{ url('/thong-bao') }}', '{{ route('notifications.readAll') }}', '{{ csrf_token() }}')" x-init="init()">
    <button type="button"
            @click="toggle()"
            aria-label="Thông báo"
            class="relative w-10 h-10 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] text-slate-900 border border-[#DFD9C8] shadow-xs flex items-center justify-center transition-colors cursor-pointer">
        <i class="fa-solid fa-bell text-base"></i>
        <span x-show="unreadCount > 0"
              x-text="unreadCount > 99 ? '99+' : unreadCount"
              x-cloak
              class="absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1 rounded-full bg-rose-600 text-white text-[10px] font-black flex items-center justify-center border-2 border-white shadow-xs"></span>
    </button>

    <!-- Dropdown Thông Báo -->
    <div x-show="open"
         x-cloak
         @click.outside="open = false"
         x-transition.opacity
         class="absolute {{ $align === 'left' ? 'left-0' : 'right-0' }} mt-2 w-80 sm:w-96 bg-white rounded-2xl border border-[#DFD9C8] shadow-2xl z-50 overflow-hidden text-xs">
        <div class="px-4 py-3 bg-[#F9F8F4] border-b border-[#DFD9C8] flex items-center justify-between">
            <div class="font-extrabold text-slate-900 flex items-center gap-1.5">
                <i class="fa-solid fa-bell text-[#5C4632]"></i>
                <span>Thông báo</span>
                <span x-show="unreadCount > 0" class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold" x-text="unreadCount"></span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        x-show="unreadCount > 0"
                        @click="markAllRead()"
                        class="bg-transparent border-0 p-0 text-[11px] font-bold text-[#5C4632] hover:underline cursor-pointer">
                    Đọc tất cả
                </button>
                <a href="{{ route('notifications.index') }}" class="text-[11px] font-bold text-slate-600 hover:text-[#5C4632]">
                    Xem tất cả
                </a>
            </div>
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            <template x-if="items.length === 0">
                <div class="p-6 text-center text-slate-500">
                    <i class="fa-regular fa-bell-slash text-lg text-slate-300 mb-1.5 block"></i>
                    <span>Chưa có thông báo nào</span>
                </div>
            </template>

            <template x-for="item in items" :key="item.id">
                <button type="button"
                        @click="openItem(item)"
                        class="w-full text-left px-4 py-3 hover:bg-[#F3F0E6] transition-colors flex items-center gap-2.5 cursor-pointer"
                        :class="!item.is_read ? 'bg-[#F9F8F4]' : 'bg-white'">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 flex-shrink-0"
                          x-show="!item.is_read"
                          title="Chưa đọc"></span>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs truncate"
                             :class="!item.is_read ? 'font-bold text-slate-900' : 'font-medium text-slate-600'"
                             x-text="item.title"></div>
                        <div class="text-[10px] text-slate-400 mt-0.5 flex items-center gap-1.5">
                            <span x-text="item.time_human"></span>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 flex-shrink-0"></i>
                </button>
            </template>
        </div>

        <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 text-center">
            <a href="{{ route('notifications.index') }}" class="text-[11px] font-bold text-sky-700 hover:underline">
                Mở trung tâm thông báo ➔
            </a>
        </div>
    </div>

    <!-- Modal Chi tiết thông báo & Luồng chạy chuyến xe -->
    <template x-teleport="body">
        <div x-show="detailOpen"
             x-cloak
             @keydown.escape.window="detailOpen = false"
             class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]">
            <div @click.outside="detailOpen = false"
                 class="bg-white rounded-2xl border border-sky-200 shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fa-solid fa-check"></i> Đã đọc
                            </span>
                            <span class="text-xs text-slate-400" x-text="detailItem?.created_at_formatted || detailItem?.time_human"></span>
                        </div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900" x-text="detailItem?.title"></h3>
                    </div>
                    <button type="button"
                            @click="detailOpen = false"
                            class="w-8 h-8 rounded-xl border border-slate-200 text-slate-400 hover:text-slate-700 hover:bg-slate-50 flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-sm text-slate-700 leading-relaxed"
                     x-text="detailItem?.message"></div>

                <div x-show="detailItem?.trip_summary">
                    <x-trip-journey-map alpineTripExpr="detailItem?.trip_summary" />
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button"
                            @click="detailOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Đóng
                    </button>
                    <template x-if="detailItem?.link_url">
                        <a :href="detailItem.link_url"
                           class="px-4 py-2 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] text-slate-900 border border-[#DFD9C8] text-xs font-bold inline-flex items-center gap-1.5">
                            <span>Xem trang liên quan</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>

@once
<script>
function notificationBellApp(latestUrl, baseUrl, readAllUrl, csrfToken) {
    return {
        open: false,
        detailOpen: false,
        detailItem: null,
        unreadCount: 0,
        items: [],
        timer: null,

        init() {
            this.fetchLatest();
            this.timer = setInterval(() => this.fetchLatest(), 30000);
        },

        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.fetchLatest();
            }
        },

        async fetchLatest() {
            try {
                const res = await fetch(latestUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const data = await res.json();
                this.unreadCount = Number(data.unread_count || 0);
                this.items = Array.isArray(data.items) ? data.items : [];
            } catch (e) {}
        },

        async openItem(item) {
            if (!item.is_read) {
                item.is_read = true;
                this.unreadCount = Math.max(0, this.unreadCount - 1);
                try {
                    await fetch(`${baseUrl}/${item.id}/doc`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                } catch (e) {}
            }
            this.open = false;
            this.detailItem = item;
            this.detailOpen = true;
        },

        async markAllRead() {
            try {
                await fetch(readAllUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                this.items = this.items.map(i => ({ ...i, is_read: true }));
                this.unreadCount = 0;
            } catch (e) {}
        }
    };
}
</script>
@endonce
@endauth
