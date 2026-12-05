<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>In Vé Xe - #{{ $booking->booking_code }}</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @page {
            size: auto;
            margin: 10mm;
        }
        @media print {
            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            .ticket-card {
                box-shadow: none !important;
                border-color: #cbd5e1 !important;
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen py-6 px-4 font-sans text-slate-900">

    <!-- Thanh điều khiển khi xem trước bản in -->
    <div class="no-print max-w-md mx-auto mb-5 bg-white rounded-2xl border border-slate-200 p-3 shadow-xs flex items-center justify-between gap-3">
        <div class="text-xs font-bold text-slate-700">
            Đơn <span class="font-mono text-orange-700">#{{ $booking->booking_code }}</span> ({{ $tickets->count() }} vé)
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.close()"
                    class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs transition-colors cursor-pointer">
                Đóng
            </button>
            <button type="button" onclick="window.print()"
                    class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-black text-xs shadow-xs flex items-center gap-1.5 transition-all active:scale-95 cursor-pointer">
                <i class="fa-solid fa-print"></i>
                <span>In vé</span>
            </button>
        </div>
    </div>

    <!-- Danh sách mẫu vé xe -->
    <div class="max-w-md mx-auto space-y-6">
        @php
            $trip = $booking->trip;
            $route = $trip?->route;
            $vehicle = $trip?->vehicle;
        @endphp

        @foreach($tickets as $ticket)
            <div class="ticket-card bg-white rounded-2xl border-2 border-slate-300 shadow-md overflow-hidden">
                <!-- Header Nhà Xe -->
                <div class="bg-orange-600 text-white px-5 py-3.5 flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-widest text-orange-100">Hệ thống đặt vé</div>
                        <div class="text-base font-black tracking-wide uppercase">Bến Xe Hòa Bình</div>
                    </div>
                    <div class="text-right">
                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-white/20 border border-white/30 text-[11px] font-extrabold uppercase tracking-wider">
                            Vé Xe Khách
                        </span>
                        <div class="text-[11px] font-mono font-bold text-orange-100 mt-0.5">#{{ $booking->booking_code }}</div>
                    </div>
                </div>

                <!-- Hành trình & Thời gian -->
                <div class="px-5 py-4 bg-orange-50/50 border-b border-slate-200">
                    @if($trip && $route)
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold text-slate-500 uppercase">Tuyến đường</div>
                                <div class="text-lg font-black text-slate-900 leading-tight mt-0.5">
                                    {{ $route->origin }} <span class="text-orange-600">➔</span> {{ $route->destination }}
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="text-[11px] font-bold text-slate-500 uppercase">Xuất bến</div>
                                <div class="text-xl font-black text-orange-600 font-mono leading-tight">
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
                    </div>
                    <div>
                        <div class="text-[11px] font-bold text-slate-500 uppercase">Vị trí ghế</div>
                        <div class="mt-1 inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-slate-900 text-white font-mono font-black text-sm">
                            <span>{{ $ticket->tripSeat?->seat_code ?? '---' }}</span>
                            @if($ticket->tripSeat && $ticket->tripSeat->floor > 1)
                                <span class="text-[11px] font-sans text-orange-300">(Tầng {{ $ticket->tripSeat->floor }})</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Đường cắt cuống vé -->
                <div class="relative flex items-center my-1">
                    <div class="w-4 h-7 bg-slate-100 border-r-2 border-y-2 border-slate-300 rounded-r-full -ml-0.5"></div>
                    <div class="flex-1 border-t-2 border-dashed border-slate-300 mx-1"></div>
                    <div class="w-4 h-7 bg-slate-100 border-l-2 border-y-2 border-slate-300 rounded-l-full -mr-0.5"></div>
                </div>

                <!-- Giá vé, trạng thái & mã vé -->
                <div class="px-5 py-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-[11px] font-bold text-slate-500 uppercase">Giá vé</div>
                            <div class="text-xl font-black text-rose-600 font-mono">
                                {{ number_format($ticket->price, 0, ',', '.') }} đ
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-[11px] font-bold text-slate-500 uppercase mb-1">Trạng thái</div>
                            @if($ticket->status === 'paid')
                                <span class="px-2.5 py-1 rounded-md bg-emerald-100 text-emerald-800 font-extrabold text-xs uppercase">Đã thanh toán</span>
                            @elseif($ticket->status === 'completed')
                                <span class="px-2.5 py-1 rounded-md bg-teal-100 text-teal-800 font-extrabold text-xs uppercase">Đã hoàn thành</span>
                            @elseif($ticket->status === 'used')
                                <span class="px-2.5 py-1 rounded-md bg-indigo-100 text-indigo-800 font-extrabold text-xs uppercase">Đã lên xe</span>
                            @else
                                <span class="px-2.5 py-1 rounded-md bg-amber-100 text-amber-800 font-extrabold text-xs uppercase">Chờ thanh toán</span>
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
                                    {{ $booking->payment_method === 'cash' ? 'Tiền mặt' : (in_array($booking->payment_method, ['transfer', 'bank_transfer']) ? 'Chuyển khoản' : strtoupper($booking->payment_method ?? 'Tại quầy')) }}
                                </strong>
                            </div>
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

</body>
</html>
