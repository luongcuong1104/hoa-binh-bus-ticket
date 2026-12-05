@extends(auth()->user()?->isInternal() ? 'layouts.admin' : 'layouts.main')

@section('title', 'Chọn Ghế - ' . $trip->route->origin . ' ➔ ' . $trip->route->destination)
@section('page-title', 'Chọn Ghế Chuyến Xe')

@section(auth()->user()?->isInternal() ? 'admin-content' : 'content')
@php
    $vType = mb_strtolower($trip->vehicle->vehicle_type);
    $isTwoFloors = (str_contains($vType, 'giường') || str_contains($vType, 'cabin'));
    $availableCount = $trip->tripSeats->where('status', 'available')->count();
@endphp

<div class="bg-slate-100 py-5 min-h-[calc(100vh-80px)]" x-data="seatBooking({{ $trip->ticket_price }})">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Thanh tiến trình đặt vé -->
        <x-ui.step-progress :currentStep="2" />

        <!-- Header Thanh tóm tắt chuyến xe -->
        <div class="bg-white rounded-2xl border border-slate-200/80 px-4 py-3 shadow-xs mb-4 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-3">
                <a href="{{ route('trips.search') }}" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition-colors" title="Quay lại danh sách chuyến">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="text-sm sm:text-base font-black text-slate-900 flex items-center gap-2 leading-tight">
                        <span>{{ $trip->route->origin }}</span>
                        <i class="fa-solid fa-arrow-right text-xs text-slate-400"></i>
                        <span>{{ $trip->route->destination }}</span>
                        <span class="text-xs font-bold text-blue-700 bg-blue-50 border border-blue-200 px-2.5 py-0.5 rounded-lg ml-1">{{ $trip->vehicle->vehicle_type }}</span>
                    </h1>
                    <div class="text-xs text-slate-500 flex flex-wrap items-center gap-2 mt-1">
                        <span>Biển số: <strong class="text-slate-800 font-mono">{{ $trip->vehicle->license_plate }}</strong></span>
                        <span>•</span>
                        <span>Khởi hành: <strong class="text-blue-700">{{ \Carbon\Carbon::parse($trip->departure_time)->format('H:i - d/m/Y') }}</strong></span>
                        <span>•</span>
                        <span>Dự kiến: ~{{ round($trip->route->duration_minutes / 60, 1) }}h</span>
                    </div>
                </div>
            </div>

            <!-- Chú thích gọn & Đơn giá -->
            <div class="flex items-center gap-4">
                <div class="hidden md:flex items-center gap-3 text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded border border-sky-300 bg-sky-50 inline-block"></span>
                        <span class="text-slate-600">Trống</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-blue-600 border border-blue-700 inline-block"></span>
                        <span class="text-slate-900 font-bold">Đang chọn</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-slate-200 border border-slate-300 opacity-60 inline-block"></span>
                        <span class="text-slate-400">Đã bán</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded border border-amber-400 bg-amber-50 inline-block"></span>
                        <span class="text-amber-800 font-bold">VIP</span>
                    </div>
                </div>
                <div class="text-right pl-4 border-l border-slate-200">
                    <span class="text-[11px] text-slate-400 block font-medium">Giá vé chuẩn</span>
                    <span class="text-base sm:text-lg font-black text-rose-600 leading-none">{{ number_format($trip->ticket_price, 0, ',', '.') }} đ</span>
                </div>
            </div>
        </div>

        <!-- Khu vực 2 cột: Sơ đồ ghế (Trái) & Tóm tắt đặt vé (Phải) -->
        <div style="display: flex; flex-direction: row; flex-wrap: wrap; gap: 1.5rem; align-items: flex-start; width: 100%;">
            <!-- Cột trái: Sơ đồ xe đồng bộ qua Component -->
            <div style="flex: 1 1 540px; min-width: 320px;" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                @if($isTwoFloors)
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <span class="text-xs sm:text-sm font-bold text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-layer-group text-blue-600"></i> Chọn tầng xe:
                        </span>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="activeFloorTab = 1"
                                :class="activeFloorTab === 1 ? 'bg-blue-600 text-white font-bold shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                class="px-4 py-1.5 rounded-xl text-xs font-semibold transition-all cursor-pointer">
                                Tầng 1 (Dưới)
                            </button>
                            <button type="button" @click="activeFloorTab = 2"
                                :class="activeFloorTab === 2 ? 'bg-blue-600 text-white font-bold shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                class="px-4 py-1.5 rounded-xl text-xs font-semibold transition-all cursor-pointer">
                                Tầng 2 (Trên)
                            </button>
                        </div>
                    </div>
                @endif

                <x-bus.seat-map :trip="$trip" />
            </div>

            <!-- Cột phải: Thông tin đặt chỗ -->
            <div style="flex: 0 0 360px; max-width: 100%;" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm sticky top-24 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-receipt text-blue-600"></i>
                        <span>Thông tin đặt chỗ</span>
                    </h2>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">
                        Còn {{ $availableCount }} chỗ
                    </span>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5 text-xs">
                    <div class="flex justify-between items-start gap-2">
                        <span class="text-slate-500 font-medium">Chỗ đã chọn:</span>
                        <div class="text-right max-w-[200px]">
                            <template x-if="selectedSeats.length > 0">
                                <span class="font-black font-mono text-blue-700 text-sm leading-tight break-words" x-text="selectedSeats.join(', ')"></span>
                            </template>
                            <template x-if="selectedSeats.length === 0">
                                <span class="text-slate-400 italic">Nhấp vào sơ đồ ghế để chọn</span>
                            </template>
                        </div>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-slate-200/60">
                        <span class="text-slate-500 font-medium">Số lượng vé:</span>
                        <span class="font-bold text-slate-900 text-sm" x-text="selectedSeats.length + ' vé'"></span>
                    </div>
                </div>

                <div class="space-y-2 text-xs pt-1">
                    <div class="flex justify-between items-center text-slate-500">
                        <span class="font-medium">Đơn giá:</span>
                        <span class="font-mono text-slate-800 font-bold">{{ number_format($trip->ticket_price, 0, ',', '.') }} đ</span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-slate-100">
                        <span class="font-bold text-slate-900 text-sm">Tổng cộng:</span>
                        <span class="text-2xl font-black text-rose-600 font-mono" x-text="formatCurrency(totalPrice) + ' đ'"></span>
                    </div>
                </div>

                <form action="{{ route('booking.checkout') }}" method="GET" class="pt-2">
                    <input type="hidden" name="trip_id" value="{{ $trip->id }}">
                    <input type="hidden" name="seats" :value="selectedSeats.join(',')">

                    <button type="submit" :disabled="selectedSeats.length === 0"
                        class="w-full py-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-extrabold text-sm shadow-md shadow-blue-500/20 transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-[0.98]">
                        <span>Tiếp Tục Đặt Vé</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>
                </form>

                <div class="text-[11px] text-slate-400 text-center leading-tight pt-1">
                    <i class="fa-solid fa-shield-check text-emerald-500 mr-1"></i> Ghế sẽ được giữ tạm 15 phút để thanh toán.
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
                return 'bg-blue-600 text-white border-blue-700 ring-2 ring-blue-300 shadow-md scale-102';
            }
            if (isVip) {
                return 'border-amber-400 bg-amber-50 hover:bg-amber-100 text-amber-950';
            }
            return 'border-sky-300 bg-sky-50 hover:bg-sky-100 text-slate-800';
        },
        getSeatIconClass(seatCode, status, isVip = false) {
            if (this.isSelected(seatCode)) return 'text-white';
            if (this.isBooked(status)) return 'text-slate-400';
            if (isVip) return 'text-amber-600';
            return 'text-sky-600';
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
