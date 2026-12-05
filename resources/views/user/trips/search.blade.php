@extends(auth()->user()?->isInternal() ? 'layouts.admin' : 'layouts.main')

@section('title', 'Tìm Kiếm Vé Xe - Bến Xe Hòa Bình')
@section('page-title', 'Tìm Kiếm Chuyến Xe')

@section(auth()->user()?->isInternal() ? 'admin-content' : 'content')
<div class="{{ auth()->user()?->isInternal() ? '' : 'bg-slate-100 py-8' }}">
    <div class="{{ auth()->user()?->isInternal() ? 'max-w-7xl mx-auto' : 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8' }}">
        <!-- Breadcrumb -->
        <nav class="flex text-xs text-slate-500 mb-4 space-x-2">
            <a href="{{ route('home') }}" class="hover:text-blue-600">Trang chủ</a>
            <span>/</span>
            <span class="text-slate-800 font-semibold">Tìm chuyến xe</span>
        </nav>

        <x-ui.step-progress :currentStep="1" />

        <!-- Search Bar Top: Bộ lọc chính duy nhất -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6 mb-8">
            <form action="{{ route('trips.search') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-end">
                <!-- Điểm đi (3 cols) -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fa-solid fa-location-crosshairs text-blue-600 mr-1"></i> Điểm đi
                    </label>
                    <select name="origin" class="w-full h-11 bg-slate-50 border border-slate-200 rounded-xl px-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                        <option value="">Tất cả điểm đi</option>
                        @foreach($origins as $orig)
                        <option value="{{ $orig }}" {{ request('origin') == $orig ? 'selected' : ($orig == 'Hòa Bình' && !request()->has('origin') ? 'selected' : '') }}>{{ $orig }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Điểm đến (4 cols) -->
                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fa-solid fa-location-dot text-rose-500 mr-1"></i> Điểm đến
                    </label>
                    <select name="destination" class="w-full h-11 bg-slate-50 border border-slate-200 rounded-xl px-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                        <option value="">Tất cả điểm đến</option>
                        @foreach($destinations as $dest)
                        <option value="{{ $dest }}" {{ request('destination') == $dest ? 'selected' : '' }}>{{ $dest }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Ngày đi (3 cols) -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fa-regular fa-calendar-days text-indigo-600 mr-1"></i> Ngày đi
                    </label>
                    <input type="date" name="date" value="{{ $date ?: date('Y-m-d') }}" min="{{ date('Y-m-d') }}" class="w-full h-11 bg-slate-50 border border-slate-200 rounded-xl px-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                </div>

                <!-- Cụm nút: Đặt lại & Tìm kiếm (2 cols) -->
                <div class="md:col-span-2 flex items-end gap-2">
                    <!-- Nút Đặt lại (Icon tròn vuông, cùng chiều cao h-11) -->
                    <a href="{{ route('trips.search') }}" class="w-11 h-11 flex-shrink-0 rounded-xl border border-slate-300 hover:border-slate-400 bg-slate-50 hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition-all flex items-center justify-center cursor-pointer shadow-xs" title="Đặt lại bộ lọc tìm kiếm">
                        <i class="fa-solid fa-rotate-left text-sm"></i>
                    </a>

                    <!-- Nút Tìm kiếm (Cùng chiều cao h-11) -->
                    <button type="submit" class="flex-1 h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-sm hover:shadow transition-all flex items-center justify-center space-x-2 cursor-pointer">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        <span>Tìm kiếm</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Main Results: Tràn rộng toàn màn hình -->
        <div class="space-y-4">
            <div class="flex items-center justify-between pb-2">
                <h2 class="text-base font-bold text-slate-900">
                    Danh sách chuyến xe phù hợp ({{ $trips->count() }})
                </h2>
            </div>

            @forelse($trips as $trip)
            @php
            $availableSeats = $trip->tripSeats->where('status', 'available')->count();
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm hover:border-blue-400 hover:shadow-md transition-all">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                    <!-- Left: License Plate, Route, Timing & Departure Date -->
                    <div class="space-y-3 flex-1">
                        <!-- Vehicle, Status Tags & Ngày xuất bến -->
                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Ngày xuất bến rõ ràng -->
                            <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center gap-1.5">
                                <i class="fa-regular fa-calendar-check text-indigo-600"></i>
                                <span>Ngày xuất bến: {{ \Carbon\Carbon::parse($trip->departure_time)->format('d/m/Y') }}</span>
                            </span>

                            <span class="font-bold text-slate-900 text-sm font-mono bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200/80">
                                <i class="fa-solid fa-bus text-blue-600 mr-1.5"></i>{{ $trip->vehicle->license_plate }}
                            </span>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200">
                                {{ $trip->vehicle->vehicle_type }}
                            </span>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-lg {{ $availableSeats > 5 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                <i class="fa-solid fa-couch mr-1"></i>Còn {{ $availableSeats }} / {{ $trip->vehicle->total_seats }} chỗ trống
                            </span>
                        </div>

                        <!-- Departure & Arrival Journey Timeline -->
                        <div class="flex items-center space-x-4 sm:space-x-8 text-sm pt-1">
                            <div class="min-w-[100px]">
                                <span class="text-2xl font-bold text-blue-700 block leading-none">{{ \Carbon\Carbon::parse($trip->departure_time)->format('H:i') }}</span>
                                <span class="text-xs text-slate-600 font-semibold mt-1 block">{{ $trip->route->origin }}</span>
                            </div>

                            <div class="flex flex-col items-center flex-shrink-0 px-2">
                                <span class="text-[11px] text-slate-500 font-medium mb-1">~{{ round($trip->route->duration_minutes / 60, 1) }} giờ</span>
                                <div class="w-20 sm:w-28 h-0.5 bg-slate-300 relative flex items-center justify-center">
                                    <span class="w-2 h-2 rounded-full bg-blue-600 absolute left-0"></span>
                                    <i class="fa-solid fa-arrow-right text-[10px] text-slate-400 absolute right-0"></i>
                                </div>
                                <span class="text-[11px] text-slate-400 mt-1">{{ $trip->route->distance_km }} km</span>
                            </div>

                            <div class="min-w-[110px]">
                                <span class="text-2xl font-bold text-rose-600 block leading-none">{{ \Carbon\Carbon::parse($trip->arrival_time)->format('H:i') }}</span>
                                <span class="text-xs text-slate-600 font-semibold mt-1 block">{{ $trip->route->destination }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Price & Dual Action Buttons (Xem chi tiết + Đặt vé) -->
                    <div class="flex flex-row lg:flex-col items-center lg:items-end justify-between gap-3 pt-4 lg:pt-0 border-t lg:border-t-0 border-slate-100 flex-shrink-0">
                        <div class="text-left lg:text-right">
                            <span class="text-[11px] text-slate-400 block font-medium">Giá vé niêm yết</span>
                            <span class="text-xl sm:text-2xl font-bold text-rose-600 leading-tight">{{ number_format($trip->ticket_price, 0, ',', '.') }} đ</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <!-- Nút Xem chi tiết -->
                            <a href="{{ route('trips.show', $trip->id) }}" class="px-3.5 py-2.5 rounded-xl border border-slate-200 hover:border-blue-500 hover:bg-blue-50 text-slate-700 hover:text-blue-700 font-semibold text-xs transition-all flex items-center space-x-1.5" title="Xem lịch trình & thông tin chuyến">
                                <i class="fa-regular fa-eye"></i>
                                <span>Xem chi tiết</span>
                            </a>

                            <!-- Nút Đặt vé -->
                            <a href="{{ route('trips.show', $trip->id) }}" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-sm hover:shadow transition-all flex items-center space-x-1.5" title="Chọn vị trí ghế và đặt vé">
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
    </div>
</div>
</div>
@endsection