@extends(auth()->user()?->isInternal() ? 'layouts.admin' : 'layouts.main')

@section('title', 'Quản Lý Vé Cá Nhân - Bến Xe Hòa Bình')
@section('page-title', 'Quản Lý Vé Cá Nhân')

@section(auth()->user()?->isInternal() ? 'admin-content' : 'content')
<div class="{{ auth()->user()?->isInternal() ? '' : 'bg-slate-100 min-h-screen py-6 sm:py-8' }}" x-data="myTicketsApp()">
    <div class="{{ auth()->user()?->isInternal() ? 'max-w-7xl mx-auto' : 'max-w-7xl mx-auto px-2 sm:px-4 lg:px-6' }}">

        <!-- Breadcrumb & Tiêu đề -->
        <div class="pb-4 border-b border-slate-200 mb-5 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <nav class="flex text-xs text-slate-500 mb-1 space-x-2">
                    <a href="{{ route('home') }}" class="hover:text-blue-600">Trang chủ</a>
                    <span>/</span>
                    <span class="text-slate-800 font-semibold">Quản lý vé cá nhân</span>
                </nav>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-ticket-simple text-blue-600"></i>
                    <span>Quản Lý Vé Cá Nhân</span>
                </h1>
                <p class="text-xs text-slate-500 mt-1">Danh sách các đơn đặt vé của bạn. Bấm "Xem vé" để xem chi tiết, sơ đồ ghế và mã QR soát vé.</p>
            </div>

            <!-- Tabs lọc trạng thái trực quan -->
            @php $activeTab = $tab ?? 'all'; @endphp
            <div class="flex flex-wrap items-center gap-1.5 bg-white p-1.5 rounded-2xl border border-slate-200 shadow-2xs text-xs">
                <a href="{{ route('booking.my-bookings', ['tab' => 'all']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold transition-all flex items-center gap-1.5 {{ $activeTab === 'all' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>Tất cả</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $counts['all'] ?? $bookings->total() }}</span>
                </a>
                <a href="{{ route('booking.my-bookings', ['tab' => 'upcoming']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold transition-all flex items-center gap-1.5 {{ $activeTab === 'upcoming' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>Sắp đi</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'upcoming' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $counts['upcoming'] ?? 0 }}</span>
                </a>
                <a href="{{ route('booking.my-bookings', ['tab' => 'cancelled']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold transition-all flex items-center gap-1.5 {{ $activeTab === 'cancelled' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>Đã hủy</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'cancelled' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $counts['cancelled'] ?? 0 }}</span>
                </a>
            </div>
        </div>

        @if($bookings->isEmpty())
            <!-- Ngoại lệ 2a: Chưa có đơn đặt vé nào -->
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center max-w-lg mx-auto shadow-sm my-6">
                <div class="w-14 h-14 rounded-full bg-blue-50 text-blue-500 mx-auto flex items-center justify-center text-2xl mb-3">
                    <i class="fa-solid fa-ticket-simple"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900">Bạn chưa có lịch sử đặt vé nào</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                    Tài khoản của bạn hiện chưa có đơn đặt vé nào trên hệ thống Bến xe Hòa Bình.
                </p>
                <div class="mt-5">
                    <a href="{{ route('trips.search') }}" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition-all">
                        <i class="fa-solid fa-bus"></i>
                        <span>Tra cứu chuyến xe ngay</span>
                    </a>
                </div>
            </div>
        @else
            <!-- Bảng danh sách đơn đặt vé: Hiển thị vừa vặn trọn vẹn màn hình không cần thanh cuộn ngang -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left text-xs border-collapse table-auto">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                            <th class="py-3 px-3">Mã đơn</th>
                            <th class="py-3 px-3">Tuyến xe</th>
                            <th class="py-3 px-2">Khởi hành</th>
                            <th class="py-3 px-2 text-center">Ghế</th>
                            <th class="py-3 px-3 text-right">Tổng tiền</th>
                            <th class="py-3 px-2 text-center">Trạng thái</th>
                            <th class="py-3 px-3 text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach($bookings as $booking)
                            @php
                                $trip = $booking->trip;
                                $route = $trip?->route;
                                $departureTime = $trip ? \Carbon\Carbon::parse($trip->departure_time) : null;
                                $cancellationDeadline = $departureTime ? $departureTime->copy()->subHours(2) : null;
                                $canCancelByTime = $cancellationDeadline && \Carbon\Carbon::now()->lessThan($cancellationDeadline);
                                $isBookingCancelled = $booking->payment_status === 'cancelled';
                                $tickets = $booking->tickets;
                                $seatsCount = $tickets->count();
                                
                                $activeTickets = $tickets->where('status', '!=', 'cancelled');
                                $hasUsedTicket = $tickets->whereIn('status', ['used', 'completed'])->isNotEmpty();
                                $canCancelBooking = !$isBookingCancelled && $activeTickets->isNotEmpty() && !$hasUsedTicket && $canCancelByTime;
                                
                                // Danh sách ghế dạng ngắn gọn: A01, A02
                                $seatCodes = $tickets->map(fn($t) => $t->tripSeat?->seat_code)->filter()->implode(', ');
                            @endphp
                            <tr class="hover:bg-blue-100/90 dark:hover:bg-white dark:hover:text-slate-900 transition-colors">
                                <!-- Mã đơn đặt -->
                                <td class="py-3 px-3 font-mono font-bold text-xs text-blue-700">
                                    #{{ $booking->booking_code }}
                                </td>

                                <!-- Tuyến xe ngắn gọn -->
                                <td class="py-3 px-3 font-bold text-slate-900 text-xs">
                                    {{ $route?->origin ?? 'Hòa Bình' }} ➔ {{ $route?->destination ?? '---' }}
                                </td>

                                <!-- Khởi hành -->
                                <td class="py-3 px-2">
                                    <span class="font-bold text-slate-800 text-xs">{{ $departureTime ? $departureTime->format('H:i') : '--:--' }}</span>
                                    <span class="text-slate-500 text-[10px] block sm:inline">{{ $departureTime ? $departureTime->format('d/m') : '' }}</span>
                                </td>

                                <!-- Ghế đặt -->
                                <td class="py-3 px-2 text-center">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded font-mono font-bold text-[11px] border bg-blue-50 text-blue-800 border-blue-200">
                                        {{ $seatCodes ?: '---' }}
                                    </span>
                                    <span class="text-[10px] text-slate-400 block sm:inline">({{ $seatsCount }} vé)</span>
                                </td>

                                <!-- Tổng tiền -->
                                <td class="py-3 px-3 text-right font-extrabold text-xs text-rose-600">
                                    {{ number_format($booking->total_amount, 0, ',', '.') }}đ
                                </td>

                                <!-- Trạng thái: Hiển thị đầy đủ không viết tắt -->
                                <td class="py-3 px-2 text-center whitespace-nowrap">
                                    @if($booking->payment_status === 'paid')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                            Đã thanh toán
                                        </span>
                                    @elseif($isBookingCancelled)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">
                                            Đã hủy vé
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">
                                            Chờ thanh toán
                                        </span>
                                    @endif
                                </td>

                                <!-- Thao tác: Xem vé / Hủy vé -->
                                <td class="py-3 px-3 text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <!-- Nút Xem vé: Mở trang chi tiết vé đầy đủ -->
                                        <a href="{{ route('booking.ticket', $booking->booking_code) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] transition-colors shadow-xs"
                                           title="Xem chi tiết vé, số xe, mã QR">
                                            <i class="fa-solid fa-eye text-[10px]"></i>
                                            <span>Xem</span>
                                        </a>

                                        <!-- Nút Hủy vé -->
                                        @if($canCancelBooking)
                                            <button type="button"
                                                    @click="openCancelModal('{{ $booking->id }}', 'booking', '{{ $booking->booking_code }}', 'Đơn #{{ $booking->booking_code }} ({{ $seatsCount }} ghế)')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] transition-colors shadow-xs cursor-pointer"
                                                    title="Hủy đơn & giải phóng ghế">
                                                <i class="fa-solid fa-xmark text-[11px]"></i>
                                                <span>Hủy</span>
                                            </button>
                                        @elseif($isBookingCancelled)
                                            <span class="text-[10px] text-slate-400 font-semibold">-</span>
                                        @elseif($hasUsedTicket)
                                            <span class="text-[10px] text-slate-500 font-semibold">Đã đi</span>
                                        @elseif(!$canCancelByTime)
                                            <span class="text-[10px] text-slate-400 font-semibold" title="Quá hạn hủy trước 2h">Hết hạn</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="p-3.5 border-t border-slate-100 bg-slate-50/50">
                    {{ $bookings->links() }}
                </div>
            </div>
        @endif

    </div>

    <!-- HỘP THOẠI XÁC NHẬN HỦY VÉ -->
    <div x-show="showConfirmModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div @click.outside="closeCancelModal()" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3.5 text-xs">
            
            <div class="flex items-center gap-2.5 pb-2.5 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center text-sm flex-shrink-0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="text-xs font-bold text-slate-900">Xác nhận yêu cầu hủy vé</h3>
                    <p class="text-[10px] text-slate-500">Quy định hủy vé Bến xe Hòa Bình</p>
                </div>
            </div>

            <div class="space-y-1.5 text-slate-600">
                <p>Bạn có chắc chắn muốn hủy: <strong class="text-slate-900" x-text="targetDescription"></strong>?</p>
                <p class="text-[11px] text-rose-600">
                    * Toàn bộ vị trí ghế trong đơn sẽ được giải phóng về trạng thái Trống và đơn vé không thể khôi phục sau khi hủy.
                </p>
            </div>

            <form :action="actionUrl" method="POST" class="pt-2 flex items-center justify-end gap-2">
                @csrf
                <button type="button" @click="closeCancelModal()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors cursor-pointer">
                    Đóng
                </button>

                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition-all flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-check text-xs"></i>
                    <span>Xác nhận hủy</span>
                </button>
            </form>
        </div>
    </div>

</div>

<script>
function myTicketsApp() {
    return {
        showConfirmModal: false,
        bookingId: null,
        targetDescription: '',
        actionUrl: '',

        openCancelModal(bId, type, tId, description) {
            this.bookingId = bId;
            this.targetDescription = description;
            this.actionUrl = '{{ url("/huy-ve") }}/' + bId;
            this.showConfirmModal = true;
        },

        closeCancelModal() {
            this.showConfirmModal = false;
        }
    }
}
</script>
@endsection
