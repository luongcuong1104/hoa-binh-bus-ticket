@php
    $useAdminLayout = auth()->user()?->isInternal() && session('active_workspace', 'admin') === 'admin';
@endphp
@extends($useAdminLayout ? 'layouts.admin' : 'layouts.main')

@section('title', 'Thông Báo Hệ Thống - Bến Xe Hòa Bình')
@section('page-title', 'Trung Tâm Thông Báo')

@section($useAdminLayout ? 'admin-content' : 'content')
<div class="{{ $useAdminLayout ? '' : 'py-6 sm:py-8' }}"
     x-data="notificationsPageApp(@js($notificationPayloads ?? []), '{{ url('/thong-bao') }}', '{{ csrf_token() }}')">
    <div class="{{ $useAdminLayout ? 'w-full' : 'w-full px-4 sm:px-6' }} space-y-4">
        <!-- Header -->
        <div class="bg-white rounded-2xl border border-[#DFD9C8] p-4 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <span>Thông Báo Của Bạn</span>
                    @if($unreadCount > 0)
                        <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[11px] font-bold">{{ $unreadCount }} chưa đọc</span>
                    @endif
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Cập nhật trạng thái chuyến xe (sắp khởi hành, đã xuất bến, đã cập bến) và kết quả xử lý yêu cầu hủy đơn.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('notifications.index') }}"
                   class="px-3 py-1.5 rounded-xl border font-bold {{ ($filter ?? 'all') !== 'unread' ? 'bg-[#DFD9C8] text-[#5C4632] border-[#DFD9C8]' : 'bg-[#F9F8F4] border-[#DFD9C8] text-slate-600 hover:bg-[#F3F0E6]' }}">
                    Tất cả
                </a>
                <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                   class="px-3 py-1.5 rounded-xl border font-bold {{ ($filter ?? 'all') === 'unread' ? 'bg-[#DFD9C8] text-[#5C4632] border-[#DFD9C8]' : 'bg-[#F9F8F4] border-[#DFD9C8] text-slate-600 hover:bg-[#F3F0E6]' }}">
                    Chưa đọc ({{ $unreadCount }})
                </a>
                @if($unreadCount > 0)
                    <form action="{{ route('notifications.readAll') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition-colors cursor-pointer">
                            <i class="fa-solid fa-check-double mr-1"></i>Đánh dấu tất cả đã đọc
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Danh sách thông báo -->
        @if($notifications->isEmpty())
            <div class="py-14 px-4 text-center max-w-md mx-auto">
                <h3 class="text-base font-bold text-slate-900">Chưa có thông báo nào</h3>
                <p class="text-xs text-slate-500 mt-1.5">Các thông báo mới về chuyến xe và đơn vé sẽ hiển thị tại đây.</p>
            </div>
        @else
            <div class="space-y-2">
                @foreach($notifications as $item)
                    @php
                        $iconMap = [
                            'trip_upcoming' => ['icon' => 'fa-clock', 'style' => 'background-color: #FEF3C7; color: #B45309; border-color: #FCD34D;'],
                            'trip_departed' => ['icon' => 'fa-bus', 'style' => 'background-color: #EFF6FF; color: #1D4ED8; border-color: #93C5FD;'],
                            'trip_completed' => ['icon' => 'fa-flag-checkered', 'style' => 'background-color: #F5F3FF; color: #6D28D9; border-color: #C4B5FD;'],
                            'cancellation_request' => ['icon' => 'fa-file-signature', 'style' => 'background-color: #FEF3C7; color: #B45309; border-color: #FCD34D;'],
                            'cancel_request_approved' => ['icon' => 'fa-circle-check', 'style' => 'background-color: #ECFDF5; color: #047857; border-color: #6EE7B7;'],
                            'cancel_request_rejected' => ['icon' => 'fa-circle-xmark', 'style' => 'background-color: #FFF1F2; color: #BE123C; border-color: #FDA4AF;'],
                        ];
                        $meta = $iconMap[$item->type] ?? ['icon' => 'fa-bell', 'style' => 'background-color: #F3F0E6; color: #5C4632; border-color: #DFD9C8;'];
                    @endphp
                    <button type="button"
                            @click="openDetail({{ $item->id }})"
                            class="w-full text-left rounded-2xl border p-3.5 sm:px-4 transition-colors flex items-center gap-3 cursor-pointer hover:bg-[#F3F0E6]"
                            :class="!isRead({{ $item->id }}) ? 'bg-[#F9F8F4] border-[#DFD9C8] shadow-2xs' : 'bg-white border-slate-200'">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 flex-shrink-0"
                              x-show="!isRead({{ $item->id }})"
                              title="Chưa đọc"></span>
                        <div class="w-9 h-9 rounded-xl border flex items-center justify-center flex-shrink-0" style="{{ $meta['style'] }}">
                            <i class="fa-solid {{ $meta['icon'] }} text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs sm:text-sm truncate"
                                    :class="!isRead({{ $item->id }}) ? 'font-extrabold text-slate-900' : 'font-semibold text-slate-700'">
                                    {{ $item->title }}
                                </h3>
                                <span class="text-[11px] text-slate-400 flex-shrink-0">{{ $item->created_at?->diffForHumans() }}</span>
                            </div>
                            <div class="flex items-center gap-2 mt-0.5 text-[11px] text-slate-500">
                                <span>Nhấn để xem chi tiết</span>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-xs text-slate-300 flex-shrink-0"></i>
                    </button>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $notifications->links() }}
            </div>
        @endif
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
                           class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold inline-flex items-center gap-1.5">
                            <span>Xem trang liên quan</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
function notificationsPageApp(payloads, baseUrl, csrfToken) {
    return {
        itemsMap: payloads || {},
        detailOpen: false,
        detailItem: null,

        isRead(id) {
            return Boolean(this.itemsMap[id]?.is_read);
        },

        async openDetail(id) {
            const item = this.itemsMap[id];
            if (!item) return;

            if (!item.is_read) {
                item.is_read = true;
                try {
                    await fetch(`${baseUrl}/${id}/doc`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                } catch (e) {}
            }

            this.detailItem = item;
            this.detailOpen = true;
        }
    };
}
</script>
@endsection
