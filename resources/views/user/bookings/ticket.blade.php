@extends('layouts.main')

@section('title', 'Vé Xe Khách Điện Tử #' . $booking->booking_code . ' - Bến Xe Hòa Bình')

@section('content')
<style>
    @page {
        size: auto;
        margin: 10mm;
    }
    @media print {
        header, footer, .no-print {
            display: none !important;
        }
        body {
            background: #ffffff !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .ticket-card {
            box-shadow: none !important;
            border-color: #cbd5e1 !important;
            break-inside: avoid;
            page-break-inside: avoid;
        }
    }
</style>

<div class="py-6 sm:py-8">
    <div class="w-full px-4 sm:px-6 space-y-6">
        <div class="no-print">
            <x-ui.step-progress :currentStep="4" />
        </div>

        <!-- Thanh nút thao tác -->
        <div class="no-print max-w-md mx-auto bg-white rounded-2xl border border-[#DFD9C8] p-3 shadow-2xs flex flex-wrap items-center justify-between gap-2.5">
            <a href="{{ route('home') }}" class="text-xs text-[#5C4632] hover:underline font-bold inline-flex items-center gap-1.5 px-2">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Trang chủ</span>
            </a>

            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()"
                        class="px-4 py-2 rounded-xl btn-sky-pink font-bold text-xs shadow-2xs inline-flex items-center gap-1.5 transition-all active:scale-95 cursor-pointer">
                    <i class="fa-solid fa-print"></i>
                    <span>In vé / PDF</span>
                </button>
                @if(auth()->check())
                    <a href="{{ route('booking.my-bookings') }}"
                       class="px-4 py-2 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] border border-[#DFD9C8] text-[#5C4632] font-bold text-xs shadow-2xs transition-colors">
                        Lịch sử vé
                    </a>
                @endif
            </div>
        </div>

        <!-- Sửa thông tin hành khách -->
        @if(auth()->id() === $booking->user_id && $booking->payment_status !== 'cancelled')
            <div class="no-print max-w-md mx-auto">
                <a href="{{ route('booking.passenger.edit', $booking->booking_code) }}" class="inline-flex items-center gap-2 rounded-xl bg-white hover:bg-[#F3F0E6] border border-[#DFD9C8] px-4 py-2 text-xs font-bold text-[#5C4632] shadow-2xs transition-colors">
                    <i class="fa-solid fa-pen text-[#5C4632]"></i>
                    <span>Sửa thông tin hành khách</span>
                </a>
            </div>
        @endif

        @php
            $trip = $booking->trip;
            $route = $trip?->route;
            $vehicle = $trip?->vehicle;
        @endphp

        <div class="max-w-md mx-auto space-y-6">
            @foreach($booking->tickets as $ticket)
                <div class="ticket-card bg-white rounded-2xl border-2 border-[#DFD9C8] shadow-md overflow-hidden">
                    <!-- Header Nhà Xe -->
                    <div class="bg-[#F3F0E6] text-[#5C4632] border-b border-[#DFD9C8] px-5 py-3.5 flex items-center justify-between">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-widest text-[#5C4632]/80">Hệ thống đặt vé</div>
                            <div class="text-base font-black tracking-wide uppercase text-slate-900">Bến Xe Hòa Bình</div>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-2.5 py-0.5 rounded-md bg-[#DFD9C8] text-[#5C4632] text-[11px] font-extrabold uppercase tracking-wider">
                                Vé Xe Khách
                            </span>
                            <div class="text-[11px] font-mono font-bold text-[#5C4632] mt-0.5">#{{ $booking->booking_code }}</div>
                        </div>
                    </div>

                    <!-- Hành trình & Thời gian -->
                    <div class="px-5 py-4 bg-[#F9F8F4] border-b border-[#DFD9C8]">
                        @if($trip && $route)
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-[11px] font-bold text-slate-500 uppercase">Tuyến đường</div>
                                    <div class="text-lg font-black text-slate-900 leading-tight mt-0.5">
                                        {{ $route->origin }} <span class="text-[#5C4632]">➔</span> {{ $route->destination }}
                                    </div>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <div class="text-[11px] font-bold text-slate-500 uppercase">Xuất bến</div>
                                    <div class="text-xl font-black text-[#5C4632] font-mono leading-tight">
                                        {{ \Carbon\Carbon::parse($trip->departure_time)->format('H:i') }}
                                    </div>
                                    <div class="text-xs font-bold text-slate-700">
                                        {{ \Carbon\Carbon::parse($trip->departure_time)->format('d/m/Y') }}
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Thông tin chi tiết hành khách & ghế -->
                    <div class="px-5 py-4 grid grid-cols-2 gap-3.5 text-sm">
                        <div>
                            <div class="text-[11px] font-bold text-slate-500 uppercase">Hành khách</div>
                            <div class="font-extrabold text-slate-900 mt-0.5">{{ $booking->passenger_name ?? 'Khách lẻ' }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-bold text-slate-500 uppercase">Số điện thoại</div>
                            <div class="font-mono font-extrabold text-slate-900 mt-0.5">{{ $booking->passenger_phone ?? '---' }}</div>
                        </div>

                        <div>
                            <div class="text-[11px] font-bold text-slate-500 uppercase">Phương tiện</div>
                            <div class="font-bold text-slate-800 text-xs mt-0.5">{{ $vehicle?->vehicle_type ?? '---' }}</div>
                            <div class="font-mono font-black text-slate-900 text-xs">{{ $vehicle?->license_plate ?? '---' }}</div>
                            @if($vehicle?->assistant_phone)
                                <div class="text-[11px] font-bold text-[#5C4632] mt-0.5">SĐT lơ xe: <span class="font-mono">{{ $vehicle->assistant_phone }}</span></div>
                            @endif
                        </div>
                        <div>
                            <div class="text-[11px] font-bold text-slate-500 uppercase">Vị trí ghế</div>
                            <div class="mt-1 inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#DFD9C8] text-[#5C4632] font-mono font-black text-sm">
                                <span>{{ $ticket->tripSeat?->seat_code ?? '---' }}</span>
                                @if($ticket->tripSeat && $ticket->tripSeat->floor > 1)
                                    <span class="text-[11px] font-sans text-[#5C4632]/85">(Tầng {{ $ticket->tripSeat->floor }})</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Đường cắt cuống vé -->
                    <div class="relative flex items-center my-1">
                        <div class="w-4 h-7 bg-[#F9F8F4] border-r-2 border-y-2 border-[#DFD9C8] rounded-r-full -ml-0.5"></div>
                        <div class="flex-1 border-t-2 border-dashed border-[#DFD9C8] mx-1"></div>
                        <div class="w-4 h-7 bg-[#F9F8F4] border-l-2 border-y-2 border-[#DFD9C8] rounded-l-full -mr-0.5"></div>
                    </div>

                    <!-- Giá vé, trạng thái & mã vé -->
                    <div class="px-5 py-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-[11px] font-bold text-slate-500 uppercase">Giá vé</div>
                                <div class="text-xl font-black text-[#5C4632] font-mono">
                                    {{ number_format($ticket->price, 0, ',', '.') }} đ
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] font-bold text-slate-500 uppercase mb-1">Trạng thái</div>
                                @if($ticket->status === 'paid')
                                    <span class="px-2.5 py-1 rounded-md font-extrabold text-xs uppercase" style="background-color: #ECFDF5; color: #047857; border: 1px solid #6EE7B7;">Đã thanh toán</span>
                                @elseif($ticket->status === 'completed')
                                    <span class="px-2.5 py-1 rounded-md font-extrabold text-xs uppercase" style="background-color: #F5F3FF; color: #6D28D9; border: 1px solid #C4B5FD;">Đã hoàn thành</span>
                                @elseif($ticket->status === 'used')
                                    <span class="px-2.5 py-1 rounded-md font-extrabold text-xs uppercase" style="background-color: #EFF6FF; color: #1D4ED8; border: 1px solid #93C5FD;">Đã lên xe</span>
                                @elseif($ticket->status === 'cancelled')
                                    <span class="px-2.5 py-1 rounded-md font-extrabold text-xs uppercase" style="background-color: #FFF1F2; color: #BE123C; border: 1px solid #FDA4AF;">Đã hủy</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-md font-extrabold text-xs uppercase" style="background-color: #FEF3C7; color: #B45309; border: 1px solid #FCD34D;">Chờ thanh toán</span>
                                @endif
                            </div>
                        </div>

                        <!-- Mã vé & Mã vạch mô phỏng -->
                        <div class="pt-2.5 border-t border-slate-200 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase">Mã vé điện tử</div>
                                <div class="font-mono font-black text-slate-900 text-sm">{{ $ticket->ticket_code }}</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    Thanh toán:
                                    <strong class="text-slate-700">
                                        @if($booking->payment_method === 'vnpay')
                                            VNPay
                                        @elseif($booking->payment_method === 'cash')
                                            Tiền mặt
                                        @elseif(in_array($booking->payment_method, ['transfer', 'bank_transfer']))
                                            Chuyển khoản
                                        @else
                                            {{ strtoupper($booking->payment_method ?? 'Trực tuyến') }}
                                        @endif
                                    </strong>
                                </div>
                                @if($booking->created_at)
                                    <div class="text-[10px] text-slate-500 mt-0.5">
                                        Thời gian đặt: <strong class="text-slate-700 font-mono">{{ $booking->created_at->format('H:i - d/m/Y') }}</strong>
                                    </div>
                                @endif
                            </div>
                            <!-- Barcode trang trí theo mã vé -->
                            <div class="flex items-end gap-[2px] h-10 px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg" aria-hidden="true">
                                @foreach(str_split(substr(md5($ticket->ticket_code), 0, 18)) as $ch)
                                    @php $barW = hexdec($ch) % 2 === 0 ? 'w-[2px]' : 'w-[3px]'; $barH = hexdec($ch) % 3 === 0 ? 'h-full' : 'h-4/5'; @endphp
                                    <span class="{{ $barW }} {{ $barH }} bg-slate-800 rounded-[0.5px]"></span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Ghi chú cuối vé -->
                    <div class="bg-slate-50 border-t border-slate-200 px-5 py-2.5 text-center text-[11px] font-medium text-slate-500">
                        Quý khách vui lòng có mặt tại bến trước giờ xuất bến <strong class="text-slate-700">15 phút</strong>. Cảm ơn quý khách!
                    </div>
                </div>
            @endforeach
        </div>

        @if($trip && $route)
            <div class="no-print max-w-md mx-auto bg-sky-100/75 rounded-3xl border-2 border-sky-300 shadow-sm p-5 space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-extrabold text-sky-900 leading-tight">Lộ trình</h2>
                        <p class="text-xs text-slate-600 font-medium mt-1">Hành trình chi tiết</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-white border border-sky-200 text-sky-600 shadow-2xs flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-location-dot text-sm"></i>
                    </div>
                </div>

                <x-trip-journey-map :trip="$trip" :mini="true" mapHeightClass="h-60" />
            </div>
        @endif
    </div>
</div>
@endsection
