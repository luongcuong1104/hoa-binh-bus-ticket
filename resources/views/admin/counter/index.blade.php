@extends('layouts.admin')

@section('title', 'Bán Vé Tại Quầy - Bến Xe Hòa Bình')
@section('page-title', 'Bán vé tại quầy')

@section('admin-content')
@php
    $vType = $selectedTrip ? mb_strtolower($selectedTrip->vehicle->vehicle_type) : '';
    $isSleeper40 = str_contains($vType, 'giường') && !str_contains($vType, 'cabin');
    $isCabinVIP = str_contains($vType, 'cabin');
@endphp

<style>
    @keyframes pricePop {
        0% { transform: scale(1); }
        45% { transform: scale(1.08); }
        100% { transform: scale(1); }
    }
    .price-pop-anim {
        animation: pricePop 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    .counter-trip-card {
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease, background-color 0.18s ease;
    }
    .counter-trip-card:hover {
        transform: translateY(-1px);
    }
    #counter-seat-canvas button:not(:disabled) {
        transition: transform 0.16s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }
    #counter-seat-canvas button:not(:disabled):hover {
        transform: translateY(-1px) scale(1.03);
    }
    #counter-seat-canvas button:not(:disabled):active {
        transform: scale(0.94);
    }
</style>

<div class="h-[calc(100vh-7.5rem)] min-h-[540px] flex flex-col gap-2.5 overflow-hidden" x-data="counterTicketManager({{ $selectedTrip ? $selectedTrip->ticket_price : 0 }})">

    <!-- Thanh Lọc Nhanh -->
    <div class="bg-white px-3.5 py-2.5 rounded-2xl border border-slate-900/30 shadow-xs flex flex-wrap items-center justify-between gap-3 flex-shrink-0">
        <form action="{{ route('admin.counter.index') }}" method="GET" class="flex flex-wrap items-center gap-2 text-[13px]">
            <div class="relative">
                <select name="route_id" onchange="this.form.submit()" aria-label="Lọc theo tuyến đường"
                        class="h-10 pl-8 pr-7 bg-slate-50 border border-slate-300 rounded-xl text-[13px] leading-normal font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-orange-500">
                    <option value="">Tất cả tuyến đường</option>
                    @foreach($routes as $r)
                        <option value="{{ $r->id }}" {{ $routeId == $r->id ? 'selected' : '' }}>
                            {{ $r->origin }} ➔ {{ $r->destination }}
                        </option>
                    @endforeach
                </select>
                <i class="fa-solid fa-route absolute left-2.5 top-3 text-orange-600 text-xs pointer-events-none" aria-hidden="true"></i>
            </div>

            <div class="relative">
                <input type="date" name="date" value="{{ $date }}" min="{{ date('Y-m-d') }}" onchange="this.form.submit()" aria-label="Chọn ngày"
                       class="h-10 pl-8 pr-2.5 bg-slate-50 border border-slate-300 rounded-xl text-[13px] leading-normal font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-orange-500">
                <i class="fa-regular fa-calendar absolute left-2.5 top-3 text-orange-600 text-xs pointer-events-none" aria-hidden="true"></i>
            </div>

            <a href="{{ route('admin.counter.index') }}" class="h-10 w-10 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 flex items-center justify-center transition-colors" title="Đặt lại" aria-label="Đặt lại bộ lọc">
                <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
            </a>
        </form>
    </div>

    <!-- Layout 3 Cột -->
    <div class="flex-1 grid grid-cols-12 gap-3 min-h-0">

        <!-- CỘT 1: Danh sách chuyến xe (4 cols) -->
        <div class="col-span-4 bg-white rounded-2xl border border-slate-900/30 shadow-xs flex flex-col overflow-hidden">
            <div class="h-16 px-4 border-b border-slate-300 flex items-center justify-between bg-slate-50 flex-shrink-0">
                <span class="text-sm font-black text-slate-900 uppercase tracking-wide">
                    Chuyến Xe ({{ $trips->count() }})
                </span>
                <span class="text-xs text-slate-700 font-bold">{{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</span>
            </div>

            <div id="counter-trip-list" class="flex-1 overflow-y-auto p-2.5 space-y-2 min-h-0">
                @forelse($trips as $t)
                    @php
                        $totalCount = max((int) ($t->trip_seats_count ?? $t->tripSeats->count()), 1);
                        $avail = (int) ($t->available_seats_count ?? $t->tripSeats->where('status', 'available')->count());
                        $fillPercent = round((($totalCount - $avail) / $totalCount) * 100);
                        $active = $selectedTrip && $selectedTrip->id === $t->id;
                    @endphp
                    <a href="{{ route('admin.counter.index', ['trip_id' => $t->id, 'date' => $date, 'route_id' => $routeId]) }}"
                       class="counter-trip-card block p-3.5 rounded-xl border text-sm {{ $active ? 'bg-orange-50 border-orange-500 ring-2 ring-orange-500/25 shadow-sm' : 'bg-white border-slate-200 hover:border-orange-400 hover:shadow-xs' }}">
                        <div class="flex items-start justify-between gap-2 mb-1">
                            <span class="font-extrabold text-slate-900 leading-snug">{{ $t->route->origin }} ➔ {{ $t->route->destination }}</span>
                            <span class="font-mono font-black text-rose-600 text-[13px] flex-shrink-0">{{ number_format($t->ticket_price) }}đ</span>
                        </div>
                        <div class="text-xs text-slate-700 font-semibold mb-2 truncate">{{ $t->vehicle->vehicle_type }}</div>

                        <div class="flex items-center justify-between text-[13px] text-slate-800 mb-2">
                            <span class="font-black {{ $active ? 'text-orange-700' : 'text-blue-700' }} flex items-center gap-1.5">
                                @if($avail > 0)
                                    <span class="w-2 h-2 rounded-full {{ $active ? 'bg-orange-500' : 'bg-emerald-500' }} animate-pulse"></span>
                                @endif
                                <span>{{ \Carbon\Carbon::parse($t->departure_time)->format('H:i') }}</span>
                            </span>
                            <span class="font-mono text-xs px-2 py-0.5 rounded-md bg-slate-100 border border-slate-300 text-slate-800 font-bold">{{ $t->vehicle->license_plate }}</span>
                            <span class="font-extrabold {{ $avail > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ $avail > 0 ? "Còn {$avail}/{$totalCount}" : 'Hết chỗ' }}
                            </span>
                        </div>

                        <!-- Thanh trực quan tỷ lệ lấp đầy -->
                        <div class="w-full h-1.5 bg-slate-200/80 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-300 {{ $avail === 0 ? 'bg-rose-500' : ($fillPercent >= 70 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                                 style="width: {{ max($fillPercent, $avail > 0 ? 6 : 100) }}%;"></div>
                        </div>
                    </a>
                @empty
                    <div class="h-full flex flex-col items-center justify-center text-center p-4 text-slate-400 text-xs">
                        <i class="fa-solid fa-bus text-2xl mb-1.5 text-slate-300"></i>
                        <span>Không có chuyến xe nào trong ngày này</span>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- CỘT 2: Sơ đồ ghế xe (4 cols) -->
        <div class="col-span-4 bg-white rounded-2xl border border-slate-900/30 shadow-xs flex flex-col overflow-hidden">
            @if($selectedTrip)
                <div class="h-16 px-4 border-b border-slate-300 flex items-center justify-between gap-2 bg-slate-50 flex-shrink-0">
                    <span class="text-sm font-black text-slate-900 uppercase tracking-wide truncate">
                        Chọn vị trí ghế ngồi
                    </span>

                    @if($isSleeper40 || $isCabinVIP)
                        <div class="flex items-center gap-1 bg-slate-200 p-0.5 rounded-xl text-xs flex-shrink-0">
                            <button type="button" @click="activeFloorTab = 1"
                                    :class="activeFloorTab === 1 ? 'bg-orange-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                    class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer">Tầng 1</button>
                            <button type="button" @click="activeFloorTab = 2"
                                    :class="activeFloorTab === 2 ? 'bg-orange-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                    class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer">Tầng 2</button>
                        </div>
                    @endif
                </div>

                <div id="counter-seat-canvas" class="flex-1 overflow-y-auto p-3 min-h-0 flex items-start justify-center bg-slate-50/40">
                    <div class="w-full my-auto">
                        <x-bus.seat-map :trip="$selectedTrip" :compact="true" />
                    </div>
                </div>

                <!-- Chú thích sơ đồ ghế ở góc dưới -->
                <div class="px-3 py-2 border-t border-slate-300 bg-slate-50/90 flex flex-wrap items-center justify-end gap-x-3.5 gap-y-1.5 text-xs flex-shrink-0">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded border-2 border-sky-400 bg-sky-50"></span>
                        <span class="text-slate-800 font-bold">Trống</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded bg-blue-600 shadow-xs"></span>
                        <span class="text-blue-700 font-extrabold">Đang chọn</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded bg-slate-300 border border-slate-400"></span>
                        <span class="text-slate-700 font-semibold">Đã bán</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded border-2 border-amber-500 bg-amber-50"></span>
                        <span class="text-amber-800 font-extrabold">VIP</span>
                    </div>
                </div>
            @else
                <div class="flex-1 flex flex-col items-center justify-center text-center p-6 text-slate-400 text-xs">
                    <i class="fa-solid fa-hand-pointer text-3xl mb-2 text-slate-300"></i>
                    <span>Chọn 1 chuyến xe ở danh sách bên trái</span>
                </div>
            @endif
        </div>

        <!-- CỘT 3: Form Bán vé nhanh (4 cols) -->
        <div class="col-span-4 bg-white rounded-2xl border border-slate-900/30 shadow-xs flex flex-col overflow-hidden">
            <div class="h-16 px-4 border-b border-slate-300 flex items-center justify-between bg-slate-50 flex-shrink-0">
                <span class="text-sm font-black text-slate-900 uppercase tracking-wide">
                    Thông tin khách hàng
                </span>
                @if($selectedTrip)
                    <span class="text-[13px] font-black text-rose-600 font-mono bg-rose-50 border border-rose-200 px-2.5 py-0.5 rounded-lg">
                        {{ number_format($selectedTrip->ticket_price) }}đ/vé
                    </span>
                @endif
            </div>

            @if(!$selectedTrip)
                <div class="flex-1 flex flex-col items-center justify-center text-slate-600 text-sm font-semibold p-6 text-center">
                    <i class="fa-regular fa-ticket text-3xl mb-2 text-slate-400"></i>
                    <span>Chưa chọn chuyến</span>
                </div>
            @else
                <form x-ref="counterForm" action="{{ route('admin.counter.store') }}" method="POST" class="flex-1 flex flex-col justify-between p-4 min-h-0">
                    @csrf
                    <input type="hidden" name="trip_id" value="{{ $selectedTrip->id }}">

                    <div class="space-y-3.5 flex-1 overflow-y-auto pr-0.5">
                        <!-- Ghế đã chọn -->
                        <div>
                            <div class="flex items-center justify-between text-[13px] mb-1.5">
                                <span class="font-extrabold text-slate-800">Ghế đã chọn (<span x-text="selectedSeats.length" class="text-orange-600">0</span>)</span>
                                <button type="button" x-show="selectedSeats.length > 0" @click="clearSeats()" x-cloak
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-50 hover:bg-rose-100 border border-rose-200 text-xs font-bold text-rose-700 transition-colors cursor-pointer">
                                    <i class="fa-solid fa-rotate-left text-[10px]" aria-hidden="true"></i>
                                    <span>Bỏ chọn hết</span>
                                </button>
                            </div>
                            <template x-for="seat in selectedSeats" :key="seat">
                                <input type="hidden" name="seats[]" :value="seat">
                            </template>
                            <div class="min-h-11 p-2 rounded-xl border border-slate-300 bg-slate-50 flex flex-wrap gap-1.5 items-center">
                                <template x-if="selectedSeats.length === 0">
                                    <span class="text-slate-600 text-[13px] font-medium px-1">Chọn ghế trống trên sơ đồ</span>
                                </template>
                                <template x-for="seat in selectedSeats" :key="seat">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-600 text-white font-mono font-bold text-[13px] shadow-xs">
                                        <span x-text="seat"></span>
                                        <button type="button" @click="removeSeat(seat)" aria-label="Bỏ ghế" class="text-blue-100 hover:text-white cursor-pointer leading-none">✕</button>
                                    </span>
                                </template>
                            </div>
                        </div>

                        <!-- Khách hàng -->
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1">Họ tên khách *</label>
                                <input type="text" name="passenger_name" x-model="passengerName" required placeholder="Tên khách"
                                       class="w-full h-10 px-3 rounded-xl bg-white border border-slate-300 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:ring-2 focus:ring-orange-500">
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1">Số điện thoại *</label>
                                <input type="tel" name="passenger_phone" x-ref="phoneInput" x-model="passengerPhone"
                                       required maxlength="10" inputmode="numeric" pattern="0[0-9]{9}"
                                       @input="passengerPhone = passengerPhone.replace(/\D/g, '').slice(0, 10); $el.setCustomValidity('')"
                                       placeholder="09xxxxxxxx"
                                       class="w-full h-10 px-3 rounded-xl bg-white border border-slate-300 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:ring-2 focus:ring-orange-500">
                            </div>
                        </div>

                        <!-- Thanh toán -->
                        <div>
                            <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Hình thức thanh toán *</label>
                            <div class="grid grid-cols-2 gap-2.5 text-sm">
                                <label @click="paymentMethod = 'cash'"
                                       :class="paymentMethod === 'cash' ? 'border-emerald-500 bg-emerald-50 text-emerald-900 ring-2 ring-emerald-500/20' : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50'"
                                       class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all">
                                    <input type="radio" name="payment_method_type" value="cash" x-model="paymentMethod" class="text-emerald-600 focus:ring-emerald-500">
                                    <span class="font-bold text-[13px] flex items-center gap-1.5">
                                        <i class="fa-solid fa-money-bill-wave text-emerald-600"></i> Tiền mặt
                                    </span>
                                </label>
                                <label @click="paymentMethod = 'transfer'"
                                       :class="paymentMethod === 'transfer' ? 'border-blue-500 bg-blue-50 text-blue-900 ring-2 ring-blue-500/20' : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50'"
                                       class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all">
                                    <input type="radio" name="payment_method_type" value="transfer" x-model="paymentMethod" class="text-blue-600 focus:ring-blue-500">
                                    <span class="font-bold text-[13px] flex items-center gap-1.5">
                                        <i class="fa-solid fa-qrcode text-blue-600"></i> Chuyển khoản
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Chốt tiền & Nút xuất vé -->
                    <div class="pt-3 border-t border-slate-200 flex-shrink-0 space-y-2.5 mt-2">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-slate-800">Tổng thanh toán:</span>
                            <span id="counter-total-price"
                                  :class="priceAnimate ? 'price-pop-anim' : ''"
                                  class="text-2xl font-black text-rose-600 font-mono inline-block"
                                  x-text="formatCurrency(selectedSeats.length * {{ $selectedTrip->ticket_price }})">
                                0 đ
                            </span>
                        </div>

                        <button type="button"
                                @click="openConfirmModal()"
                                :disabled="selectedSeats.length === 0"
                                :class="selectedSeats.length > 0 ? 'bg-orange-600 hover:bg-orange-700 text-white shadow-md shadow-orange-600/20 cursor-pointer active:scale-[0.98]' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                class="w-full py-3 rounded-xl font-black text-sm flex items-center justify-center gap-2 transition-all">
                            <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                            <span>Kiểm tra thông tin</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>

    </div>

    @if($selectedTrip)
        <!-- Modal xác nhận thông tin trước khi bán -->
        <div x-show="showConfirmModal"
             x-cloak
             @keydown.escape.window="showConfirmModal = false"
             @click.self="showConfirmModal = false"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[2px]">
            <div x-show="showConfirmModal"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                 class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
                <!-- Header -->
                <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="text-sm font-black text-slate-900 flex items-center gap-2 uppercase tracking-wide">
                        <i class="fa-solid fa-file-invoice text-orange-600" aria-hidden="true"></i>
                        <span>Xác nhận thông tin bán vé</span>
                    </h3>
                    <button type="button" @click="showConfirmModal = false" aria-label="Đóng"
                            class="w-7 h-7 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-200/70 flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <!-- Nội dung kiểm tra -->
                <div class="p-5 space-y-3.5 text-sm">
                    <div class="p-3 rounded-xl bg-orange-50/70 border border-orange-200 space-y-1">
                        <div class="text-xs font-bold text-orange-700 uppercase">Chuyến xe</div>
                        <div class="font-extrabold text-slate-900 text-base">
                            {{ $selectedTrip->route->origin }} ➔ {{ $selectedTrip->route->destination }}
                        </div>
                        <div class="text-xs font-semibold text-slate-700 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                            <span class="text-orange-700 font-black">{{ \Carbon\Carbon::parse($selectedTrip->departure_time)->format('H:i') }}</span>
                            <span>•</span>
                            <span>{{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</span>
                            <span>•</span>
                            <span>{{ $selectedTrip->vehicle->vehicle_type }} ({{ $selectedTrip->vehicle->license_plate }})</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div>
                            <div class="text-xs font-bold text-slate-500 mb-0.5">Hành khách</div>
                            <div class="font-extrabold text-slate-900 break-words" x-text="passengerName"></div>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-500 mb-0.5">Số điện thoại</div>
                            <div class="font-mono font-extrabold text-slate-900" x-text="passengerPhone"></div>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                        <div class="text-xs font-bold text-slate-500">Ghế đã chọn</div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="seat in selectedSeats" :key="'confirm-' + seat">
                                <span class="px-2.5 py-0.5 rounded-md bg-blue-600 text-white font-mono font-bold text-xs" x-text="seat"></span>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-xs font-bold text-slate-600">Hình thức thanh toán</span>
                        <span x-show="paymentMethod === 'cash'" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-xs">
                            <i class="fa-solid fa-money-bill-wave"></i> Tiền mặt
                        </span>
                        <span x-show="paymentMethod === 'transfer'" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 font-bold text-xs">
                            <i class="fa-solid fa-qrcode"></i> Chuyển khoản
                        </span>
                    </div>

                    <div class="pt-2.5 border-t border-slate-200 space-y-2">
                        <div class="flex items-center justify-between text-[13px]">
                            <span class="font-semibold text-slate-600">Tạm tính:</span>
                            <span class="font-bold text-slate-800 font-mono">
                                <span x-text="selectedSeats.length"></span> vé x {{ number_format($selectedTrip->ticket_price) }}đ
                            </span>
                        </div>
                        <div class="flex items-center justify-between pt-1.5 border-t border-dashed border-slate-200">
                            <span class="text-sm font-extrabold text-slate-800">Tổng thanh toán:</span>
                            <span class="text-2xl font-black text-rose-600 font-mono"
                                  x-text="formatCurrency(selectedSeats.length * {{ $selectedTrip->ticket_price }})"></span>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showConfirmModal = false"
                            class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-sm transition-colors cursor-pointer">
                        Quay lại
                    </button>
                    <button type="button" @click="confirmSubmit()" :disabled="isSubmitting"
                            class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-60 text-white font-black text-sm shadow-md shadow-orange-600/20 flex items-center gap-2 transition-all active:scale-[0.98] cursor-pointer">
                        <i class="fa-solid fa-print" aria-hidden="true"></i>
                        <span x-text="isSubmitting ? 'Đang xuất vé...' : 'Xác nhận bán vé'"></span>
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>

<script>
function counterTicketManager(unitPrice) {
    return {
        unitPrice: unitPrice,
        selectedSeats: @json(old('seats', [])),
        passengerName: @json(old('passenger_name', '')),
        passengerPhone: @json(old('passenger_phone', '')),
        activeFloorTab: 1,
        paymentMethod: '{{ old('payment_method_type', 'cash') }}',
        priceAnimate: false,
        showConfirmModal: false,
        isSubmitting: false,

        openConfirmModal() {
            if (this.selectedSeats.length === 0) return;
            const phoneInput = this.$refs.phoneInput;
            if (phoneInput) {
                const trimmedPhone = (this.passengerPhone || '').trim();
                if (trimmedPhone.length > 0 && !/^0\d{9}$/.test(trimmedPhone)) {
                    phoneInput.setCustomValidity('Số điện thoại chưa đúng.');
                } else {
                    phoneInput.setCustomValidity('');
                }
            }
            if (this.$refs.counterForm && !this.$refs.counterForm.reportValidity()) {
                return;
            }
            this.showConfirmModal = true;
        },

        confirmSubmit() {
            if (this.isSubmitting || this.selectedSeats.length === 0) return;
            this.isSubmitting = true;
            this.$refs.counterForm.submit();
        },

        triggerPricePop() {
            this.priceAnimate = false;
            this.$nextTick(() => {
                this.priceAnimate = true;
                setTimeout(() => { this.priceAnimate = false; }, 260);
            });
        },

        isBooked(status) {
            return status === 'booked' || status === 'locked';
        },

        isSelected(seatCode) {
            return this.selectedSeats.includes(seatCode);
        },

        toggleSeat(seatCode, status) {
            if (this.isBooked(status)) return;
            const index = this.selectedSeats.indexOf(seatCode);
            if (index > -1) {
                this.selectedSeats.splice(index, 1);
            } else {
                this.selectedSeats.push(seatCode);
            }
            this.triggerPricePop();
        },

        removeSeat(seatCode) {
            const index = this.selectedSeats.indexOf(seatCode);
            if (index > -1) {
                this.selectedSeats.splice(index, 1);
                this.triggerPricePop();
            }
        },

        clearSeats() {
            this.selectedSeats = [];
            this.triggerPricePop();
        },

        getSeatClass(seatCode, status, isVip = false) {
            if (this.isBooked(status)) {
                return 'bg-slate-200 text-slate-400 border-slate-300 opacity-60 cursor-not-allowed';
            }
            if (this.isSelected(seatCode)) {
                return 'bg-blue-600 text-white border-blue-700 ring-2 ring-blue-400 shadow-sm scale-105';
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

        formatCurrency(num) {
            return new Intl.NumberFormat('vi-VN').format(num) + ' đ';
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const tripList = document.getElementById('counter-trip-list');
    if (!tripList) return;

    const savedScroll = sessionStorage.getItem('counter_trip_list_scroll');
    if (savedScroll !== null) {
        tripList.scrollTop = parseInt(savedScroll, 10) || 0;
    }

    tripList.addEventListener('click', (e) => {
        if (e.target.closest('a.counter-trip-card')) {
            sessionStorage.setItem('counter_trip_list_scroll', String(tripList.scrollTop));
        }
    });
});
</script>
@endsection
