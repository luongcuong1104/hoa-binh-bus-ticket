@extends('layouts.main')

@section('title', 'Vé Xe Khách Điện Tử #' . $booking->booking_code . ' - Bến Xe Hòa Bình')

@section('content')
<div class="bg-slate-100 py-10">
    <div class="max-w-3xl mx-auto px-4 sm:px-6">
        <x-ui.step-progress :currentStep="4" />

        <!-- Success Alert Header -->
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-6 mb-6 text-center shadow-sm">
            <div class="w-14 h-14 rounded-full bg-emerald-500 text-white flex items-center justify-center text-2xl mx-auto mb-3 shadow-md shadow-emerald-500/20">
                <i class="fa-solid fa-check"></i>
            </div>
            <h1 class="text-xl font-extrabold text-emerald-900">Đặt Vé Xe Thành Công!</h1>
            <p class="text-xs text-emerald-700 mt-1 max-w-md mx-auto">
                Cảm ơn quý khách đã sử dụng hệ thống vé điện tử Bến xe Hòa Bình. Dưới đây là thông tin chi tiết vé xe của bạn.
            </p>
        </div>

        <!-- Electronic Ticket Voucher Card (Printable Area) -->
        <div id="printable-ticket" class="bg-white rounded-3xl border border-slate-200 shadow-xl overflow-hidden relative">
            <!-- Ticket Top Brand Bar -->
            <div class="bg-gradient-to-r from-blue-900 via-indigo-900 to-blue-800 text-white p-6 sm:p-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 rounded-2xl bg-white p-1 flex items-center justify-center shadow-md overflow-hidden">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo Bến xe Hòa Bình" class="w-full h-full object-contain">
                        </div>
                        <div>
                            <span class="block text-xs font-bold text-blue-300 tracking-widest uppercase">VÉ XE KHÁCH ĐIỆN TỬ</span>
                            <span class="text-xl font-black tracking-tight">BẾN XE KHÁCH HÒA BÌNH</span>
                        </div>
                    </div>

                    <div class="text-left sm:text-right">
                        <span class="text-xs text-blue-200 block">Mã đơn đặt vé</span>
                        <span class="text-2xl font-mono font-black tracking-wider text-amber-400">{{ $booking->booking_code }}</span>
                    </div>
                </div>
            </div>

            <!-- Ticket Body -->
            <div class="p-6 sm:p-8 space-y-6">
                <!-- Status Badges -->
                <div class="flex flex-wrap items-center justify-between gap-3 pb-6 border-b border-slate-100">
                    <div>
                        <span class="text-xs text-slate-400 block font-semibold">Trạng thái thanh toán</span>
                        @if($booking->payment_status === 'paid')
                            <span class="inline-flex items-center text-xs font-black text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full mt-1">
                                <i class="fa-solid fa-circle-check mr-1.5 text-emerald-600"></i> ĐÃ THANH TOÁN THÀNH CÔNG
                            </span>
                        @elseif($booking->payment_status === 'cancelled')
                            <span class="inline-flex items-center text-xs font-black text-rose-700 bg-rose-50 border border-rose-200 px-3 py-1 rounded-full mt-1">
                                <i class="fa-solid fa-ban mr-1.5 text-rose-600"></i> ĐÃ HỦY VÉ
                            </span>
                        @else
                            <span class="inline-flex items-center text-xs font-black text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1 rounded-full mt-1">
                                <i class="fa-solid fa-clock mr-1.5 text-amber-600"></i> CHỜ THANH TOÁN TẠI QUẦY
                            </span>
                        @endif
                    </div>

                    <div class="text-left sm:text-right">
                        <span class="text-xs text-slate-400 block font-semibold">Hình thức đặt vé</span>
                        <span class="text-xs font-bold text-slate-700 mt-1 inline-block uppercase">
                            {{ $booking->booked_by === 'staff' ? 'Bán tại quầy vé bến' : 'Đặt trực tuyến' }} ({{ $booking->payment_method }})
                        </span>
                    </div>
                </div>

                <!-- Trip Main Information -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-slate-50 p-6 rounded-2xl border border-slate-100">
                    <div>
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Hành trình</span>
                        <div class="text-lg font-black text-slate-900 flex items-center space-x-2">
                            <span class="text-blue-700">{{ $booking->trip->route->origin }}</span>
                            <i class="fa-solid fa-arrow-right text-xs text-slate-400"></i>
                            <span class="text-indigo-700">{{ $booking->trip->route->destination }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            Phương tiện: <strong class="text-slate-800">{{ $booking->trip->vehicle->vehicle_type }}</strong> (BKS: <strong class="font-mono text-slate-800">{{ $booking->trip->vehicle->license_plate }}</strong>)
                        </p>
                    </div>

                    <div>
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Thời gian khởi hành</span>
                        <div class="text-lg font-black text-slate-900">
                            {{ \Carbon\Carbon::parse($booking->trip->departure_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($booking->trip->departure_time)->format('d/m/Y') }}
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            Dự kiến đến: {{ \Carbon\Carbon::parse($booking->trip->arrival_time)->format('H:i - d/m/Y') }} (~{{ round($booking->trip->route->duration_minutes / 60, 1) }}h)
                        </p>
                    </div>
                </div>

                <!-- Passenger Details -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs pt-2">
                    <div>
                        <span class="text-slate-400 block font-medium">Hành khách:</span>
                        <strong class="text-sm text-slate-900">{{ $booking->passenger_name }}</strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block font-medium">Số điện thoại:</span>
                        <strong class="text-sm font-mono text-slate-900">{{ $booking->passenger_phone }}</strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block font-medium">Tổng tiền:</span>
                        <strong class="text-lg font-black text-rose-600">{{ number_format($booking->total_amount, 0, ',', '.') }} đ</strong>
                    </div>
                </div>

                <!-- Tickets List (Vouchers) -->
                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">Danh sách vé điện tử xuất bến ({{ $booking->tickets->count() }} ghế)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($booking->tickets as $t)
                            <div class="bg-blue-50/50 border border-blue-200/60 rounded-xl p-3 flex items-center justify-between">
                                <div>
                                    <span class="text-[10px] text-slate-400 block">MÃ VÉ</span>
                                    <span class="font-mono font-bold text-blue-700 text-xs">{{ $t->ticket_code }}</span>
                                </div>
                                <div class="text-center">
                                    <span class="text-[10px] text-slate-400 block">VỊ TRÍ GHẾ</span>
                                    <span class="font-mono font-black text-slate-900 text-sm bg-white px-2 py-0.5 rounded border border-slate-200">
                                        {{ $t->tripSeat?->seat_code }} (Tầng {{ $t->tripSeat?->floor }})
                                    </span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-slate-400 block">GIÁ VÉ</span>
                                    <span class="font-bold text-rose-600 text-xs">{{ number_format($t->price, 0, ',', '.') }} đ</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- QR Code & Instructions -->
                <div class="flex flex-col sm:flex-row items-center justify-between p-4 bg-slate-50 rounded-2xl border border-slate-200 gap-4 mt-6">
                    <div class="text-center sm:text-left">
                        <h4 class="font-bold text-slate-900 text-xs">Thủ tục lên xe & Soát vé</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">
                            Quý khách vui lòng có mặt tại Bến xe Hòa Bình trước 15-30 phút so với giờ xuất bến. Xuất trình mã đơn <strong>{{ $booking->booking_code }}</strong> hoặc số điện thoại cho nhân viên soát vé tại cửa xe.
                        </p>
                    </div>
                    <div class="flex-shrink-0 text-center">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ urlencode(route('booking.ticket', $booking->booking_code)) }}" alt="QR Code" class="w-20 h-20 rounded-lg border border-slate-300 p-1 bg-white mx-auto shadow-sm">
                        <span class="text-[9px] text-slate-400 font-mono mt-1 block">QUÉT MÃ SOÁT VÉ</span>
                    </div>
                </div>
            </div>

            <!-- Ticket Footer Buttons -->
            <div class="bg-slate-50 p-6 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 print:hidden">
                <a href="{{ route('home') }}" class="text-xs text-blue-600 hover:text-blue-800 font-bold flex items-center space-x-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Trở về trang chủ</span>
                </a>

                <div class="flex items-center space-x-2">
                    <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs shadow-sm transition-all flex items-center space-x-2">
                        <i class="fa-solid fa-print"></i>
                        <span>In Vé / Lưu PDF</span>
                    </button>
                    @if(auth()->check())
                        <a href="{{ route('booking.my-bookings') }}" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition-all">
                            Xem Lịch Sử Vé
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
