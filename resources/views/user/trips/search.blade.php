@extends('layouts.main')

@section('title', ($pageTitle ?? 'Tìm Kiếm Vé Xe') . ' - Bến Xe Hòa Bình')
@section('page-title', $pageTitle ?? 'Tìm Kiếm Chuyến Xe')

@section('content')
<div class="py-6 sm:py-8">
    <div class="w-full px-4 sm:px-6">
        @if($showStepProgress ?? false)
            <x-ui.step-progress :currentStep="1" />
        @endif

        <!-- Search Bar Top: Bộ lọc chính đồng bộ chuẩn hệ thống -->
        <div class="bg-white rounded-2xl shadow-2xs border border-[#DFD9C8] p-4 sm:p-5 mb-4">
            @php
                $selectedRouteId = (string) ($routeId ?? request('route_id', ''));
                $selectedRouteObj = $routes->firstWhere('id', (int) $selectedRouteId);
                $selectedRouteLabel = $selectedRouteObj ? ($selectedRouteObj->origin . ' ➔ ' . $selectedRouteObj->destination) : '';
            @endphp
            <form action="{{ $searchAction ?? route('trips.search') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-end">
                <!-- Tuyến đường (7 cols) -->
                <div class="md:col-span-7 relative"
                     x-data="{ open: false, selectedId: @js($selectedRouteId), selectedLabel: @js($selectedRouteLabel) }"
                     @click.outside="open = false"
                     @keydown.escape.window="open = false">
                    <label class="block text-xs font-extrabold text-[#5C4632] uppercase tracking-wide mb-1.5">
                        <i class="fa-solid fa-route text-[#5C4632] mr-1"></i> Tuyến đường
                    </label>
                    <input type="hidden" name="route_id" :value="selectedId">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            class="w-full h-10 bg-white border border-[#DFD9C8] focus:border-[#5C4632] focus:ring-2 focus:ring-[#5C4632]/20 rounded-xl px-3.5 text-sm font-semibold text-slate-800 flex items-center justify-between gap-2 transition-all cursor-pointer">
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
                        @foreach($routes as $routeItem)
                            @php $routeLabel = $routeItem->origin . ' ➔ ' . $routeItem->destination; @endphp
                            <button type="button"
                                    @click="selectedId = '{{ $routeItem->id }}'; selectedLabel = @js($routeLabel); open = false"
                                    :class="selectedId === '{{ $routeItem->id }}' ? 'bg-[#F3F0E6] text-[#5C4632] font-bold border border-[#DFD9C8]' : 'text-slate-800 hover:bg-[#F9F8F4] hover:text-[#5C4632] font-semibold'"
                                    class="w-[calc(100%-0.75rem)] mx-1.5 px-3 py-2 rounded-xl text-sm text-left flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                <span>{{ $routeLabel }}</span>
                                <i x-show="selectedId === '{{ $routeItem->id }}'" class="fa-solid fa-check text-xs text-[#5C4632]"></i>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Ngày đi (3 cols) -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-extrabold text-[#5C4632] uppercase tracking-wide mb-1.5">
                        <i class="fa-regular fa-calendar-days text-[#5C4632] mr-1"></i> Ngày đi
                    </label>
                    <div class="relative">
                        <input type="date" name="date" value="{{ $date ?: date('Y-m-d') }}" min="{{ date('Y-m-d') }}" class="w-full h-10 bg-white border border-[#DFD9C8] rounded-xl pl-3.5 pr-10 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-[#5C4632]/20 transition-all">
                        <i class="fa-regular fa-calendar-days text-[#5C4632] text-sm absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    </div>
                </div>

                <!-- Cụm nút: Đặt lại & Tìm kiếm (2 cols) -->
                <div class="md:col-span-2 flex items-end gap-2">
                    <a href="{{ $searchAction ?? route('trips.search') }}" class="w-10 h-10 flex-shrink-0 rounded-xl border border-[#DFD9C8] bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] transition-all flex items-center justify-center cursor-pointer shadow-2xs" title="Đặt lại bộ lọc tìm kiếm">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                    </a>

                    <button type="submit" class="flex-1 h-10 rounded-xl btn-sky font-bold text-sm shadow-2xs hover:shadow transition-all flex items-center justify-center space-x-2 cursor-pointer">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        <span>Tìm kiếm</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Main Results: 8/12 danh sách chuyến + 4/12 Mini Map Lộ trình -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start"
             x-data="{
                 selectedTripId: {{ $trips->first()?->id ?? 'null' }},
                 mapTripData: @js($trips->first() ? ($tripMapPayloads[$trips->first()->id] ?? null) : null),
                 tripMaps: @js($tripMapPayloads ?? []),
                 selectTripMap(tripId) {
                     this.selectedTripId = tripId;
                     this.mapTripData = this.tripMaps[tripId] || null;
                 }
             }">
            <div class="lg:col-span-8 space-y-2.5">

                @forelse($trips as $trip)
                @php
                    $availableSeats = $trip->tripSeats->where('status', 'available')->count();
                @endphp
                <div @click="selectTripMap({{ $trip->id }})"
                     :class="selectedTripId === {{ $trip->id }} ? 'border-sky-500 ring-2 ring-sky-200 bg-sky-100/70' : 'border-sky-200 bg-sky-50 hover:bg-sky-100 hover:border-sky-400'"
                     class="rounded-2xl border p-4 sm:p-5 shadow-xs transition-all cursor-pointer">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <!-- Left: Time, Route, Vehicle -->
                        <div class="flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-xl bg-[#F3F0E6] text-[#5C4632] border border-[#DFD9C8] text-xs font-bold">
                                    {{ \Carbon\Carbon::parse($trip->departure_time)->format('d/m/Y') }}
                                </span>
                                <span class="text-xs font-bold px-2.5 py-1 rounded-xl bg-white text-slate-900 border border-slate-200">
                                    {{ $trip->vehicle->vehicle_type }}
                                </span>
                                <span class="text-xs font-bold px-2.5 py-1 rounded-xl bg-white text-slate-900 border border-slate-200">
                                    <i class="fa-solid fa-couch text-[#5C4632] mr-1.5"></i>Còn {{ $availableSeats }} / {{ $trip->vehicle->total_seats }} chỗ trống
                                </span>
                            </div>

                            <!-- Departure & Arrival Journey Timeline + Mục Thời gian & Khoảng cách riêng bên cạnh -->
                            <div class="flex flex-wrap items-center gap-4 sm:gap-6 pt-1">
                                <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                                    <div class="min-w-[115px]">
                                        <div class="inline-flex items-center gap-1 text-[10px] font-extrabold uppercase tracking-wider text-[#5C4632] mb-0.5">
                                            <i class="fa-solid fa-bus text-[10px]"></i>
                                            <span>Điểm đi</span>
                                        </div>
                                        <span class="text-xl sm:text-[22px] font-black text-[#5C4632] block leading-none tabular-nums">{{ \Carbon\Carbon::parse($trip->departure_time)->format('H:i') }}</span>
                                        <span class="text-xs sm:text-sm text-slate-900 font-bold mt-1 block">{{ $trip->route->origin }}</span>
                                    </div>

                                    <div class="w-16 sm:w-24 flex items-center gap-1 flex-shrink-0">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#5C4632] flex-shrink-0"></span>
                                        <div class="flex-1 h-[2px] bg-gradient-to-r from-[#5C4632] to-[#8C7355] rounded-full"></div>
                                        <i class="fa-solid fa-location-dot text-[#5C4632] text-xs flex-shrink-0"></i>
                                    </div>

                                    <div class="min-w-[115px]">
                                        <div class="inline-flex items-center gap-1 text-[10px] font-extrabold uppercase tracking-wider text-[#5C4632] mb-0.5">
                                            <i class="fa-solid fa-location-dot text-[10px]"></i>
                                            <span>Điểm đến</span>
                                        </div>
                                        <span class="text-xl sm:text-[22px] font-black text-[#5C4632] block leading-none tabular-nums">{{ \Carbon\Carbon::parse($trip->arrival_time)->format('H:i') }}</span>
                                        <span class="text-xs sm:text-sm text-slate-900 font-bold mt-1 block">{{ $trip->route->destination }}</span>
                                    </div>
                                </div>

                                <!-- Mục riêng: Thời gian & Khoảng cách -->
                                <div class="flex sm:flex-col gap-3 sm:gap-1.5 pl-0 sm:pl-5 sm:border-l border-slate-200/80 text-xs flex-shrink-0">
                                    <div class="flex items-center gap-1.5 text-slate-700 font-semibold">
                                        <i class="fa-regular fa-clock text-[#5C4632] w-3.5 text-center"></i>
                                        <span>Thời gian: <strong class="text-slate-900">~{{ round($trip->route->duration_minutes / 60, 1) }} giờ</strong></span>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-slate-700 font-semibold">
                                        <i class="fa-solid fa-road text-[#5C4632] w-3.5 text-center"></i>
                                        <span>Quãng đường: <strong class="text-slate-900">{{ $trip->route->distance_km }} km</strong></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Price & Action Button -->
                        <div class="flex flex-row lg:flex-col items-center lg:items-end justify-between gap-2.5 pt-3 lg:pt-0 border-t lg:border-t-0 border-slate-200 flex-shrink-0">
                            <div class="text-left lg:text-right">
                                <span class="text-lg sm:text-xl font-extrabold text-slate-900 leading-tight">{{ number_format($trip->ticket_price, 0, ',', '.') }} đ</span>
                            </div>

                            <div class="flex items-center">
                                <a href="{{ route('trips.show', $trip->id) }}" @click.stop class="px-5 py-2.5 rounded-xl btn-sky-pink text-white font-bold text-sm shadow-sm hover:shadow transition-all flex items-center space-x-2" title="Chọn vị trí ghế và đặt vé">
                                    <i class="fa-solid fa-ticket"></i>
                                    <span>Đặt vé</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center shadow-sm">
                    <p class="text-sm font-semibold text-slate-600">Không tìm thấy vé hoặc đã hết chuyến xe trong ngày</p>
                </div>
                @endforelse
            </div>

            <!-- Mini Map Lộ trình bên phải (đồng bộ với Admin) -->
            <div class="lg:col-span-4 bg-sky-100/75 rounded-3xl border-2 border-sky-300 shadow-sm p-5 space-y-5 lg:sticky lg:top-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-extrabold text-sky-900 leading-tight">Lộ trình</h2>
                        <p class="text-xs text-slate-600 font-medium mt-1">Hành trình chi tiết</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-white border border-sky-200 text-sky-600 shadow-2xs flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-location-dot text-sm"></i>
                    </div>
                </div>

                <div x-show="mapTripData">
                    <x-trip-journey-map alpineTripExpr="mapTripData" :mini="true" mapHeightClass="h-56 lg:h-60" />
                </div>
                <div x-show="!mapTripData" class="h-56 lg:h-60 rounded-2xl bg-white/80 border border-sky-200 flex flex-col items-center justify-center text-center text-slate-500 text-xs">
                    <i class="fa-solid fa-map text-xl mb-1.5 text-sky-300"></i>
                    <span>Chưa có chuyến xe</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
