@extends('layouts.admin')

@section('title', 'Quản Lý Vé Xe - Bến Xe Hòa Bình')
@section('page-title', 'Quản Lý Vé Xe')

@section('admin-content')
<div class="space-y-3.5" x-data="{ activeBookingId: null, editBookingId: null }" @keydown.escape.window="activeBookingId = null; editBookingId = null">
    <!-- Thanh Lọc Gọn Gàng -->
    <div class="bg-white rounded-2xl border border-[#DFD9C8] p-3.5 shadow-2xs">
        <form action="{{ route('admin.tickets.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <!-- Tìm kiếm -->
            <div class="relative flex-1 min-w-[220px]">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Tìm mã đơn, mã vé, tên, SĐT hoặc NV bán..."
                       class="w-full h-10 pl-9 pr-3 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
            </div>

            <!-- Chuyến xe -->
            <div class="relative w-full sm:w-56">
                <i class="fa-solid fa-bus absolute left-3 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <select name="trip_id" aria-label="Lọc theo chuyến xe"
                        class="w-full h-10 pl-8 pr-7 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
                    <option value="">Tất cả chuyến xe</option>
                    @foreach($trips as $t)
                        <option value="{{ $t->id }}" {{ $tripId == $t->id ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::parse($t->departure_time)->format('d/m H:i') }} • {{ $t->route->destination }} ({{ $t->vehicle->license_plate }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Ngày đi -->
            <div class="relative w-full sm:w-44">
                <i class="fa-regular fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <input type="date" name="date" value="{{ $date }}" aria-label="Ngày khởi hành"
                       class="w-full h-10 pl-8 pr-2.5 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
            </div>

            <!-- Trạng thái -->
            <div class="relative w-full sm:w-44">
                <i class="fa-solid fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <select name="status" aria-label="Trạng thái vé"
                        class="w-full h-10 pl-8 pr-7 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
                    <option value="">Tất cả trạng thái</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Chờ thanh toán</option>
                    <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Đã thanh toán</option>
                    <option value="used" {{ $status === 'used' ? 'selected' : '' }}>Đã lên xe</option>
                    <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Đã hoàn thành</option>
                    <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Đã hủy</option>
                </select>
            </div>

            <!-- Nút hành động -->
            <div class="flex items-center gap-2 ml-auto">
                <button type="submit"
                        class="h-10 px-4 rounded-xl btn-sky font-bold text-[13px] shadow-xs transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                    <span>Lọc</span>
                </button>
                <a href="{{ route('admin.tickets.index') }}" title="Đặt lại bộ lọc" aria-label="Đặt lại bộ lọc"
                   class="h-10 w-10 rounded-xl border border-[#DFD9C8] bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] flex items-center justify-center transition-colors">
                    <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Danh sách đơn đặt -->
    <div class="bg-white rounded-2xl border border-[#DFD9C8] shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#DFD9C8] flex items-center justify-between gap-2" style="background-color: #E7E2D2;">
            <h2 class="text-sm font-black text-[#5C4632] uppercase tracking-wide">Danh sách đơn đặt vé</h2>
            <span class="px-2.5 py-0.5 rounded-lg bg-white border border-[#DFD9C8] text-[#5C4632] font-bold text-xs">
                {{ $bookings->total() }} đơn
            </span>
        </div>

        <div class="divide-y divide-slate-200">
            @forelse($bookings as $booking)
                @php
                    $trip = $booking->trip;
                    $route = $trip?->route;
                    $vehicle = $trip?->vehicle;
                    $tickets = $booking->tickets;
                    $statuses = $tickets->pluck('status')->unique();

                    if ($statuses->count() === 1 && $statuses->first() === 'completed') {
                        $bookingStatus = 'completed';
                    } elseif ($statuses->count() === 1 && $statuses->first() === 'used') {
                        $bookingStatus = 'used';
                    } elseif ($statuses->count() === 1 && $statuses->first() === 'cancelled') {
                        $bookingStatus = 'cancelled';
                    } elseif ($statuses->contains('pending')) {
                        $bookingStatus = 'pending';
                    } else {
                        $bookingStatus = 'paid';
                    }
                @endphp

                <!-- Dòng tóm tắt đơn đặt -->
                @php
                    $isCounterOrder = $booking->isCounterBooking();
                    $counterStaff = $booking->counterStaff();
                    $canEditCounterPassenger = $isCounterOrder
                        && !in_array($bookingStatus, ['cancelled', 'completed'], true)
                        && ($trip?->status !== 'completed');
                @endphp
                <div class="px-5 py-3.5 transition-colors grid grid-cols-12 items-center gap-3 {{ $isCounterOrder ? 'bg-[#F3F0E6] hover:bg-[#E7E2D2]' : 'bg-white hover:bg-[#F9F8F4]' }}">
                    <!-- Mã đơn, Số lượng vé & Hình thức thanh toán -->
                    <div class="col-span-6 sm:col-span-3 lg:col-span-2 min-w-0">
                        <div class="font-mono font-black text-[#5C4632] text-sm truncate">#{{ $booking->booking_code }}</div>
                        <div class="text-[11px] font-bold text-slate-500">{{ $tickets->count() }} vé</div>
                        <div class="mt-1">
                            @if($isCounterOrder)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#DFD9C8] text-[#5C4632] text-[10px] font-extrabold">
                                    <i class="fa-solid fa-cash-register text-[9px]" aria-hidden="true"></i>
                                    <span>Tại quầy</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#F9F8F4] border border-[#DFD9C8] text-[#5C4632] text-[10px] font-bold">
                                    <i class="fa-solid fa-globe text-[9px]" aria-hidden="true"></i>
                                    <span>Online</span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Khách hàng -->
                    <div class="col-span-6 sm:col-span-3 lg:col-span-2 min-w-0">
                        <div class="font-bold text-slate-900 text-[13px] truncate">{{ $booking->passenger_name ?? 'Khách lẻ' }}</div>
                        <div class="text-xs text-slate-500 font-mono truncate">{{ $booking->passenger_phone ?? '---' }}</div>
                    </div>

                    <!-- Chuyến xe -->
                    <div class="col-span-12 sm:col-span-6 lg:col-span-3 min-w-0">
                        @if($trip && $route)
                            <div class="font-bold text-slate-900 text-[13px] truncate">
                                {{ $route->origin }} ➔ {{ $route->destination }}
                            </div>
                            <div class="text-xs text-slate-600 mt-0.5 flex flex-wrap items-center gap-1.5">
                                <span class="font-bold text-[#5C4632]">{{ \Carbon\Carbon::parse($trip->departure_time)->format('H:i • d/m/Y') }}</span>
                                <span class="text-slate-300">|</span>
                                <span class="font-mono font-semibold text-slate-700">{{ $vehicle?->license_plate }}</span>
                                @if($vehicle?->assistant_phone)
                                    <span class="text-slate-300">|</span>
                                    <span class="font-mono font-semibold text-[#5C4632]" title="SĐT lơ xe">Lơ xe: {{ $vehicle->assistant_phone }}</span>
                                @endif
                            </div>
                        @else
                            <span class="text-slate-400 italic text-xs">Chuyến không tồn tại</span>
                        @endif
                    </div>

                    <!-- Ghế trong đơn -->
                    <div class="col-span-6 lg:col-span-2 flex flex-wrap gap-1">
                        @foreach($tickets as $tk)
                            <span class="px-2 py-0.5 rounded-md bg-[#DFD9C8] text-[#5C4632] font-mono font-bold text-[11px]">
                                {{ $tk->tripSeat?->seat_code ?? '---' }}
                            </span>
                        @endforeach
                    </div>

                    <!-- Tổng tiền -->
                    <div class="col-span-6 sm:col-span-3 lg:col-span-1 text-right font-mono font-black text-[#5C4632] text-sm whitespace-nowrap">
                        {{ number_format($booking->total_amount, 0, ',', '.') }}đ
                    </div>

                    <!-- Trạng thái & Nút xem chi tiết -->
                    <div class="col-span-12 sm:col-span-9 lg:col-span-2 flex items-center justify-end gap-2">
                        @if($bookingStatus === 'paid')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap"
                                  style="background-color: #ECFDF5; color: #047857; border: 1px solid #6EE7B7;">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color: #10B981;"></span>
                                Đã thanh toán
                            </span>
                        @elseif($bookingStatus === 'completed')
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap"
                                  style="background-color: #F5F3FF; color: #6D28D9; border: 1px solid #C4B5FD;">
                                <i class="fa-solid fa-circle-check text-[10px]"></i>
                                Đã hoàn thành
                            </span>
                        @elseif($bookingStatus === 'used')
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap"
                                  style="background-color: #EFF6FF; color: #1D4ED8; border: 1px solid #93C5FD;">
                                <i class="fa-solid fa-check-double text-[10px]"></i>
                                Đã lên xe
                            </span>
                        @elseif($bookingStatus === 'cancelled')
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap"
                                  style="background-color: #FFF1F2; color: #BE123C; border: 1px solid #FDA4AF;">
                                <i class="fa-solid fa-ban text-[10px]"></i>
                                Đã hủy
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap"
                                  style="background-color: #FEF3C7; color: #B45309; border: 1px solid #FCD34D;">
                                <span class="w-1.5 h-1.5 rounded-full animate-pulse" style="background-color: #F59E0B;"></span>
                                Chờ thanh toán
                            </span>
                        @endif

                        @if($canEditCounterPassenger)
                            <button type="button" @click.stop="editBookingId = {{ $booking->id }}"
                                    class="px-2.5 py-1 rounded-lg bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] border border-[#DFD9C8] font-bold text-xs transition-colors cursor-pointer whitespace-nowrap inline-flex items-center gap-1">
                                <i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i>
                                <span>Sửa</span>
                            </button>
                        @endif

                        <button type="button" @click.stop="activeBookingId = {{ $booking->id }}"
                                class="px-2.5 py-1 rounded-lg bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] border border-[#DFD9C8] font-bold text-xs transition-colors cursor-pointer whitespace-nowrap">
                            Chi tiết
                        </button>
                    </div>
                </div>

                <!-- Modal Chi Tiết Đơn Đặt Vé -->
                <template x-teleport="body">
                    <div x-show="activeBookingId === {{ $booking->id }}"
                         x-cloak
                         @click.self="activeBookingId = null"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[2px]">
                        <div x-show="activeBookingId === {{ $booking->id }}"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                             class="bg-white rounded-2xl border border-[#DFD9C8] shadow-2xl w-full max-w-lg overflow-hidden">
                            <!-- Header -->
                            <div class="px-5 py-3.5 bg-[#F9F8F4] border-b border-[#DFD9C8] flex items-center justify-between">
                                <h3 class="text-sm font-black text-[#5C4632] flex items-center gap-2 uppercase tracking-wide">
                                    <i class="fa-solid fa-file-invoice text-[#5C4632]" aria-hidden="true"></i>
                                    <span>Chi tiết đơn #{{ $booking->booking_code }}</span>
                                </h3>
                                <button type="button" @click="activeBookingId = null" aria-label="Đóng"
                                        class="w-7 h-7 rounded-lg text-[#5C4632] hover:bg-[#DFD9C8]/50 flex items-center justify-center transition-colors cursor-pointer">
                                    <i class="fa-solid fa-xmark text-sm"></i>
                                </button>
                            </div>

                            <!-- Body -->
                            <div class="p-5 space-y-3.5 text-sm max-h-[75vh] overflow-y-auto">
                                <!-- Chuyến xe -->
                                <div class="p-3 rounded-xl bg-[#F9F8F4] border border-[#DFD9C8] space-y-1">
                                    <div class="text-xs font-bold text-[#5C4632] uppercase">Chuyến xe</div>
                                    @if($trip && $route)
                                        <div class="font-extrabold text-slate-900 text-base">
                                            {{ $route->origin }} ➔ {{ $route->destination }}
                                        </div>
                                        <div class="text-xs font-semibold text-slate-700 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                            <span class="text-[#5C4632] font-black">{{ \Carbon\Carbon::parse($trip->departure_time)->format('H:i') }}</span>
                                            <span>•</span>
                                            <span>{{ \Carbon\Carbon::parse($trip->departure_time)->format('d/m/Y') }}</span>
                                            <span>•</span>
                                            <span>{{ $vehicle?->vehicle_type }} ({{ $vehicle?->license_plate }})</span>
                                            @if($vehicle?->assistant_phone)
                                                <span>•</span>
                                                <span class="text-[#5C4632] font-mono">SĐT lơ xe: {{ $vehicle->assistant_phone }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <div class="text-slate-500 italic text-xs">Chuyến không tồn tại</div>
                                    @endif
                                </div>

                                <!-- Hành khách & SĐT -->
                                <div class="grid grid-cols-2 gap-3 p-3 rounded-xl bg-[#F9F8F4] border border-[#DFD9C8]">
                                    <div>
                                        <div class="text-xs font-bold text-slate-500 mb-0.5">Hành khách</div>
                                        <div class="font-extrabold text-slate-900 break-words">{{ $booking->passenger_name ?? 'Khách lẻ' }}</div>
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-slate-500 mb-0.5">Số điện thoại</div>
                                        <div class="font-mono font-extrabold text-slate-900">{{ $booking->passenger_phone ?? '---' }}</div>
                                    </div>
                                </div>

                                <!-- Thông tin người thực hiện & thời gian đặt -->
                                <div class="p-3 rounded-xl bg-[#F3F0E6] border border-[#DFD9C8] space-y-2.5">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-[#5C4632] uppercase flex items-center gap-1.5">
                                                <i class="fa-solid {{ $isCounterOrder ? 'fa-id-badge' : 'fa-user-check' }} text-xs" aria-hidden="true"></i>
                                                <span>{{ $isCounterOrder ? 'Người thực hiện (Đặt tại quầy)' : 'Người đặt (Đặt trực tuyến)' }}</span>
                                            </div>
                                            @if($isCounterOrder)
                                                <div class="font-extrabold text-slate-900 text-sm mt-0.5 break-words">
                                                    {{ $counterStaff?->full_name ?? 'Nhân viên quầy' }}
                                                </div>
                                                @if($counterStaff)
                                                    <div class="text-xs font-semibold text-slate-600 mt-0.5">
                                                        @if($counterStaff->username)
                                                            <span class="font-mono text-[#5C4632]">{{ '@' . $counterStaff->username }}</span>
                                                            <span>•</span>
                                                        @elseif($counterStaff->phone)
                                                            <span class="font-mono text-[#5C4632]">{{ $counterStaff->phone }}</span>
                                                            <span>•</span>
                                                        @endif
                                                        <span>{{ $counterStaff->role_label }}</span>
                                                    </div>
                                                @endif
                                            @else
                                                <div class="font-extrabold text-slate-900 text-sm mt-0.5 break-words">
                                                    {{ $booking->user?->full_name ?? $booking->passenger_name ?? 'Khách hàng' }}
                                                </div>
                                                @if($booking->user?->email || $booking->user?->phone)
                                                    <div class="text-xs font-semibold text-slate-600 mt-0.5">
                                                        {{ $booking->user?->email ?: $booking->user?->phone }}
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                        <span class="px-2.5 py-1 rounded-lg bg-[#DFD9C8] text-[#5C4632] font-extrabold text-xs whitespace-nowrap flex-shrink-0">
                                            {{ $isCounterOrder ? 'Bán tại quầy' : 'Đặt online' }}
                                        </span>
                                    </div>

                                    <div class="pt-2 border-t border-[#DFD9C8]/80 flex items-center justify-between text-xs">
                                        <span class="font-bold text-slate-600 flex items-center gap-1.5">
                                            <i class="fa-regular fa-clock text-[#5C4632]" aria-hidden="true"></i>
                                            <span>Thời gian đặt</span>
                                        </span>
                                        <span class="font-mono font-bold text-slate-900">
                                            {{ $booking->created_at ? $booking->created_at->format('H:i - d/m/Y') : 'Chưa ghi nhận' }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Thông tin in vé -->
                                @php $printedBy = $booking->printedByUser; @endphp
                                <div class="p-3 rounded-xl bg-[#F9F8F4] border border-[#DFD9C8] space-y-1.5 text-xs">
                                    <div class="text-xs font-bold text-[#5C4632] uppercase flex items-center justify-between gap-2">
                                        <span class="flex items-center gap-1.5">
                                            <i class="fa-solid fa-print text-xs" aria-hidden="true"></i>
                                            <span>Lịch sử in vé</span>
                                        </span>
                                        <span class="px-2 py-0.5 rounded-md bg-[#DFD9C8] text-[#5C4632] font-mono font-black text-[11px]">
                                            {{ (int) ($booking->print_count ?? 0) }} lần in
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-3 pt-1">
                                        <div>
                                            <div class="text-[11px] font-bold text-slate-500">Người in gần nhất</div>
                                            <div class="font-bold text-slate-900 mt-0.5 break-words">
                                                @if($printedBy)
                                                    {{ $printedBy->full_name }}
                                                    @if($printedBy->username)
                                                        <span class="font-mono text-[#5C4632] text-[11px]">({{ '@' . $printedBy->username }})</span>
                                                    @endif
                                                @else
                                                    <span class="text-slate-400 font-medium">Chưa in vé</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div>
                                            <div class="text-[11px] font-bold text-slate-500">Thời gian in vé</div>
                                            <div class="font-mono font-bold text-slate-900 mt-0.5">
                                                {{ $booking->printed_at ? $booking->printed_at->format('H:i - d/m/Y') : '---' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Danh sách vé & ghế trong đơn -->
                                <div class="p-3 rounded-xl bg-[#F9F8F4] border border-[#DFD9C8] space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-500">Danh sách vé ({{ $tickets->count() }} ghế)</span>
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($tickets as $tk)
                                                <span class="px-2.5 py-0.5 rounded-md bg-[#DFD9C8] text-[#5C4632] font-mono font-bold text-xs">
                                                    {{ $tk->tripSeat?->seat_code ?? '---' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="bg-white rounded-xl border border-[#DFD9C8] divide-y divide-slate-100">
                                        @foreach($tickets as $ticket)
                                            @php $isImmutable = in_array($ticket->status, ['used', 'completed', 'cancelled']); @endphp
                                            <div class="px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                                <div class="min-w-0">
                                                    <div class="font-mono font-bold text-slate-800">{{ $ticket->ticket_code }}</div>
                                                    <div class="text-[11px] text-slate-500">
                                                        {{ $ticket->tripSeat?->seat_code ?? '---' }} • <span class="font-mono font-semibold text-slate-700">{{ number_format($ticket->price, 0, ',', '.') }}đ</span>
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-1.5">
                                                    @if($ticket->status === 'paid')
                                                        <span class="px-2 py-0.5 rounded-full font-bold text-[11px]" style="background-color: #ECFDF5; color: #047857; border: 1px solid #6EE7B7;">Đã thanh toán</span>
                                                    @elseif($ticket->status === 'completed')
                                                        <span class="px-2 py-0.5 rounded-full font-bold text-[11px]" style="background-color: #F5F3FF; color: #6D28D9; border: 1px solid #C4B5FD;">Đã hoàn thành</span>
                                                    @elseif($ticket->status === 'used')
                                                        <span class="px-2 py-0.5 rounded-full font-bold text-[11px]" style="background-color: #EFF6FF; color: #1D4ED8; border: 1px solid #93C5FD;">Đã lên xe</span>
                                                    @elseif($ticket->status === 'cancelled')
                                                        <span class="px-2 py-0.5 rounded-full font-bold text-[11px]" style="background-color: #FFF1F2; color: #BE123C; border: 1px solid #FDA4AF;">Đã hủy</span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded-full font-bold text-[11px]" style="background-color: #FEF3C7; color: #B45309; border: 1px solid #FCD34D;">Chờ TT</span>
                                                    @endif

                                                    @if($ticket->status !== 'cancelled')
                                                        <a href="{{ route('admin.tickets.print', ['id' => $booking->id, 'ticket_id' => $ticket->id]) }}" target="_blank"
                                                           title="In vé {{ $ticket->ticket_code }}" aria-label="In vé {{ $ticket->ticket_code }}"
                                                           class="px-2 py-1 rounded-lg bg-[#F3F0E6] hover:bg-[#E7E2D2] border border-[#DFD9C8] text-[#5C4632] font-bold text-[11px] transition-colors">
                                                            <i class="fa-solid fa-print"></i>
                                                        </a>
                                                    @endif

                                                    @if(!$isImmutable)
                                                        @if($ticket->status === 'pending')
                                                            <form action="{{ route('admin.tickets.status', $ticket->id) }}" method="POST" class="inline">
                                                                @csrf
                                                                <input type="hidden" name="status" value="paid">
                                                                <button type="submit" data-confirm="Xác nhận ĐÃ THANH TOÁN cho vé #{{ $ticket->ticket_code }}?"
                                                                        class="px-2 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] cursor-pointer">
                                                                    Đã thu
                                                                </button>
                                                            </form>
                                                        @elseif($ticket->status === 'paid')
                                                            <form action="{{ route('admin.tickets.status', $ticket->id) }}" method="POST" class="inline">
                                                                @csrf
                                                                <input type="hidden" name="status" value="used">
                                                                <button type="submit" data-confirm="Xác nhận hành khách đã lên xe (vé #{{ $ticket->ticket_code }})?"
                                                                        class="px-2 py-1 rounded-lg bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] border border-[#DFD9C8] font-bold text-[11px] cursor-pointer">
                                                                    Lên xe
                                                                </button>
                                                            </form>
                                                        @endif

                                                        <form action="{{ route('admin.tickets.status', $ticket->id) }}" method="POST" class="inline">
                                                            @csrf
                                                            <input type="hidden" name="status" value="cancelled">
                                                            <button type="submit" data-confirm="Hủy vé #{{ $ticket->ticket_code }} và mở trống ghế này?" data-confirm-variant="danger"
                                                                    class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-[11px] cursor-pointer">
                                                                Hủy
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Hình thức thanh toán (chi tiết theo kênh đặt & phương thức) -->
                                @php
                                    if ($isCounterOrder) {
                                        if (in_array($booking->payment_method, ['transfer', 'bank_transfer'], true)) {
                                            $paymentDetailIcon = 'fa-qrcode';
                                            $paymentDetailLabel = 'Tại quầy — Chuyển khoản';
                                        } else {
                                            $paymentDetailIcon = 'fa-money-bill-wave';
                                            $paymentDetailLabel = 'Tại quầy — Tiền mặt';
                                        }
                                    } else {
                                        if (in_array($booking->payment_method, ['online', 'vnpay', 'transfer', 'bank_transfer'], true)) {
                                            $paymentDetailIcon = 'fa-credit-card';
                                            $paymentDetailLabel = 'Online — Chuyển khoản';
                                        } else {
                                            $paymentDetailIcon = 'fa-cash-register';
                                            $paymentDetailLabel = 'Online — Thanh toán tại quầy';
                                        }
                                    }
                                @endphp
                                <div class="flex items-center justify-between p-3 rounded-xl bg-[#F9F8F4] border border-[#DFD9C8]">
                                    <span class="text-xs font-bold text-slate-600">Hình thức thanh toán</span>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#DFD9C8] text-[#5C4632] font-bold text-xs">
                                        <i class="fa-solid {{ $paymentDetailIcon }}"></i> {{ $paymentDetailLabel }}
                                    </span>
                                </div>

                                <!-- Tổng thanh toán -->
                                <div class="pt-2.5 border-t border-[#DFD9C8] flex items-center justify-between">
                                    <span class="text-sm font-extrabold text-slate-800">Tổng thanh toán:</span>
                                    <span class="text-2xl font-black text-[#5C4632] font-mono">
                                        {{ number_format($booking->total_amount, 0, ',', '.') }} đ
                                    </span>
                                </div>
                            </div>

                            <!-- Footer -->
                            <div class="px-5 py-3 bg-[#F9F8F4] border-t border-[#DFD9C8] flex items-center justify-end gap-2.5">
                                <button type="button" @click="activeBookingId = null"
                                        class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-sm transition-colors cursor-pointer">
                                    Đóng
                                </button>
                                @if($bookingStatus !== 'cancelled')
                                    <a href="{{ route('admin.tickets.print', $booking->id) }}" target="_blank"
                                       class="px-4 py-2 rounded-xl btn-sky-pink font-black text-sm shadow-xs flex items-center gap-2 transition-all active:scale-95">
                                        <i class="fa-solid fa-print" aria-hidden="true"></i>
                                        <span>In vé</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Modal Cập Nhật Thông Tin Hành Khách (Vé tại quầy) -->
                @if($canEditCounterPassenger)
                    <template x-teleport="body">
                        <div x-show="editBookingId === {{ $booking->id }}"
                             x-cloak
                             @click.self="editBookingId = null"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0"
                             x-transition:enter-end="opacity-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100"
                             x-transition:leave-end="opacity-0"
                             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[2px]">
                            <div x-show="editBookingId === {{ $booking->id }}"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                                 class="bg-white rounded-2xl border border-[#DFD9C8] shadow-2xl w-full max-w-md overflow-hidden">
                                <div class="px-5 py-3.5 bg-[#F9F8F4] border-b border-[#DFD9C8] flex items-center justify-between">
                                    <h3 class="text-sm font-black text-[#5C4632] flex items-center gap-2 uppercase tracking-wide">
                                        <i class="fa-solid fa-user-pen text-[#5C4632]" aria-hidden="true"></i>
                                        <span>Cập nhật đơn #{{ $booking->booking_code }}</span>
                                    </h3>
                                    <button type="button" @click="editBookingId = null" aria-label="Đóng"
                                            class="w-7 h-7 flex items-center justify-center cursor-pointer">
                                        <i class="fa-solid fa-xmark text-sm"></i>
                                    </button>
                                </div>

                                <form action="{{ route('admin.tickets.passenger.update', $booking->id) }}" method="POST" class="p-5 space-y-4">
                                    @csrf
                                    @method('PATCH')

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Họ và tên hành khách <span class="text-rose-500">*</span></label>
                                        <input type="text" name="passenger_name" value="{{ $booking->passenger_name }}" required maxlength="100"
                                               class="w-full h-10 px-3.5 bg-white border border-[#DFD9C8] rounded-xl text-sm font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#5C4632]/20 focus:border-[#5C4632]">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Số điện thoại <span class="text-rose-500">*</span></label>
                                        <input type="tel" name="passenger_phone" value="{{ $booking->passenger_phone }}" required pattern="0[0-9]{9}" maxlength="10"
                                               placeholder="0912345678"
                                               class="w-full h-10 px-3.5 bg-white border border-[#DFD9C8] rounded-xl text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#5C4632]/20 focus:border-[#5C4632]">
                                    </div>

                                    <div class="pt-2 flex items-center justify-end gap-2.5">
                                        <button type="button" @click="editBookingId = null"
                                                class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-sm transition-colors cursor-pointer">
                                            Hủy
                                        </button>
                                        <button type="submit"
                                                class="px-5 py-2 rounded-xl btn-sky-pink font-bold text-sm shadow-2xs transition-all cursor-pointer">
                                            Lưu thay đổi
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </template>
                @endif
            @empty
                <div class="py-12 px-4 text-center">
                    <div class="max-w-sm mx-auto space-y-2">
                        <div class="w-11 h-11 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-lg">
                            <i class="fa-solid fa-ticket-simple"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-800">Chưa có đơn đặt vé nào phù hợp</h3>
                        <p class="text-xs text-slate-500">Thử thay đổi từ khóa hoặc bộ lọc tìm kiếm.</p>
                        <div class="pt-1">
                            <a href="{{ route('admin.tickets.index') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                <span>Đặt lại bộ lọc</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        @if($bookings->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $bookings->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    // Tự động đồng bộ lại danh sách khi tab In vé ghi nhận lượt in mới
    window.addEventListener('storage', function (e) {
        if (e.key === 'hb_ticket_printed') {
            window.location.reload();
        }
    });
</script>
@endsection
