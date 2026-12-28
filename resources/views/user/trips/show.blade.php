@extends('layouts.main')

@section('title', 'Chọn Ghế - ' . $trip->route->origin . ' ➔ ' . $trip->route->destination)
@section('page-title', 'Chọn Ghế Chuyến Xe')

@section('content')
@php
    $vType = mb_strtolower($trip->vehicle->vehicle_type);
    $isTwoFloors = false;
    $availableCount = $trip->tripSeats->where('status', 'available')->count();
@endphp

<div class="py-5 sm:py-6" x-data="seatBooking({{ $trip->ticket_price }})">
    <div class="w-full px-4 sm:px-6">

        <!-- Thanh tiến trình đặt vé -->
        <x-ui.step-progress :currentStep="2" />

        <!-- Header Thanh tóm tắt chuyến xe (cùng kích cỡ chữ, thẳng hàng 2 dòng đều nhau) -->
        <div class="bg-white rounded-2xl border border-sky-200 px-5 py-3.5 shadow-xs mb-4">
            <div class="flex flex-wrap items-start justify-between gap-4 sm:gap-6">
                <div class="min-w-0">
                    <span class="text-xs text-slate-400 font-semibold block mb-1">Tuyến đường</span>
                    <h1 class="text-sm sm:text-[15px] font-extrabold text-slate-900 flex flex-wrap items-center gap-1.5 leading-snug">
                        <span>{{ $trip->route->origin }}</span>
                        <i class="fa-solid fa-arrow-right text-xs text-sky-500"></i>
                        <span>{{ $trip->route->destination }}</span>
                    </h1>
                </div>

                <div>
                    <span class="text-xs text-slate-400 font-semibold block mb-1">Loại xe</span>
                    <span class="text-sm sm:text-[15px] font-extrabold text-sky-700 leading-snug block">{{ $trip->vehicle->vehicle_type }}</span>
                </div>

                <div>
                    <span class="text-xs text-slate-400 font-semibold block mb-1">Biển số</span>
                    <span class="text-sm sm:text-[15px] font-extrabold font-mono text-slate-900 leading-snug block">{{ $trip->vehicle->license_plate }}</span>
                </div>

                <div>
                    <span class="text-xs text-slate-400 font-semibold block mb-1">Khởi hành</span>
                    <span class="text-sm sm:text-[15px] font-extrabold text-sky-700 leading-snug block tabular-nums">{{ \Carbon\Carbon::parse($trip->departure_time)->format('H:i - d/m/Y') }}</span>
                </div>

                <div>
                    <span class="text-xs text-slate-400 font-semibold block mb-1">Thời gian</span>
                    <span class="text-sm sm:text-[15px] font-extrabold text-slate-900 leading-snug block">~{{ round($trip->route->duration_minutes / 60, 1) }} giờ</span>
                </div>

                <div class="sm:text-right">
                    <span class="text-xs text-slate-400 font-semibold block mb-1">Giá vé chuẩn</span>
                    <span class="text-sm sm:text-[15px] font-extrabold text-sky-700 leading-snug block tabular-nums">{{ number_format($trip->ticket_price, 0, ',', '.') }} đ</span>
                </div>
            </div>
        </div>

        <!-- Bố cục 3 cột ngang hàng giống Bán vé tại quầy: Chọn vị trí ghế ngồi | Thông tin đặt chỗ | Lộ trình -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">

            <!-- Ô 1: Khung chọn sơ đồ ghế (4 cols) -->
            <div class="lg:col-span-4 bg-sky-100/75 rounded-3xl border border-sky-200/80 shadow-sm p-5 flex flex-col h-[500px]">
                <div class="flex items-center justify-between gap-3 flex-shrink-0">
                    <div class="min-w-0">
                        <h2 class="text-base font-extrabold text-sky-900 leading-tight truncate">Chọn vị trí ghế ngồi</h2>
                    </div>

                    @if($isTwoFloors)
                        <div class="flex items-center gap-1 bg-[#F9F8F4] border border-[#DFD9C8] p-1 rounded-xl text-xs shadow-2xs flex-shrink-0">
                            <button type="button" @click="activeFloorTab = 1"
                                    :class="activeFloorTab === 1 ? 'bg-[#5C4632] text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                    class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer">Tầng 1</button>
                            <button type="button" @click="activeFloorTab = 2"
                                    :class="activeFloorTab === 2 ? 'bg-[#5C4632] text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                    class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer">Tầng 2</button>
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-xl bg-[#F3F0E6] border border-[#DFD9C8] text-[#5C4632] shadow-2xs flex items-center justify-center flex-shrink-0">
                            @if(str_contains(mb_strtolower($trip->vehicle->vehicle_type ?? ''), 'giường') || str_contains(mb_strtolower($trip->vehicle->vehicle_type ?? ''), 'cabin'))
                                <x-bus.bed-icon class="w-5 h-5 text-[#5C4632]" />
                            @else
                                <x-bus.seat-icon class="w-5 h-5 text-[#5C4632]" />
                            @endif
                        </div>
                    @endif
                </div>

                <div class="mt-4 flex-1 overflow-hidden flex flex-col min-h-0">
                    <div class="flex-1 overflow-y-auto px-1 py-2 min-h-0 flex items-start justify-center">
                        <div class="w-full my-auto">
                            <x-bus.seat-map :trip="$trip" :compact="true" />
                        </div>
                    </div>

                    <div class="px-3 pt-2.5 pb-1 border-t border-[#DFD9C8] flex flex-wrap items-center justify-center gap-x-3.5 gap-y-1.5 text-xs flex-shrink-0">
                        <div class="flex items-center gap-1.5">
                            <span class="w-3.5 h-3.5 rounded border border-[#DFD9C8] bg-[#F9F8F4]"></span>
                            <span class="text-slate-700 font-bold">Trống</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-3.5 h-3.5 rounded bg-[#DFD9C8] shadow-[0_2px_6px_-1px_rgba(92,70,50,0.4)]"></span>
                            <span class="text-[#5C4632] font-extrabold">Đang chọn</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-3.5 h-3.5 rounded bg-slate-300 border border-slate-400"></span>
                            <span class="text-slate-600 font-semibold">Đã bán</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ô 2: Thông tin đặt chỗ (4 cols - ở giữa) -->
            <div class="lg:col-span-4 bg-sky-100/75 rounded-3xl border border-sky-200/80 shadow-sm p-5 flex flex-col h-[500px]">
                <div class="flex items-center justify-between gap-3 flex-shrink-0">
                    <div>
                        <h2 class="text-base font-extrabold text-sky-900 leading-tight">Thông tin đặt chỗ</h2>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-white border border-sky-200 text-sky-600 shadow-2xs flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-receipt text-sm"></i>
                    </div>
                </div>

                <div class="mt-4 flex-1 rounded-2xl bg-white border border-sky-200 shadow-2xs overflow-hidden flex flex-col justify-between p-4 min-h-0">
                    <div class="space-y-3.5 flex-1 overflow-y-auto pr-0.5">
                        <div>
                            <div class="flex items-center justify-between text-[13px] mb-1.5">
                                <span class="font-extrabold text-slate-800">Ghế đã chọn (<span x-text="selectedSeats.length" class="text-sky-600">0</span>)</span>
                                <button type="button" x-show="selectedSeats.length > 0" @click="selectedSeats = []" x-cloak
                                        title="Bỏ chọn hết" aria-label="Bỏ chọn hết"
                                        class="bg-transparent border-0 p-1 text-rose-700 hover:text-rose-800 transition-colors cursor-pointer leading-none">
                                    <i class="fa-solid fa-rotate-left text-base" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="min-h-11 p-2 rounded-xl border border-slate-200 bg-slate-50 flex flex-wrap gap-1.5 items-center">
                                <template x-if="selectedSeats.length === 0">
                                    <span class="text-slate-500 text-[13px] font-medium px-1">Nhấp vào sơ đồ ghế để chọn</span>
                                </template>
                                <template x-for="seat in selectedSeats" :key="seat">
                                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#DFD9C8] text-[#5C4632] font-mono font-bold text-sm shadow-[0_2px_6px_-1px_rgba(92,70,50,0.28)]">
                                        <span x-text="seat"></span>
                                        <button type="button" @click="selectedSeats = selectedSeats.filter(s => s !== seat)" aria-label="Bỏ ghế" class="bg-transparent border-0 p-0 text-[#5C4632]/75 hover:text-[#5C4632] cursor-pointer leading-none">✕</button>
                                    </span>
                                </template>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5 text-xs">
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 font-medium">Số lượng vé:</span>
                                <span class="font-bold text-slate-900 text-sm" x-text="selectedSeats.length + ' vé'"></span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-slate-200/60">
                                <span class="text-slate-500 font-medium">Đơn giá:</span>
                                <span class="font-mono text-slate-800 font-bold">{{ number_format($trip->ticket_price, 0, ',', '.') }} đ</span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-slate-200/60">
                                <span class="font-bold text-slate-900 text-sm">Tổng cộng:</span>
                                <span class="text-xl font-black text-sky-700 font-mono" x-text="formatCurrency(totalPrice) + ' đ'"></span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 space-y-2 flex-shrink-0">
                        <form action="{{ route('booking.checkout') }}" method="GET">
                            <input type="hidden" name="trip_id" value="{{ $trip->id }}">
                            <input type="hidden" name="seats" :value="selectedSeats.join(',')">

                            <button type="submit" :disabled="selectedSeats.length === 0"
                                class="w-full py-3 rounded-xl btn-sky-pink disabled:bg-slate-200 disabled:bg-none disabled:text-slate-400 disabled:cursor-not-allowed text-white font-extrabold text-sm shadow-md shadow-sky-500/20 transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-[0.98]">
                                <span>Tiếp Tục Đặt Vé</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </button>
                        </form>

                        <div class="text-[11px] text-slate-400 text-center leading-tight">
                            <i class="fa-solid fa-shield-check text-emerald-500 mr-1"></i> Ghế sẽ được giữ tạm 15 phút để thanh toán.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ô 3: Mini Map Lộ trình (4 cols) -->
            <div class="lg:col-span-4 bg-sky-100/75 rounded-3xl border border-sky-200/80 shadow-sm p-5 flex flex-col h-[500px]">
                <div class="flex items-center justify-between gap-3 flex-shrink-0">
                    <div>
                        <h2 class="text-base font-extrabold text-sky-900 leading-tight">Lộ trình</h2>
                        <p class="text-xs text-slate-600 font-medium mt-1">Hành trình chi tiết</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-white border border-sky-200 text-sky-600 shadow-2xs flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-location-dot text-sm"></i>
                    </div>
                </div>

                <div class="mt-4 flex-1 min-h-0 flex flex-col">
                    <x-trip-journey-map :trip="$trip" :mini="true" mapHeightClass="h-[378px]" />
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function seatBooking(unitPrice) {
    return {
        unitPrice: unitPrice,
        selectedSeats: [],
        activeFloorTab: 1,

        isBooked(status) {
            return status === 'booked' || status === 'locked';
        },
        isSelected(seatCode) {
            return this.selectedSeats.includes(seatCode);
        },
        toggleSeat(seatCode, status) {
            if (this.isBooked(status)) return;
            const index = this.selectedSeats.indexOf(seatCode);
            if (index > -1) this.selectedSeats.splice(index, 1);
            else this.selectedSeats.push(seatCode);
        },
        getSeatClass(seatCode, status, isVip = false) {
            if (this.isBooked(status)) {
                return 'bg-slate-200 text-slate-400 border-slate-300 opacity-60 cursor-not-allowed';
            }
            if (this.isSelected(seatCode)) {
                return 'bg-[#DFD9C8] text-[#5C4632] border-transparent shadow-[0_6px_14px_-3px_rgba(92,70,50,0.38),0_2px_6px_-1px_rgba(92,70,50,0.22)] scale-105';
            }
            return 'border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] text-slate-900';
        },
        getSeatIconClass(seatCode, status, isVip = false) {
            if (this.isSelected(seatCode)) return 'text-[#5C4632]';
            if (this.isBooked(status)) return 'text-slate-400';
            return 'text-[#5C4632]';
        },
        get totalPrice() {
            return this.selectedSeats.length * this.unitPrice;
        },
        formatCurrency(num) {
            return new Intl.NumberFormat('vi-VN').format(num);
        }
    };
}
</script>
@endsection
