@extends('layouts.admin')

@section('title', 'Bán Vé Tại Quầy - Bến Xe Hòa Bình')
@section('page-title', 'Bán vé tại quầy')

@section('admin-content')
@php
    $vType = $selectedTrip ? mb_strtolower($selectedTrip->vehicle->vehicle_type) : '';
    $isSleeper40 = str_contains($vType, 'giường') && !str_contains($vType, 'cabin');
    $isCabinVIP = str_contains($vType, 'cabin');
    $selectedRouteObj = !empty($routeId) ? $routes->firstWhere('id', (int) $routeId) : null;
    $selectedRouteLabel = $selectedRouteObj
        ? ($selectedRouteObj->origin . ' ➔ ' . $selectedRouteObj->destination)
        : '';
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

<div class="space-y-4 pb-4" x-data="counterTicketManager({{ $selectedTrip ? $selectedTrip->ticket_price : 0 }}, @js($selectedTripMap ?? null))">

    <!-- Thanh Lọc Nhanh: Chọn Tuyến đường + Ngày đi -->
    <div class="bg-white rounded-2xl shadow-2xs border border-[#DFD9C8] p-3.5 relative z-20">
        <form action="{{ route('admin.counter.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <!-- Tuyến đường (7 cols) -->
            <div class="md:col-span-7 flex items-center gap-2.5"
                 x-data="{ open: false, selectedId: @js((string) ($routeId ?? '')), selectedLabel: @js($selectedRouteLabel) }"
                 @click.outside="open = false"
                 @keydown.escape.window="open = false">
                <label class="text-xs font-extrabold text-[#5C4632] whitespace-nowrap flex-shrink-0">
                    <i class="fa-solid fa-route text-[#5C4632] mr-1"></i>Tuyến đường
                </label>
                <div class="relative flex-1 min-w-0">
                    <input type="hidden" name="route_id" :value="selectedId">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            class="w-full h-10 bg-white border border-[#DFD9C8] focus:border-[#5C4632] focus:ring-2 focus:ring-[#5C4632]/20 rounded-xl px-3.5 text-[13px] font-semibold text-slate-800 flex items-center justify-between gap-2 shadow-2xs transition-all cursor-pointer">
                        <span class="truncate" x-text="selectedLabel || 'Tất cả tuyến đường'"></span>
                        <i class="fa-solid fa-chevron-down text-xs text-[#5C4632] transition-transform duration-150 flex-shrink-0" :class="open ? 'rotate-180' : ''"></i>
                    </button>

                    <div x-show="open"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                         class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl border border-[#DFD9C8] shadow-xl py-1.5 max-h-72 overflow-y-auto z-50 space-y-0.5">
                        <button type="button"
                                @click="selectedId = ''; selectedLabel = ''; open = false"
                                :class="selectedId === '' ? 'bg-[#F3F0E6] text-[#5C4632] font-bold border border-[#DFD9C8]' : 'text-slate-800 hover:bg-[#F9F8F4] hover:text-[#5C4632] font-semibold'"
                                class="w-[calc(100%-0.75rem)] mx-1.5 px-3 py-2 rounded-xl text-sm text-left flex items-center justify-between gap-2 transition-colors cursor-pointer">
                            <span>Tất cả tuyến đường</span>
                            <i x-show="selectedId === ''" class="fa-solid fa-check text-xs text-[#5C4632]"></i>
                        </button>
                        @foreach($routes as $r)
                            @php $rLabel = $r->origin . ' ➔ ' . $r->destination; @endphp
                            <button type="button"
                                    @click="selectedId = '{{ $r->id }}'; selectedLabel = @js($rLabel); open = false"
                                    :class="selectedId === '{{ $r->id }}' ? 'bg-[#F3F0E6] text-[#5C4632] font-bold border border-[#DFD9C8]' : 'text-slate-800 hover:bg-[#F9F8F4] hover:text-[#5C4632] font-semibold'"
                                    class="w-[calc(100%-0.75rem)] mx-1.5 px-3 py-2 rounded-xl text-sm text-left flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                <span class="truncate">{{ $rLabel }}</span>
                                <i x-show="selectedId === '{{ $r->id }}'" class="fa-solid fa-check text-xs text-[#5C4632] flex-shrink-0"></i>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Ngày đi (3 cols) -->
            <div class="md:col-span-3 flex items-center gap-2">
                <label class="text-xs font-extrabold text-[#5C4632] whitespace-nowrap flex-shrink-0">Ngày đi</label>
                <div class="relative flex-1 min-w-0">
                    <input type="date" name="date" value="{{ $date }}" min="{{ date('Y-m-d') }}" aria-label="Chọn ngày"
                           class="w-full h-10 bg-white border border-[#DFD9C8] rounded-xl pl-3 pr-9 text-[13px] font-semibold text-slate-800 shadow-2xs focus:ring-2 focus:ring-[#5C4632]/20 transition-all">
                    <i class="fa-regular fa-calendar-days text-[#5C4632] text-sm absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                </div>
            </div>

            <!-- Cụm nút: Đặt lại & Tìm kiếm (2 cols) -->
            <div class="md:col-span-2 flex items-center gap-2">
                <a href="{{ route('admin.counter.index') }}" class="w-10 h-10 flex-shrink-0 rounded-xl border border-[#DFD9C8] bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] transition-all flex items-center justify-center cursor-pointer shadow-2xs" title="Đặt lại bộ lọc" aria-label="Đặt lại bộ lọc">
                    <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                </a>

                <button type="submit" class="flex-1 h-10 rounded-xl btn-sky font-bold text-[13px] shadow-2xs hover:shadow transition-all flex items-center justify-center space-x-1.5 cursor-pointer">
                    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                    <span>Tìm kiếm</span>
                </button>
            </div>
        </form>
    </div>

    <!-- HÀNG 1 (TRÊN CÙNG): Mục Chuyến xe đứng riêng, danh sách hiển thị dọc -->
    <div class="w-full bg-[#F9F8F4] rounded-2xl border border-[#DFD9C8] shadow-sm px-2.5 pt-2 pb-2.5">
        <div class="flex items-center px-1">
            <div class="flex items-center gap-1.5 min-w-0 text-xs font-extrabold text-[#5C4632] leading-none">
                <i class="fa-solid fa-bus text-xs text-[#5C4632] flex-shrink-0 leading-none" aria-hidden="true"></i>
                <h2 class="text-xs font-extrabold text-[#5C4632] leading-none m-0 truncate">Chuyến xe ({{ $trips->count() }})</h2>
                <span class="hidden sm:inline text-xs font-extrabold text-[#5C4632] leading-none truncate">· {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</span>
            </div>
        </div>

        <div id="counter-trip-list" class="mt-1.5 max-h-[260px] overflow-y-auto rounded-xl bg-white border border-[#DFD9C8] shadow-2xs p-2 space-y-2">
            @forelse($trips as $t)
                @php
                    $totalCount = max((int) ($t->trip_seats_count ?? $t->tripSeats->count()), 1);
                    $avail = (int) ($t->available_seats_count ?? $t->tripSeats->where('status', 'available')->count());
                    $availPercent = round(($avail / $totalCount) * 100);
                    $active = $selectedTrip && $selectedTrip->id === $t->id;
                    $depTime = \Carbon\Carbon::parse($t->departure_time);
                    $arrTime = $t->arrival_time
                        ? \Carbon\Carbon::parse($t->arrival_time)
                        : $depTime->copy()->addMinutes((int) ($t->route->duration_minutes ?? 120));
                @endphp
                <a href="{{ route('admin.counter.index', ['trip_id' => $t->id, 'date' => $date, 'route_id' => $routeId]) }}"
                   class="counter-trip-card px-4 py-3 rounded-xl border text-sm grid grid-cols-12 items-center gap-3 {{ $active ? 'bg-[#F3F0E6] border-[#DFD9C8] ring-1 ring-[#5C4632]/20 shadow-sm' : 'bg-white border-slate-200 hover:border-[#DFD9C8] hover:bg-[#F9F8F4] hover:shadow-xs' }}">
                    <!-- Giờ khởi hành - Cập bến -->
                    <div class="col-span-5 sm:col-span-3 flex items-center gap-2">
                        <span class="px-2.5 py-1.5 rounded-xl bg-[#F3F0E6] text-[#5C4632] border border-[#DFD9C8] font-mono font-black text-xs sm:text-sm inline-flex items-center gap-1.5 whitespace-nowrap">
                            @if($avail > 0)
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse flex-shrink-0"></span>
                            @endif
                            <span>{{ $depTime->format('H:i') }} - {{ $arrTime->format('H:i') }}</span>
                        </span>
                    </div>

                    <!-- Tuyến đường & Loại xe -->
                    <div class="col-span-7 sm:col-span-4 min-w-0">
                        <div class="font-extrabold text-[#5C4632] truncate">
                            {{ $t->route->origin }} <span class="text-[#5C4632]">➔</span> {{ $t->route->destination }}
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-xs text-[#5C4632]">
                            <span class="font-mono px-2 py-0.5 rounded bg-slate-100 border border-slate-300 text-[#5C4632] font-bold text-[11px]">{{ $t->vehicle->license_plate }}</span>
                            <span class="font-semibold truncate">{{ $t->vehicle->vehicle_type }}</span>
                        </div>
                    </div>

                    <!-- Tỷ lệ ghế trống -->
                    <div class="col-span-7 sm:col-span-3 space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-extrabold {{ $avail > 0 ? ($availPercent <= 30 ? 'text-amber-700' : 'text-emerald-700') : 'text-rose-600' }}">
                                {{ $avail > 0 ? "Còn {$avail}/{$totalCount} ghế" : 'Hết chỗ' }}
                            </span>
                            <span class="text-[11px] text-[#5C4632] font-bold font-mono">{{ $availPercent }}%</span>
                        </div>
                        <div class="w-full h-1.5 bg-[#DFD9C8]/70 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-300 {{ $avail === 0 ? 'bg-rose-500' : ($availPercent <= 30 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                                 style="width: {{ $availPercent }}%;"></div>
                        </div>
                    </div>

                    <!-- Giá vé -->
                    <div class="col-span-5 sm:col-span-2 text-right">
                        <span class="font-mono font-black text-[#5C4632] text-base sm:text-lg whitespace-nowrap">{{ number_format($t->ticket_price) }}đ</span>
                    </div>
                </a>
            @empty
                <div class="py-10 flex flex-col items-center justify-center text-center p-4 text-slate-400 text-xs">
                    <i class="fa-solid fa-bus text-2xl mb-1.5 text-[#5C4632]/40"></i>
                    <span>Không có chuyến xe nào trong ngày này</span>
                </div>
            @endforelse
        </div>
    </div>

    <!-- HÀNG 2: 3 mục Chọn vị trí ghế ngồi + Thông tin khách hàng + Lộ trình ngang hàng nhau -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">

        <!-- Ô 1: Khung chọn sơ đồ ghế (4 cols) -->
        <div class="lg:col-span-4 bg-sky-100/75 rounded-3xl border-2 border-sky-300 shadow-sm p-5 flex flex-col h-[500px]">
            <div class="flex items-center justify-between gap-3 flex-shrink-0">
                <div class="min-w-0">
                    <h2 class="text-base font-extrabold text-sky-900 leading-tight truncate">Chọn vị trí ghế ngồi</h2>
                    <p class="text-xs text-slate-600 font-medium mt-1 truncate">
                        {{ $selectedTrip ? ($selectedTrip->vehicle->vehicle_type . ' • ' . $selectedTrip->vehicle->license_plate) : 'Chọn chuyến xe ở trên' }}
                    </p>
                </div>

                <div class="w-10 h-10 rounded-xl bg-[#F3F0E6] border border-[#DFD9C8] text-[#5C4632] shadow-2xs flex items-center justify-center flex-shrink-0">
                    @if($selectedTrip && (str_contains(mb_strtolower($selectedTrip->vehicle->vehicle_type ?? ''), 'giường') || str_contains(mb_strtolower($selectedTrip->vehicle->vehicle_type ?? ''), 'cabin')))
                        <x-bus.bed-icon class="w-5 h-5 text-[#5C4632]" />
                    @else
                        <x-bus.seat-icon class="w-5 h-5 text-[#5C4632]" />
                    @endif
                </div>
            </div>

            <div class="mt-4 flex-1 overflow-hidden flex flex-col min-h-0">
                @if($selectedTrip)
                    <div id="counter-seat-canvas" class="flex-1 overflow-y-auto px-1 py-2 min-h-0 flex items-start justify-center">
                        <div class="w-full my-auto">
                            <x-bus.seat-map :trip="$selectedTrip" :compact="true" />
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
                @else
                    <div class="flex-1 flex flex-col items-center justify-center text-center p-6 text-slate-500 text-xs">
                        <i class="fa-solid fa-hand-pointer text-2xl mb-2 text-sky-300"></i>
                        <span>Chọn 1 chuyến xe ở danh sách phía trên</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Ô 2: Thông tin khách hàng (4 cols - ngang hàng ở giữa) -->
        <div class="lg:col-span-4 bg-sky-100/75 rounded-3xl border-2 border-sky-300 shadow-sm p-5 flex flex-col h-[500px]">
            <div class="flex items-center justify-between gap-3 flex-shrink-0">
                <div class="min-w-0">
                    <h2 class="text-base font-extrabold text-sky-900 leading-tight">Thông tin khách hàng</h2>
                    <p class="text-xs text-[#5C4632] font-bold mt-1 truncate">
                        <i class="fa-solid fa-id-badge mr-1 text-[11px]" aria-hidden="true"></i>NV bán vé: {{ auth()->user()?->full_name ?? 'Nhân viên quầy' }}{{ auth()->user()?->username ? ' (' . auth()->user()->username . ')' : '' }}
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-white border border-sky-200 text-sky-600 shadow-2xs flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-user-check text-sm"></i>
                </div>
            </div>

            <div class="mt-5 flex-1 rounded-2xl bg-white border border-sky-200 shadow-2xs overflow-hidden flex flex-col min-h-0">
                @if(!$selectedTrip)
                    <div class="flex-1 flex flex-col items-center justify-center text-slate-500 text-xs font-medium p-6 text-center">
                        <i class="fa-solid fa-ticket text-2xl mb-2 text-sky-300"></i>
                        <span>Chưa chọn chuyến xe</span>
                    </div>
                @else
                    <form x-ref="counterForm" action="{{ route('admin.counter.store') }}" method="POST" class="flex-1 flex flex-col justify-between p-4 min-h-0">
                        @csrf
                        <input type="hidden" name="trip_id" value="{{ $selectedTrip->id }}">

                        <div class="space-y-3.5 flex-1 overflow-y-auto pr-0.5">
                            <!-- Ghế đã chọn -->
                            <div>
                                <div class="flex items-center justify-between text-[13px] mb-1.5">
                                    <span class="font-extrabold text-slate-800">Ghế đã chọn (<span x-text="selectedSeats.length" class="text-sky-600">0</span>)</span>
                                    <button type="button" x-show="selectedSeats.length > 0" @click="clearSeats()" x-cloak
                                            title="Bỏ chọn hết" aria-label="Bỏ chọn hết"
                                            class="bg-transparent border-0 p-1 text-rose-700 hover:text-rose-800 transition-colors cursor-pointer leading-none">
                                        <i class="fa-solid fa-rotate-left text-base" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <template x-for="seat in selectedSeats" :key="seat">
                                    <input type="hidden" name="seats[]" :value="seat">
                                </template>
                                <div class="min-h-11 p-2 rounded-xl border border-slate-200 bg-slate-50 flex flex-wrap gap-1.5 items-center">
                                    <template x-if="selectedSeats.length === 0">
                                        <span class="text-slate-500 text-[13px] font-medium px-1">Chọn ghế trống trên sơ đồ</span>
                                    </template>
                                    <template x-for="seat in selectedSeats" :key="seat">
                                        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#DFD9C8] text-[#5C4632] font-mono font-bold text-sm shadow-[0_2px_6px_-1px_rgba(92,70,50,0.28)]">
                                            <span x-text="seat"></span>
                                            <button type="button" @click="removeSeat(seat)" aria-label="Bỏ ghế" class="bg-transparent border-0 p-0 text-[#5C4632]/75 hover:text-[#5C4632] cursor-pointer leading-none">✕</button>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <!-- Khách hàng -->
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[13px] font-bold text-slate-800 mb-1">Họ tên khách *</label>
                                    <input type="text" name="passenger_name" x-model="passengerName" required placeholder="Tên khách"
                                           class="w-full h-10 px-3 rounded-xl bg-white border border-slate-300 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                </div>
                                <div>
                                    <label class="block text-[13px] font-bold text-slate-800 mb-1">Số điện thoại *</label>
                                    <input type="tel" name="passenger_phone" x-ref="phoneInput" x-model="passengerPhone"
                                           required maxlength="10" inputmode="numeric" pattern="0[0-9]{9}"
                                           @input="passengerPhone = passengerPhone.replace(/\D/g, '').slice(0, 10); $el.setCustomValidity('')"
                                           placeholder="09xxxxxxxx"
                                           class="w-full h-10 px-3 rounded-xl bg-white border border-slate-300 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                </div>
                            </div>

                            <!-- Thanh toán -->
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Hình thức thanh toán *</label>
                                <div class="grid grid-cols-2 gap-2.5 text-sm">
                                    <label @click="paymentMethod = 'cash'"
                                           :class="paymentMethod === 'cash' ? 'border-transparent bg-[#DFD9C8] text-[#5C4632] shadow-[0_6px_14px_-3px_rgba(92,70,50,0.35),0_2px_6px_-1px_rgba(92,70,50,0.2)]' : 'border-slate-200 bg-white text-slate-800 hover:bg-[#F9F8F4]'"
                                           class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all">
                                        <input type="radio" name="payment_method_type" value="cash" x-model="paymentMethod" class="accent-[#5C4632] text-[#5C4632] focus:ring-[#5C4632]">
                                        <span class="font-bold text-[13px] flex items-center gap-1.5">
                                            <i class="fa-solid fa-money-bill-wave text-[#5C4632]"></i> Tiền mặt
                                        </span>
                                    </label>
                                    <label @click="paymentMethod = 'transfer'"
                                           :class="paymentMethod === 'transfer' ? 'border-transparent bg-[#DFD9C8] text-[#5C4632] shadow-[0_6px_14px_-3px_rgba(92,70,50,0.35),0_2px_6px_-1px_rgba(92,70,50,0.2)]' : 'border-slate-200 bg-white text-slate-800 hover:bg-[#F9F8F4]'"
                                           class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all">
                                        <input type="radio" name="payment_method_type" value="transfer" x-model="paymentMethod" class="accent-[#5C4632] text-[#5C4632] focus:ring-[#5C4632]">
                                        <span class="font-bold text-[13px] flex items-center gap-1.5">
                                            <i class="fa-solid fa-qrcode text-[#5C4632]"></i> Chuyển khoản
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Chốt tiền & Nút xuất vé -->
                        <div class="pt-3 border-t border-slate-100 flex-shrink-0 space-y-2.5 mt-2">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold text-slate-700">Tổng thanh toán:</span>
                                <span id="counter-total-price"
                                      :class="priceAnimate ? 'price-pop-anim' : ''"
                                      class="text-2xl font-black text-sky-700 font-mono inline-block"
                                      x-text="formatCurrency(selectedSeats.length * {{ $selectedTrip->ticket_price }})">
                                    0 đ
                                </span>
                            </div>

                            <button type="button"
                                    @click="openConfirmModal()"
                                    :disabled="selectedSeats.length === 0"
                                    :class="selectedSeats.length > 0 ? 'btn-sky-pink shadow-md shadow-sky-500/20 cursor-pointer active:scale-[0.98]' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                    class="w-full py-3 rounded-xl font-black text-sm flex items-center justify-center gap-2 transition-all">
                                <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                                <span>Kiểm tra thông tin</span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <!-- Ô 3: Mini Map Lộ trình (4 cols - ngang hàng bên phải) -->
        <div id="counter-route-map" class="lg:col-span-4 bg-sky-100/75 rounded-3xl border-2 border-sky-300 shadow-sm p-5 flex flex-col h-[500px]">
            <div class="flex items-center justify-between gap-3 flex-shrink-0">
                <div>
                    <h2 class="text-base font-extrabold text-sky-900 leading-tight">Lộ trình</h2>
                    <p class="text-xs text-slate-600 font-medium mt-1">Hành trình chi tiết</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-white border border-sky-200 text-sky-600 shadow-2xs flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-location-dot text-sm"></i>
                </div>
            </div>

            <div class="mt-5 flex-1 min-h-0">
                <div x-show="selectedTripMap" class="h-full">
                    <x-trip-journey-map alpineTripExpr="selectedTripMap" :mini="true" mapHeightClass="h-[392px]" />
                </div>
                <div x-show="!selectedTripMap" class="h-full rounded-2xl bg-white/80 border border-sky-200 flex flex-col items-center justify-center text-center p-4 text-slate-500 text-xs">
                    <i class="fa-solid fa-map text-xl mb-1.5 text-sky-300"></i>
                    <span>Chọn chuyến xe để xem lộ trình</span>
                </div>
            </div>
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
                 class="bg-white rounded-2xl border border-[#DFD9C8] shadow-2xl w-full max-w-md overflow-hidden">
                <!-- Header -->
                <div class="px-5 py-3.5 bg-[#F9F8F4] border-b border-[#DFD9C8] flex items-center justify-between">
                    <h3 class="text-sm font-black text-[#5C4632] flex items-center gap-2 uppercase tracking-wide">
                        <i class="fa-solid fa-file-invoice text-[#5C4632]" aria-hidden="true"></i>
                        <span>Xác nhận thông tin bán vé</span>
                    </h3>
                    <button type="button" @click="showConfirmModal = false" aria-label="Đóng"
                            class="w-7 h-7 rounded-lg text-[#5C4632] hover:bg-[#DFD9C8]/50 flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <!-- Nội dung kiểm tra -->
                @php
                    $selDep = \Carbon\Carbon::parse($selectedTrip->departure_time);
                    $selArr = $selectedTrip->arrival_time
                        ? \Carbon\Carbon::parse($selectedTrip->arrival_time)
                        : $selDep->copy()->addMinutes((int) ($selectedTrip->route->duration_minutes ?? 120));
                @endphp
                <div class="p-5 space-y-3.5 text-sm">
                    <div class="p-3 rounded-xl bg-[#F9F8F4] border border-[#DFD9C8] space-y-1">
                        <div class="text-xs font-bold text-[#5C4632] uppercase">Chuyến xe</div>
                        <div class="font-extrabold text-slate-900 text-base">
                            {{ $selectedTrip->route->origin }} ➔ {{ $selectedTrip->route->destination }}
                        </div>
                        <div class="text-xs font-semibold text-slate-700 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                            <span class="text-[#5C4632] font-black">{{ $selDep->format('H:i') }} - {{ $selArr->format('H:i') }}</span>
                            <span>•</span>
                            <span>{{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</span>
                            <span>•</span>
                            <span>{{ $selectedTrip->vehicle->vehicle_type }} ({{ $selectedTrip->vehicle->license_plate }})</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 p-3 rounded-xl bg-[#F9F8F4] border border-[#DFD9C8]">
                        <div>
                            <div class="text-xs font-bold text-slate-500 mb-0.5">Hành khách</div>
                            <div class="font-extrabold text-slate-900 break-words" x-text="passengerName"></div>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-500 mb-0.5">Số điện thoại</div>
                            <div class="font-mono font-extrabold text-slate-900" x-text="passengerPhone"></div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#F9F8F4] border border-[#DFD9C8]">
                        <span class="text-xs font-bold text-slate-600">Nhân viên bán vé</span>
                        <span class="text-xs font-extrabold text-[#5C4632]">
                            {{ auth()->user()?->full_name ?? 'Nhân viên quầy' }}{{ auth()->user()?->username ? ' (' . auth()->user()->username . ')' : '' }}
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-[#F9F8F4] border border-[#DFD9C8] space-y-2">
                        <div class="text-xs font-bold text-slate-500">Ghế đã chọn</div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="seat in selectedSeats" :key="'confirm-' + seat">
                                <span class="px-3 py-1 rounded-lg bg-[#DFD9C8] text-[#5C4632] font-mono font-bold text-sm shadow-[0_2px_6px_-1px_rgba(92,70,50,0.28)]" x-text="seat"></span>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#F9F8F4] border border-[#DFD9C8]">
                        <span class="text-xs font-bold text-slate-600">Hình thức thanh toán</span>
                        <span x-show="paymentMethod === 'cash'" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#DFD9C8] text-[#5C4632] font-bold text-xs shadow-[0_2px_6px_-1px_rgba(92,70,50,0.22)]">
                            <i class="fa-solid fa-money-bill-wave"></i> Tiền mặt
                        </span>
                        <span x-show="paymentMethod === 'transfer'" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#DFD9C8] text-[#5C4632] font-bold text-xs shadow-[0_2px_6px_-1px_rgba(92,70,50,0.22)]">
                            <i class="fa-solid fa-qrcode"></i> Chuyển khoản
                        </span>
                    </div>

                    <div class="pt-2.5 border-t border-[#DFD9C8] space-y-2">
                        <div class="flex items-center justify-between text-[13px]">
                            <span class="font-semibold text-slate-600">Tạm tính:</span>
                            <span class="font-bold text-slate-800 font-mono">
                                <span x-text="selectedSeats.length"></span> vé x {{ number_format($selectedTrip->ticket_price) }}đ
                            </span>
                        </div>
                        <div class="flex items-center justify-between pt-1.5 border-t border-dashed border-[#DFD9C8]">
                            <span class="text-sm font-extrabold text-slate-800">Tổng thanh toán:</span>
                            <span class="text-2xl font-black text-[#5C4632] font-mono"
                                  x-text="formatCurrency(selectedSeats.length * {{ $selectedTrip->ticket_price }})"></span>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-5 py-3.5 bg-[#F9F8F4] border-t border-[#DFD9C8] flex items-center justify-end gap-2.5">
                    <button type="button" @click="showConfirmModal = false"
                            class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-sm transition-colors cursor-pointer">
                        Quay lại
                    </button>
                    <button type="button" @click="confirmSubmit()" :disabled="isSubmitting"
                            class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-orange-700 disabled:opacity-60 text-white font-black text-sm shadow-md shadow-sky-500/20 flex items-center gap-2 transition-all active:scale-[0.98] cursor-pointer">
                        <i class="fa-solid fa-print" aria-hidden="true"></i>
                        <span x-text="isSubmitting ? 'Đang xuất vé...' : 'Xác nhận bán vé'"></span>
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>

<script>
function counterTicketManager(unitPrice, tripMap) {
    return {
        unitPrice: unitPrice,
        selectedTripMap: tripMap || null,
        selectedSeats: @json(old('seats', [])),
        passengerName: @json(old('passenger_name', '')),
        passengerPhone: @json(old('passenger_phone', '')),
        activeFloorTab: 1,
        paymentMethod: '{{ old('payment_method_type', 'cash') }}',
        priceAnimate: false,
        showConfirmModal: false,
        isSubmitting: false,

        scrollToMap() {
            document.getElementById('counter-route-map')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },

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
                return 'bg-[#DFD9C8] text-[#5C4632] border-transparent shadow-[0_6px_14px_-3px_rgba(92,70,50,0.38),0_2px_6px_-1px_rgba(92,70,50,0.22)] scale-105';
            }
            return 'border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] text-slate-900';
        },

        getSeatIconClass(seatCode, status, isVip = false) {
            if (this.isSelected(seatCode)) return 'text-[#5C4632]';
            if (this.isBooked(status)) return 'text-slate-400';
            return 'text-[#5C4632]';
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
