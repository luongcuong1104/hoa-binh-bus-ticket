@extends('layouts.main')

@section('title', 'Bến Xe Khách Hòa Bình - Đặt Vé Trực Tuyến Nhanh Chóng & An Toàn')

@section('content')
<!-- Hero Section -->
<section class="relative bg-gradient-to-br from-slate-950 via-blue-950 to-indigo-950 text-white pt-16 pb-28 overflow-hidden">
    <!-- Background glow elements -->
    <div class="absolute -top-40 -right-40 w-96 h-96 bg-blue-500/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <!-- Title & Subtitle -->
        <div class="text-center max-w-3xl mx-auto mb-10">
            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-semibold bg-blue-500/10 border border-blue-400/30 text-blue-300 mb-4 backdrop-blur">
                <i class="fa-solid fa-star text-amber-400 mr-2"></i> Cổng đặt vé xe trực tuyến - Bến xe Hòa Bình
            </span>
            <h1 class="text-2xl sm:text-4xl font-bold tracking-tight text-white leading-tight mb-3">
                Kết nối mọi hành trình từ <span class="bg-gradient-to-r from-blue-400 via-indigo-300 to-amber-300 bg-clip-text text-transparent">Bến xe Hòa Bình</span>
            </h1>
            <p class="text-sm sm:text-base text-slate-300 font-normal leading-relaxed">
                Tra cứu tuyến đường, giờ xuất bến và đặt vé xe khách, limousine đi Hà Nội, Hải Phòng, Nam Định, Tây Bắc nhanh chóng, thuận tiện.
            </p>
        </div>

        <!-- Search Box Card -->
        <div class="bg-white rounded-2xl shadow-2xl p-6 sm:p-8 text-slate-800 border border-slate-100 max-w-5xl mx-auto">
            <form action="{{ route('trips.search') }}" method="GET" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Origin -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                            <i class="fa-solid fa-location-crosshairs text-blue-600 mr-1"></i> Điểm đi
                        </label>
                        <select name="origin" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                            <option value="">Tất cả điểm đi</option>
                            @foreach($origins as $orig)
                                <option value="{{ $orig }}" {{ request('origin') == $orig ? 'selected' : ($orig == 'Hòa Bình' ? 'selected' : '') }}>
                                    {{ $orig }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Destination -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                            <i class="fa-solid fa-location-dot text-rose-500 mr-1"></i> Điểm đến
                        </label>
                        <select name="destination" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                            <option value="">Tất cả điểm đến</option>
                            @foreach($destinations as $dest)
                                <option value="{{ $dest }}" {{ request('destination') == $dest ? 'selected' : '' }}>
                                    {{ $dest }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Departure Date -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                            <i class="fa-regular fa-calendar-days text-indigo-600 mr-1"></i> Ngày đi
                        </label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                    </div>

                    <!-- Vehicle Type -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                            <i class="fa-solid fa-bus text-amber-500 mr-1"></i> Dòng xe
                        </label>
                        <select name="vehicle_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                            <option value="">Tất cả loại xe</option>
                            <option value="giường nằm">Xe giường nằm</option>
                            <option value="Limousine">Xe Limousine VIP</option>
                            <option value="ghế ngồi">Xe ghế ngồi</option>
                        </select>
                    </div>
                </div>

                <div class="pt-2 flex justify-center">
                    <button type="submit" class="w-full sm:w-auto px-8 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-lg shadow-blue-500/20 transition-all flex items-center justify-center space-x-2">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>Tìm kiếm chuyến xe</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Quick Stats Banner -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-12 max-w-4xl mx-auto text-center">
            <div class="bg-white/10 backdrop-blur rounded-2xl p-4 border border-white/10">
                <div class="text-xl sm:text-2xl font-bold text-blue-300">{{ $stats['total_routes'] }}</div>
                <div class="text-xs text-slate-300 mt-1">Tuyến xe xuất bến</div>
            </div>
            <div class="bg-white/10 backdrop-blur rounded-2xl p-4 border border-white/10">
                <div class="text-xl sm:text-2xl font-bold text-emerald-300">{{ $stats['total_vehicles'] }}</div>
                <div class="text-xs text-slate-300 mt-1">Phương tiện hiện đại</div>
            </div>
            <div class="bg-white/10 backdrop-blur rounded-2xl p-4 border border-white/10">
                <div class="text-xl sm:text-2xl font-bold text-amber-300">{{ $stats['total_trips_today'] }}</div>
                <div class="text-xs text-slate-300 mt-1">Chuyến xe hôm nay</div>
            </div>
            <div class="bg-white/10 backdrop-blur rounded-2xl p-4 border border-white/10">
                <div class="text-xl sm:text-2xl font-bold text-rose-300">{{ number_format($stats['total_passengers_served']) }}+</div>
                <div class="text-xs text-slate-300 mt-1">Lượt khách phục vụ</div>
            </div>
        </div>
    </div>
</section>

<!-- Today Featured Trips -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-10">
            <div>
                <span class="text-xs font-semibold text-blue-600">Lịch trình khởi hành</span>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">Chuyến xe đang mở bán hôm nay</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Cập nhật liên tục trạng thái ghế trống và thời gian xe xuất bến.</p>
            </div>
            <a href="{{ route('trips.search') }}" class="mt-4 md:mt-0 text-xs sm:text-sm font-semibold text-blue-600 hover:text-blue-800 flex items-center space-x-1">
                <span>Xem tất cả lịch trình</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($todayTrips as $trip)
                @php
                    $availableSeatsCount = $trip->tripSeats->where('status', 'available')->count();
                @endphp
                <div class="bg-slate-50 rounded-2xl border border-slate-200 p-5 hover:shadow-lg hover:border-blue-300 transition-all group flex flex-col justify-between">
                    <div>
                        <!-- Header: Vehicle Info -->
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200/80 mb-3">
                            <span class="font-bold text-sm text-slate-800 font-mono">{{ $trip->vehicle->license_plate }}</span>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-blue-100 text-blue-800">
                                {{ $trip->vehicle->vehicle_type }}
                            </span>
                        </div>

                        <!-- Route Timeline -->
                        <div class="space-y-3 mb-4">
                            <div class="flex items-start space-x-3">
                                <div class="w-6 flex flex-col items-center">
                                    <span class="w-3 h-3 rounded-full bg-blue-600"></span>
                                    <span class="w-0.5 h-8 bg-slate-300"></span>
                                    <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                                </div>
                                <div class="flex-grow space-y-3">
                                    <div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-base font-extrabold text-blue-700">{{ \Carbon\Carbon::parse($trip->departure_time)->format('H:i') }}</span>
                                            <span class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($trip->departure_time)->format('d/m/Y') }}</span>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-700">{{ $trip->route->origin }}</p>
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-base font-extrabold text-rose-600">{{ \Carbon\Carbon::parse($trip->arrival_time)->format('H:i') }}</span>
                                            <span class="text-xs text-slate-400">~{{ round($trip->route->duration_minutes / 60, 1) }}h</span>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-700">{{ $trip->route->destination }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Seats availability badge -->
                        <div class="flex items-center justify-between text-xs py-2 px-3 bg-white rounded-xl border border-slate-200/60 mb-4">
                            <span class="text-slate-500 flex items-center">
                                <i class="fa-solid fa-couch mr-1.5 text-blue-600"></i> Còn trống:
                            </span>
                            <span class="font-bold text-emerald-600">{{ $availableSeatsCount }} / {{ $trip->vehicle->total_seats }} chỗ</span>
                        </div>
                    </div>

                    <!-- Footer: Price & CTA -->
                    <div class="pt-3 border-t border-slate-200/80 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] text-slate-400 block font-medium">Giá vé</span>
                            <span class="text-lg font-black text-rose-600">{{ number_format($trip->ticket_price, 0, ',', '.') }} đ</span>
                        </div>
                        <a href="{{ route('trips.show', $trip->id) }}" class="px-4 py-2 rounded-xl bg-blue-600 group-hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition-all flex items-center space-x-1">
                            <span>Chọn Chỗ</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-12 text-center text-slate-400 bg-slate-50 rounded-2xl border border-slate-200">
                    <i class="fa-solid fa-bus-simple text-4xl mb-3 text-slate-300"></i>
                    <p class="font-bold text-slate-600">Hôm nay không còn chuyến xe nào mở bán</p>
                    <p class="text-xs text-slate-400 mt-1">Vui lòng tra cứu lịch trình các ngày kế tiếp</p>
                </div>
            @endforelse
        </div>
    </div>
</section>

<!-- Popular Routes -->
<section class="py-16 bg-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-10">
            <div>
                <span class="text-xs font-semibold text-blue-600">Hành trình kết nối</span>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">Tuyến đường trọng điểm xuất bến</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Các hành trình liên tỉnh có tần suất cao, xe chạy đều đặn mỗi ngày.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($popularRoutes as $route)
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs font-bold text-slate-400">Tuyến #{{ $route->id }}</span>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">
                            {{ $route->distance_km }} km (~{{ round($route->duration_minutes / 60, 1) }}h)
                        </span>
                    </div>

                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                            <i class="fa-solid fa-route text-lg"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">{{ $route->destination }}</h3>
                            <span class="text-xs text-slate-500">Xuất phát: {{ $route->origin }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs pt-2 border-t border-slate-100 mb-4">
                        <span class="text-slate-500">Giá vé cơ sở từ:</span>
                        <span class="font-bold text-rose-600 text-sm">{{ number_format($route->base_price, 0, ',', '.') }} đ</span>
                    </div>

                    <a href="{{ route('trips.search', ['destination' => $route->destination]) }}" class="block text-center py-2.5 rounded-xl bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 font-bold text-xs transition-colors">
                        Tìm Chuyến Ngay
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Vehicles List -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-10">
            <div>
                <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">Hệ thống xe chất lượng</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Phương Tiện Hoạt Động Tại Bến</h2>
                <p class="text-sm text-slate-500 mt-1">Đội ngũ phương tiện xe khách, Limousine cao cấp đảm bảo tiêu chuẩn an toàn kỹ thuật.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($vehicles as $v)
                <div class="bg-slate-50 rounded-2xl p-5 border border-slate-200 text-center hover:border-blue-400 hover:shadow-md transition-all">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center mx-auto mb-4 text-2xl font-bold shadow-md shadow-blue-500/20">
                        <i class="fa-solid fa-van-shuttle"></i>
                    </div>
                    <h3 class="font-extrabold text-slate-900 text-base font-mono mb-1">{{ $v->license_plate }}</h3>
                    <p class="text-xs text-slate-600 font-semibold mb-2">{{ $v->vehicle_type }}</p>
                    <div class="inline-flex items-center px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold">
                        <i class="fa-solid fa-couch mr-1.5"></i> {{ $v->total_seats }} chỗ ({{ $v->floors }} tầng)
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Trust & Service Commitments -->
<section class="py-16 bg-gradient-to-br from-slate-900 to-indigo-950 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <h2 class="text-2xl sm:text-3xl font-extrabold">Cam Kết Dịch Vụ Của Bến Xe Hòa Bình</h2>
            <p class="text-sm text-slate-300 mt-2">Mục tiêu mang đến cho hành khách dịch vụ vận tải chất lượng cao, đúng giờ và an toàn tuyệt đối.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="bg-white/5 border border-white/10 rounded-2xl p-6 backdrop-blur">
                <div class="w-12 h-12 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-ticket-simple"></i>
                </div>
                <h3 class="text-lg font-bold mb-2">Đặt Vé Minh Bạch & Giá Chuẩn</h3>
                <p class="text-sm text-slate-400 leading-relaxed">
                    Giá vé niêm yết công khai theo Sở GTVT tỉnh Hòa Bình. Cam kết không tăng giá bất thường vào dịp lễ tết và không thu thêm phí phụ thu.
                </p>
            </div>

            <div class="bg-white/5 border border-white/10 rounded-2xl p-6 backdrop-blur">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
                <h3 class="text-lg font-bold mb-2">Giữ Đúng Chỗ - Đúng Giờ Xuất Bến</h3>
                <p class="text-sm text-slate-400 leading-relaxed">
                    Hệ thống giữ vị trí ghế chính xác cho khách đặt vé. Xe xuất bến đúng giờ đã cam kết và không bắt khách dọc đường quá số người quy định.
                </p>
            </div>

            <div class="bg-white/5 border border-white/10 rounded-2xl p-6 backdrop-blur">
                <div class="w-12 h-12 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-headset"></i>
                </div>
                <h3 class="text-lg font-bold mb-2">Hỗ Trợ Hành Khách 24/7</h3>
                <p class="text-sm text-slate-400 leading-relaxed">
                    Đội ngũ trực ban bến xe và tổng đài luôn sẵn sàng giải đáp thắc mắc, hỗ trợ đổi chuyến, hoàn vé hoặc tìm kiếm hành lý thất lạc cho hành khách.
                </p>
            </div>
        </div>
    </div>
</section>
@endsection
