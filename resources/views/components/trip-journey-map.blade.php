@props([
    'trip' => null,
    'routeModel' => null,
    'alpineTripExpr' => null,
    'mapHeightClass' => 'h-64 sm:h-72',
    'mini' => false,
])

@if($alpineTripExpr)
    @if($mini)
        <!-- Chế độ Mini Map tối giản (chỉ hiển thị bản đồ bo góc sạch sẽ, không lặp lại thông tin chi tiết) -->
        <div x-data="tripJourneyMapWidget('{{ route('map.roadGeometry') }}', true)"
             x-effect="renderFromTrip({{ $alpineTripExpr }})"
             class="relative rounded-2xl overflow-hidden bg-white border border-[#DFD9C8] shadow-2xs">
            <div x-ref="mapBox" class="w-full {{ $mapHeightClass }} z-10"></div>
            <div x-show="loadingRoute"
                 x-cloak
                 class="absolute top-2.5 left-2.5 z-20 px-2.5 py-1 rounded-lg bg-white/90 border border-[#DFD9C8] text-[10px] font-semibold text-[#5C4632] shadow-xs flex items-center gap-1.5">
                <i class="fa-solid fa-spinner fa-spin text-[9px]"></i>
                <span>Đang tải lộ trình...</span>
            </div>
        </div>
    @else
        <!-- Chế độ đầy đủ (dùng trong Modal chi tiết thông báo & Vé của tôi) -->
        <div x-data="tripJourneyMapWidget('{{ route('map.roadGeometry') }}', false)"
             x-effect="renderFromTrip({{ $alpineTripExpr }})"
             class="rounded-xl border border-[#DFD9C8] bg-[#F9F8F4] p-2.5 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-1.5 text-xs">
                <div class="font-bold text-slate-800 flex items-center gap-1.5 min-w-0">
                    <i class="fa-solid fa-route text-[#5C4632] flex-shrink-0"></i>
                    <span class="truncate" x-text="(tripData?.origin || '---') + ' ➔ ' + (tripData?.destination || '---')"></span>
                </div>
                <div class="flex items-center gap-2">
                    <template x-if="tripData?.trip_status === 'departed'">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                            </span>
                            <span x-text="tripData?.speed_kmh ? ('Đang chạy • ~' + tripData.speed_kmh + ' km/h') : 'Đang di chuyển'"></span>
                        </span>
                    </template>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border"
                          :class="statusBadgeClass()"
                          x-text="statusText()"></span>
                </div>
            </div>

            <!-- Thanh tiến độ A -> B -->
            <div x-show="tripData?.mode !== 'route'" class="bg-white rounded-xl border border-slate-200 p-2.5 space-y-1.5">
                <div class="flex items-center justify-between text-[11px] text-slate-500">
                    <span>Tiến độ hành trình</span>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                x-show="canReplayJourney()"
                                x-cloak
                                @click="replayJourneyAnimation()"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] border border-[#DFD9C8] font-bold text-[10px] transition-colors cursor-pointer">
                            <i class="fa-solid fa-rotate-right text-[9px]"></i>
                            <span>Xem lại hành trình</span>
                        </button>
                        <strong class="text-[#5C4632] font-mono" x-text="progress + '%'"></strong>
                    </div>
                </div>
                <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-[#5C4632] rounded-full transition-all duration-500" :style="'width: ' + progress + '%'"></div>
                </div>
                <div class="flex items-center justify-between gap-3 pt-1 text-[11px]">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="w-5 h-5 rounded-full bg-[#5C4632] text-white text-[9px] flex items-center justify-center flex-shrink-0"><i class="fa-solid fa-bus"></i></span>
                        <span class="font-bold text-slate-800 truncate" x-text="tripData?.origin || 'Bến đi'"></span>
                    </div>
                    <div class="flex items-center gap-1.5 min-w-0 justify-end">
                        <span class="font-bold text-slate-800 truncate text-right" x-text="tripData?.destination || 'Bến đến'"></span>
                        <span class="w-5 h-5 rounded-full bg-[#8C7355] text-white text-[10px] flex items-center justify-center flex-shrink-0"><i class="fa-solid fa-location-dot"></i></span>
                    </div>
                </div>
            </div>

            <!-- Bản đồ MapLibre GL -->
            <div class="relative rounded-xl overflow-hidden border border-sky-200 bg-white">
                <div x-ref="mapBox" class="w-full {{ $mapHeightClass }} z-10"></div>
                <div x-show="loadingRoute"
                     x-cloak
                     class="absolute top-2.5 left-2.5 z-20 px-2.5 py-1 rounded-lg bg-white/90 border border-sky-200 text-[11px] font-semibold text-sky-700 shadow-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                    <span>Đang tải đường bộ thực tế...</span>
                </div>
            </div>

            <!-- Thông tin chân bản đồ -->
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                <template x-if="tripData?.mode === 'route'">
                    <div>
                        <i class="fa-solid fa-road text-sky-600 mr-1"></i>
                        Cự ly: <strong class="text-slate-800" x-text="(tripData?.distance_km || 0) + ' km'"></strong>
                        <span class="mx-1 text-slate-300">•</span>
                        Thời gian dự kiến: <strong class="text-slate-800" x-text="(tripData?.duration_minutes || 0) + ' phút'"></strong>
                    </div>
                </template>
                <template x-if="tripData?.mode !== 'route'">
                    <div>
                        <i class="fa-regular fa-clock text-sky-600 mr-1"></i>
                        Khởi hành: <strong class="text-slate-800" x-text="tripData?.departure_formatted || '---'"></strong>
                        <span class="mx-1 text-slate-300">•</span>
                        Dự kiến đến: <strong class="text-slate-800" x-text="tripData?.arrival_formatted || '---'"></strong>
                    </div>
                </template>
                <div x-show="tripData?.license_plate">
                    Xe: <strong class="font-mono text-slate-800" x-text="tripData?.license_plate"></strong>
                    <template x-if="tripData?.assistant_phone">
                        <span> • Lơ xe: <strong class="font-mono text-sky-700" x-text="tripData?.assistant_phone"></strong></span>
                    </template>
                </div>
            </div>
        </div>
    @endif
@elseif($trip || $routeModel)
    @php
        $mapService = app(\App\Services\RouteMapService::class);
        $staticPayload = $trip
            ? $mapService->buildTripPayload($trip)
            : $mapService->buildRoutePayload($routeModel);
    @endphp
    <div x-data="{ staticTrip: @js($staticPayload) }">
        <x-trip-journey-map alpineTripExpr="staticTrip" :mini="$mini" :mapHeightClass="$mapHeightClass" />
    </div>
@endif
