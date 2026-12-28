@extends('layouts.main')

@section('title', 'Quản Lý Vé Cá Nhân - Bến Xe Hòa Bình')
@section('page-title', 'Quản Lý Vé Cá Nhân')

@section('content')
<div class="py-6 sm:py-8" x-data="myTicketsApp(@js($bookingMapPayloads ?? []))">
    <div class="w-full px-4 sm:px-6">

        <!-- Tiêu đề -->
        <div class="pb-4 border-b border-[#DFD9C8] mb-5">
            <h1 class="text-xl sm:text-2xl font-black text-slate-900">
                Quản Lý Vé Cá Nhân
            </h1>
            <p class="text-xs text-slate-500 mt-1">Danh sách các đơn đặt vé của bạn. Bấm "Xem vé" để xem chi tiết, sơ đồ ghế và mã QR soát vé.</p>
        </div>

        @if($bookings->isEmpty())
        <!-- Ngoại lệ 2a: Chưa có đơn đặt vé nào -->
        <div class="py-16 px-4 text-center max-w-lg mx-auto">
            <h3 class="text-base font-bold text-slate-900">Bạn chưa có lịch sử đặt vé nào</h3>
            <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                Tài khoản của bạn hiện chưa có đơn đặt vé nào trên hệ thống Bến xe Hòa Bình.
            </p>
        </div>
        @else
        <!-- Bảng danh sách đơn đặt vé: Hiển thị vừa vặn trọn vẹn màn hình không cần thanh cuộn ngang -->
        <div class="bg-white rounded-2xl border border-[#DFD9C8] shadow-2xs overflow-hidden">
            <table class="w-full text-left text-xs border-collapse table-auto">
                <thead>
                    <tr class="border-b border-[#DFD9C8] text-[#5C4632] font-bold uppercase tracking-wider text-[11px]" style="background-color: #E7E2D2;">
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
                    $vehicle = $trip?->vehicle;
                    $departureTime = $trip ? \Carbon\Carbon::parse($trip->departure_time) : null;
                    $selfCancelDeadline = $departureTime ? $departureTime->copy()->subMinutes(10) : null;
                    $canSelfCancelTime = $trip && $trip->status === 'open' && $selfCancelDeadline && \Carbon\Carbon::now()->lte($selfCancelDeadline);
                    $isPastSelfCancelDeadline = $trip && ($trip->status !== 'open' || ($selfCancelDeadline && \Carbon\Carbon::now()->gt($selfCancelDeadline)));
                    $isBookingCancelled = $booking->payment_status === 'cancelled';
                    $tickets = $booking->tickets;
                    $seatsCount = $tickets->count();

                    $activeTickets = $tickets->where('status', '!=', 'cancelled');
                    $hasUsedTicket = $tickets->whereIn('status', ['used', 'completed'])->isNotEmpty();
                    $canCancelBooking = !$isBookingCancelled && $activeTickets->isNotEmpty() && !$hasUsedTicket && $canSelfCancelTime;

                    $cancelReq = $booking->latestCancellationRequest;
                    $canRequestCancellation = !$isBookingCancelled
                    && $booking->payment_status === 'paid'
                    && $isPastSelfCancelDeadline
                    && (!$cancelReq || $cancelReq->status === 'rejected');

                    // Danh sách ghế dạng ngắn gọn: A01, A02
                    $seatCodes = $tickets->map(fn($t) => $t->tripSeat?->seat_code)->filter()->implode(', ');
                    @endphp
                    <tr class="hover:bg-[#F9F8F4] transition-colors">
                        <!-- Mã đơn đặt -->
                        <td class="py-3 px-3 font-mono font-bold text-xs text-[#5C4632]">
                            #{{ $booking->booking_code }}
                            @if($booking->created_at)
                            <span class="block text-[10px] font-sans font-medium text-slate-500 mt-0.5" title="Thời gian đặt vé">
                                <i class="fa-regular fa-clock mr-0.5 text-[#5C4632]"></i>{{ $booking->created_at->format('H:i - d/m/Y') }}
                            </span>
                            @endif
                        </td>

                        <!-- Tuyến xe ngắn gọn -->
                        <td class="py-3 px-3 font-bold text-slate-900 text-xs">
                            <div>{{ $route?->origin ?? 'Bến xe Hòa Bình' }} ➔ {{ $route?->destination ?? '---' }}</div>
                            @if($vehicle?->assistant_phone)
                            <div class="text-[10px] font-semibold text-[#5C4632] mt-0.5">
                                Xe {{ $vehicle->license_plate }} • SĐT lơ xe: <span class="font-mono">{{ $vehicle->assistant_phone }}</span>
                            </div>
                            @endif
                        </td>

                        <!-- Khởi hành -->
                        <td class="py-3 px-2">
                            <span class="font-bold text-slate-800 text-xs">{{ $departureTime ? $departureTime->format('H:i') : '--:--' }}</span>
                            <span class="text-slate-500 text-[10px] block sm:inline">{{ $departureTime ? $departureTime->format('d/m') : '' }}</span>
                        </td>

                        <!-- Ghế đặt -->
                        <td class="py-3 px-2 text-center">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded font-mono font-bold text-[11px] border bg-[#F3F0E6] text-[#5C4632] border-[#DFD9C8]">
                                {{ $seatCodes ?: '---' }}
                            </span>
                            <span class="text-[10px] text-slate-400 block sm:inline">({{ $seatsCount }} vé)</span>
                        </td>

                        <!-- Tổng tiền -->
                        <td class="py-3 px-3 text-right font-extrabold text-xs text-[#5C4632]">
                            {{ number_format($booking->total_amount, 0, ',', '.') }}đ
                        </td>

                        <!-- Trạng thái: Đồng bộ 5 màu chuẩn -->
                        <td class="py-3 px-2 text-center whitespace-nowrap">
                            @php
                                $tkStatuses = $tickets->pluck('status')->unique();
                                $rowStatus = ($tkStatuses->count() === 1 && $tkStatuses->first() === 'completed') ? 'completed'
                                    : (($tkStatuses->count() === 1 && $tkStatuses->first() === 'used') ? 'used'
                                    : ($isBookingCancelled ? 'cancelled'
                                    : ($booking->payment_status === 'paid' ? 'paid' : 'pending')));
                            @endphp
                            @if($rowStatus === 'paid')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold" style="background-color: #ECFDF5; color: #047857; border: 1px solid #6EE7B7;">
                                <span class="w-1.5 h-1.5 rounded-full mr-1.5" style="background-color: #10B981;"></span>
                                Đã thanh toán
                            </span>
                            @elseif($rowStatus === 'used')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold" style="background-color: #EFF6FF; color: #1D4ED8; border: 1px solid #93C5FD;">
                                Đã lên xe
                            </span>
                            @elseif($rowStatus === 'completed')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold" style="background-color: #F5F3FF; color: #6D28D9; border: 1px solid #C4B5FD;">
                                Đã hoàn thành
                            </span>
                            @elseif($rowStatus === 'cancelled')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold" style="background-color: #FFF1F2; color: #BE123C; border: 1px solid #FDA4AF;">
                                Đã hủy vé
                            </span>
                            @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold" style="background-color: #FEF3C7; color: #B45309; border: 1px solid #FCD34D;">
                                Chờ thanh toán
                            </span>
                            @endif

                            @if($cancelReq)
                            <div class="mt-1">
                                @if($cancelReq->status === 'pending')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">
                                    Chờ duyệt hủy
                                </span>
                                @elseif($cancelReq->status === 'approved')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold"
                                    title="{{ $cancelReq->refundMethodLabel() }}: {{ number_format((float) $cancelReq->refund_amount, 0, ',', '.') }}đ">
                                    Hoàn tiền ({{ $cancelReq->refundMethodLabel() }})
                                </span>
                                @elseif($cancelReq->status === 'rejected')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold"
                                    title="{{ $cancelReq->admin_note }}">
                                    Từ chối hủy
                                </span>
                                @endif
                            </div>
                            @endif
                        </td>

                        <!-- Thao tác: Xem vé / Hủy vé -->
                        <td class="py-3 px-3 text-center">
                            <div class="inline-flex items-center justify-center gap-1.5">
                                <!-- Nút Xem vé: Mở trang chi tiết vé đầy đủ -->
                                <a href="{{ route('booking.ticket', $booking->booking_code) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg btn-sky-pink text-white font-bold text-[11px] transition-colors shadow-xs"
                                    title="Xem chi tiết vé, số xe, mã QR">
                                    <i class="fa-solid fa-eye text-[10px]"></i>
                                    <span>Xem</span>
                                </a>

                                @if($trip && $route)
                                <button type="button"
                                    @click="openMapModal({{ $booking->id }})"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 font-bold text-[11px] transition-colors shadow-xs cursor-pointer"
                                    title="Xem bản đồ lộ trình chuyến xe">
                                    <i class="fa-solid fa-map-location-dot text-[10px]"></i>
                                    <span>Lộ trình</span>
                                </button>
                                @endif

                                @if(!$isBookingCancelled && !$hasUsedTicket)
                                <a href="{{ route('booking.passenger.edit', $booking->booking_code) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-800 border border-sky-300 font-bold text-[11px] transition-colors shadow-xs"
                                    title="Sửa tên và số điện thoại hành khách">
                                    <i class="fa-solid fa-pen text-[10px]"></i>
                                    <span>Sửa</span>
                                </a>
                                @endif

                                <!-- Nút Hủy vé hoặc Yêu cầu hủy đơn -->
                                @if($canCancelBooking)
                                <button type="button"
                                    @click="openCancelModal('{{ $booking->id }}', 'booking', '{{ $booking->booking_code }}', 'Đơn #{{ $booking->booking_code }} ({{ $seatsCount }} ghế)')"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] transition-colors shadow-xs cursor-pointer"
                                    title="Hủy vé & giải phóng ghế trước giờ khởi hành ít nhất 10 phút">
                                    <i class="fa-solid fa-xmark text-[11px]"></i>
                                    <span>Hủy vé</span>
                                </button>
                                @elseif($canRequestCancellation)
                                <button type="button"
                                    @click="openRequestCancelModal('{{ $booking->booking_code }}')"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-bold text-[11px] transition-colors shadow-xs cursor-pointer"
                                    title="Gửi yêu cầu hủy đơn">
                                    <i class="fa-solid fa-file-signature text-[10px]"></i>
                                    <span>Yêu cầu hủy đơn</span>
                                </button>
                                @elseif($cancelReq && $cancelReq->status === 'pending')
                                <span class="text-[10px] text-amber-700 font-bold whitespace-nowrap">Đang chờ duyệt</span>
                                @elseif($isBookingCancelled)
                                <span class="text-[10px] text-slate-400 font-semibold">-</span>
                                @else
                                <span class="text-[10px] text-slate-400 font-semibold">-</span>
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
                    Đóng / Quay lại
                </button>

                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition-all flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-check text-xs"></i>
                    <span>Xác nhận hủy</span>
                </button>
            </form>
        </div>
    </div>

    <!-- HỘP THOẠI GỬI YÊU CẦU HỦY ĐƠN -->
    <div x-show="showRequestCancelModal" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
        x-transition.opacity>
        <div @click.outside="closeRequestCancelModal()" class="bg-white rounded-2xl border border-amber-200 shadow-2xl max-w-md w-full p-5 space-y-3.5 text-xs max-h-[90vh] overflow-y-auto">
            <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                <div class="w-9 h-9 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center font-bold flex-shrink-0">
                    <i class="fa-solid fa-file-signature text-sm"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Gửi yêu cầu hủy đơn & hoàn tiền</h3>
                </div>
            </div>

            <div class="px-3 py-2 rounded-xl bg-sky-50 border border-sky-200 text-slate-700 font-semibold">
                Đơn: <strong class="font-mono text-sky-800" x-text="requestBookingCode"></strong>
            </div>

            <form :action="requestActionUrl" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wide mb-1.5">
                        Lý do yêu cầu hủy đơn <span class="text-rose-500">*</span>
                    </label>
                    <select name="reason_option" x-model="requestReasonOption" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-sky-500 focus:outline-none px-3 py-2 text-xs font-semibold text-slate-800">
                        <option value="missed_bus">Lỡ chuyến xe / Đến bến muộn</option>
                        <option value="forgot_time">Quên giờ khởi hành</option>
                        <option value="urgent_work">Bận việc đột xuất không kịp lên xe</option>
                        <option value="health_or_personal">Sự cố sức khỏe hoặc phương tiện cá nhân</option>
                        <option value="other">Lý do khác</option>
                    </select>
                </div>

                <div x-show="requestReasonOption === 'other'" x-cloak>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wide mb-1">
                        Nhập lý do khác <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="reason_custom" rows="3" maxlength="500"
                        :required="requestReasonOption === 'other'"
                        x-bind:minlength="requestReasonOption === 'other' ? 5 : 0"
                        placeholder="Nhập lý do cụ thể của bạn (tối thiểu 5 ký tự)..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-sky-500 focus:outline-none px-3 py-2 text-xs text-slate-800"></textarea>
                </div>

                <div class="space-y-2">
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wide">
                        Phương thức nhận hoàn tiền <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <label class="flex items-start gap-2 p-2.5 rounded-xl border cursor-pointer transition-colors"
                            :class="requestRefundMethod === 'cash_counter' ? 'border-sky-500 bg-sky-50' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-50'">
                            <input type="radio" name="refund_method" value="cash_counter" x-model="requestRefundMethod" class="mt-0.5 text-sky-600 focus:ring-sky-500">
                            <div>
                                <div class="font-bold text-slate-800">Hoàn tiền tại quầy</div>
                                <div class="text-[10px] text-slate-500">Nhận tiền mặt tại quầy vé bến</div>
                            </div>
                        </label>

                        <label class="flex items-start gap-2 p-2.5 rounded-xl border cursor-pointer transition-colors"
                            :class="requestRefundMethod === 'bank_transfer' ? 'border-sky-500 bg-sky-50' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-50'">
                            <input type="radio" name="refund_method" value="bank_transfer" x-model="requestRefundMethod" class="mt-0.5 text-sky-600 focus:ring-sky-500">
                            <div>
                                <div class="font-bold text-slate-800">Chuyển khoản</div>
                                <div class="text-[10px] text-slate-500">Nhận qua tài khoản ngân hàng</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div x-show="requestRefundMethod === 'bank_transfer'" x-cloak class="p-3 rounded-xl bg-sky-50/60 border border-sky-200 space-y-2.5">
                    <div class="text-[11px] font-bold text-sky-800">
                        <i class="fa-solid fa-building-columns mr-1"></i> Thông tin tài khoản ngân hàng nhận hoàn tiền
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Tên ngân hàng <span class="text-rose-500">*</span></label>
                        <input type="text" name="bank_name" maxlength="100"
                            :required="requestRefundMethod === 'bank_transfer'"
                            placeholder="VD: Vietcombank, MB Bank, BIDV..."
                            class="w-full rounded-xl border border-slate-200 bg-white focus:border-sky-500 focus:outline-none px-3 py-2 text-xs text-slate-800">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Số tài khoản <span class="text-rose-500">*</span></label>
                        <input type="text" name="bank_account_number" maxlength="50"
                            :required="requestRefundMethod === 'bank_transfer'"
                            placeholder="VD: 0123456789"
                            class="w-full rounded-xl border border-slate-200 bg-white focus:border-sky-500 focus:outline-none px-3 py-2 text-xs font-mono text-slate-800">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Tên chủ tài khoản <span class="text-rose-500">*</span></label>
                        <input type="text" name="bank_account_holder" maxlength="120"
                            :required="requestRefundMethod === 'bank_transfer'"
                            placeholder="VD: NGUYEN VAN A"
                            class="w-full rounded-xl border border-slate-200 bg-white focus:border-sky-500 focus:outline-none px-3 py-2 text-xs uppercase text-slate-800">
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" @click="closeRequestCancelModal()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors cursor-pointer">
                        Đóng
                    </button>

                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-sm transition-all flex items-center gap-1 cursor-pointer">
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                        <span>Gửi yêu cầu</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Bản đồ lộ trình chuyến xe -->
    <template x-teleport="body">
        <div x-show="showMapModal" x-cloak
            @keydown.escape.window="showMapModal = false"
            @click.self="showMapModal = false"
            class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]">
            <div class="bg-white rounded-2xl border border-sky-200 shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900">Bản đồ lộ trình chuyến xe</h3>
                        <p class="text-xs text-slate-500" x-text="mapTripData?.booking_code ? ('Đơn #' + mapTripData.booking_code) : ''"></p>
                    </div>
                    <button type="button" @click="showMapModal = false"
                        class="w-8 h-8 rounded-xl border border-slate-200 text-slate-400 hover:text-slate-700 hover:bg-slate-50 flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div x-show="mapTripData">
                    <x-trip-journey-map alpineTripExpr="mapTripData" />
                </div>

                <div class="flex justify-end pt-2 border-t border-slate-100">
                    <button type="button" @click="showMapModal = false"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Đóng
                    </button>
                </div>
            </div>
        </div>
    </template>

</div>

<script>
    function myTicketsApp(bookingMaps) {
        return {
            bookingMaps: bookingMaps || {},
            showMapModal: false,
            mapTripData: null,

            showConfirmModal: false,
            bookingId: null,
            targetDescription: '',
            actionUrl: '',

            showRequestCancelModal: false,
            requestBookingCode: '',
            requestActionUrl: '',
            requestReasonOption: 'missed_bus',
            requestRefundMethod: 'cash_counter',

            init() {
                const autoRequestCode = @js(session('open_request_cancel_code'));
                if (autoRequestCode) {
                    this.openRequestCancelModal(autoRequestCode);
                }
            },

            openMapModal(bId) {
                this.mapTripData = this.bookingMaps[bId] || null;
                this.showMapModal = true;
            },

            openCancelModal(bId, type, tId, description) {
                this.bookingId = bId;
                this.targetDescription = description;
                this.actionUrl = '{{ url("/huy-ve") }}/' + bId;
                this.showConfirmModal = true;
            },

            closeCancelModal() {
                this.showConfirmModal = false;
            },

            openRequestCancelModal(code) {
                this.requestBookingCode = code;
                this.requestActionUrl = '{{ url("/ve-cua-toi") }}/' + code + '/yeu-cau-huy';
                this.requestReasonOption = 'missed_bus';
                this.requestRefundMethod = 'cash_counter';
                this.showRequestCancelModal = true;
            },

            closeRequestCancelModal() {
                this.showRequestCancelModal = false;
            }
        }
    }
</script>
@endsection