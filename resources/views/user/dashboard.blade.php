@extends('layouts.main')

@section('title', 'Trang Chủ - Bến Xe Hòa Bình')

@section('content')
<div class="w-full px-4 sm:px-6 py-5 sm:py-6 space-y-5">

    <!-- Lời chào người dùng -->
    <div class="bg-white rounded-3xl p-7 sm:p-9 text-slate-900 border border-[#DFD9C8] shadow-sm flex flex-col justify-between min-h-[210px]">
        <div class="space-y-3">
            <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-black leading-tight tracking-tight text-slate-900">
                Chào {{ $user->full_name }}!
            </h1>
            <p class="text-sm sm:text-base text-slate-600 font-medium max-w-2xl">
                Chúc bạn một ngày hành trình an toàn và thuận lợi cùng Bến Xe Khách Hòa Bình.
            </p>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <a href="{{ route('trips.search') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] text-slate-900 border border-[#DFD9C8] font-extrabold text-xs sm:text-sm shadow-xs transition-colors">
                <i class="fa-solid fa-ticket"></i>
                <span>Tìm &amp; Đặt vé ngay</span>
            </a>
            <a href="{{ route('booking.my-bookings') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] text-slate-900 border border-[#DFD9C8] font-bold text-xs sm:text-sm shadow-xs transition-colors">
                <i class="fa-solid fa-receipt"></i>
                <span>Vé của tôi</span>
            </a>
            <a href="{{ route('notifications.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] text-slate-900 border border-[#DFD9C8] font-bold text-xs sm:text-sm shadow-xs transition-colors">
                <i class="fa-solid fa-bell"></i>
                <span>Thông báo</span>
            </a>
        </div>
    </div>

    <!-- Các chuyến chuẩn bị xuất bến -->
    <section class="w-full bg-white rounded-3xl border border-[#DFD9C8] p-5 sm:p-6 shadow-2xs space-y-4">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-lg sm:text-xl font-black text-[#5C4632] tracking-tight">Các chuyến chuẩn bị xuất bến</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Theo dõi các chuyến xe sắp khởi hành của bạn</p>
            </div>
            <a href="{{ route('booking.my-bookings') }}"
               class="px-4 py-1.5 rounded-full border border-[#DFD9C8] bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] font-bold text-xs transition-colors flex-shrink-0">
                Lịch sử
            </a>
        </div>

        @if($upcomingBookings->isEmpty())
            <div class="rounded-2xl border-2 border-dashed border-[#DFD9C8] py-8 px-4 text-center space-y-2">
                <div class="w-10 h-10 rounded-full bg-[#F3F0E6] text-[#5C4632] mx-auto flex items-center justify-center text-base">
                    <i class="fa-solid fa-bus"></i>
                </div>
                <h3 class="text-sm font-bold text-slate-900">Bạn không có chuyến xe nào chuẩn bị xuất bến</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">Hãy tìm chuyến xe phù hợp và đặt chỗ cho hành trình tiếp theo của bạn.</p>
                <div class="pt-1">
                    <a href="{{ route('trips.search') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] border border-[#DFD9C8] text-[#5C4632] font-bold text-xs transition-colors">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>Đặt vé ngay</span>
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($upcomingBookings as $booking)
                    @php
                        $bTrip = $booking->trip;
                        $bRoute = $bTrip?->route;
                        $bVehicle = $bTrip?->vehicle;
                        $seatList = $booking->tickets->map(fn($t) => $t->tripSeat?->seat_code)->filter()->implode(', ');
                    @endphp
                    <div class="bg-[#F9F8F4] rounded-2xl border border-[#DFD9C8] p-4 flex flex-col justify-between gap-3 transition-colors">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-black text-[#5C4632]">#{{ $booking->booking_code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background-color: #ECFDF5; color: #047857; border: 1px solid #6EE7B7;">Đã thanh toán</span>
                            </div>

                            @if($bTrip && $bRoute)
                                <div class="font-extrabold text-sm text-slate-900">
                                    {{ $bRoute->origin }} ➔ {{ $bRoute->destination }}
                                </div>
                                <div class="text-xs text-slate-600 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    <span class="font-bold text-[#5C4632]">{{ \Carbon\Carbon::parse($bTrip->departure_time)->format('H:i • d/m/Y') }}</span>
                                    <span>•</span>
                                    <span class="font-mono font-semibold text-slate-800">{{ $bVehicle?->license_plate }}</span>
                                </div>
                            @endif

                            <div class="text-xs text-slate-600">
                                Ghế: <strong class="font-mono text-[#5C4632]">{{ $seatList ?: '---' }}</strong>
                            </div>
                        </div>

                        <div class="pt-2.5 border-t border-[#DFD9C8] flex items-center justify-between gap-2">
                            <span class="font-mono font-black text-sm text-[#5C4632]">{{ number_format($booking->total_amount, 0, ',', '.') }}đ</span>
                            <a href="{{ route('booking.ticket', $booking->booking_code) }}"
                               class="px-3 py-1.5 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] border border-[#DFD9C8] text-[#5C4632] font-bold text-xs transition-colors">
                                Xem vé
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

</div>
@endsection
