<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Bến Xe Khách Hòa Bình - Đặt Vé Xe Trực Tuyến</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_app.png') }}">
    <meta name="description" content="Hệ thống đặt vé xe khách trực tuyến Bến Xe Khách Hòa Bình. Tra cứu lịch trình, chọn ghế trực quan và thanh toán VNPay an toàn.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#F9F8F4] text-slate-900 antialiased overflow-x-clip">

    <!-- Header cố định (Phong cách Navbar01 của Railflow - Tông Xanh da trời & Trắng) -->
    <header class="sticky top-0 z-40 w-full border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
            <!-- Bên trái: Logo & Thương hiệu -->
            <div class="flex items-center gap-0 flex-shrink-0 select-none">
                <img src="{{ asset('images/logo_app.png') }}" alt="Logo Bến Xe Hòa Bình" class="w-[72px] h-[72px] object-contain">
                <span class="-ml-1 text-base sm:text-lg font-extrabold tracking-tight text-slate-900">Bến Xe Hòa Bình</span>
            </div>

            <!-- Ở giữa: Các nút text điều hướng chính -->
            <nav class="hidden md:flex items-center gap-1.5 text-sm font-semibold">
                <a href="{{ route('home') }}"
                   class="px-3.5 py-2 rounded-xl transition-colors {{ request()->routeIs('home') ? 'bg-[#F3F0E6] text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-[#F9F8F4]' }}">
                    Trang chủ
                </a>
                <a href="{{ route('customer.home') }}"
                   class="px-3.5 py-2 rounded-xl transition-colors {{ request()->routeIs('customer.home') ? 'bg-[#F3F0E6] text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-[#F9F8F4]' }}">
                    Trang khách hàng
                </a>
                @if(auth()->user()?->isInternal())
                    <a href="{{ auth()->user()->isStaff() ? route('admin.counter.index') : route('admin.dashboard') }}"
                       class="px-3.5 py-2 rounded-xl transition-colors text-slate-600 hover:text-slate-900 hover:bg-[#F9F8F4]">
                        Trang quản trị
                    </a>
                @endif
            </nav>

            <!-- Bên phải: Chuông thông báo + Menu tài khoản / Đăng nhập -->
            <div class="flex items-center gap-2.5 flex-shrink-0">
                @auth
                    <x-notification-bell align="right" />
                @endauth
                <x-user-menu />
            </div>
        </div>

        <!-- Thanh điều hướng phụ trên màn hình nhỏ -->
        <div class="md:hidden border-t border-slate-100 px-4 py-2 flex items-center justify-center gap-2 text-xs font-semibold bg-white">
            <a href="{{ route('home') }}" class="px-3 py-1.5 rounded-lg bg-sky-50 text-sky-700 font-bold">Trang chủ</a>
            <a href="{{ route('customer.home') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100">Trang khách hàng</a>
            @if(auth()->user()?->isInternal())
                <a href="{{ auth()->user()->isStaff() ? route('admin.counter.index') : route('admin.dashboard') }}"
                   class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-sky-50 hover:text-sky-700">Trang quản trị</a>
            @endif
        </div>
    </header>

    <main class="min-h-screen bg-[#F9F8F4] text-slate-900">
        <!-- Hero Section + Khung Tìm Kiếm Chuyến Xe trung tâm -->
        <section class="relative min-h-[calc(100vh-4rem)] w-full flex items-center justify-center overflow-hidden bg-[#F9F8F4] py-16 sm:py-20">

            <div class="relative z-10 w-full max-w-5xl mx-auto px-4 sm:px-6 text-center">
                <div class="mb-10 flex flex-col items-center gap-5">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-sky-200 text-sky-700 text-xs font-bold shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-[#5C4632] animate-pulse"></span>
                        <span>Bến Xe Khách Hòa Bình</span>
                    </span>

                    <h1 class="text-4xl sm:text-5xl md:text-6xl font-extrabold text-slate-900 max-w-4xl leading-[1.12] tracking-tight">
                        Tìm chuyến xe <span class="text-sky-600 italic">dễ dàng</span> cho mọi hành trình
                    </h1>

                    <p class="mx-auto max-w-2xl text-base sm:text-lg text-slate-500 font-medium">
                        Chọn tuyến đường và ngày khởi hành để xem chuyến phù hợp, đặt vé nhanh và theo dõi hành trình của bạn thật thuận tiện.
                    </p>
                </div>

                <!-- Khung Tìm Kiếm Chuyến Xe (Phong cách TripSearchForm của Railflow) -->
                <div class="w-full max-w-4xl mx-auto rounded-[1.75rem] bg-white p-5 sm:p-6 shadow-2xl shadow-sky-900/10 border border-sky-100 text-left">
                    <form action="{{ route('trips.search') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                        <!-- Tuyến đường -->
                        <div class="relative md:col-span-2"
                             x-data="{ open: false, selectedId: '', selectedLabel: '' }"
                             @click.outside="open = false"
                             @keydown.escape.window="open = false">
                            <label class="block text-xs font-bold text-slate-500 ml-1 mb-1.5">Tuyến đường</label>
                            <input type="hidden" name="route_id" :value="selectedId">
                            <button type="button"
                                    @click="open = !open"
                                    class="w-full h-12 bg-slate-50 hover:bg-slate-100 border border-slate-200/80 rounded-2xl px-4 text-sm font-semibold flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                    :class="selectedId ? 'text-slate-900' : 'text-slate-500'">
                                <span class="truncate" x-text="selectedLabel || 'Tất cả tuyến đường'"></span>
                                <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform" :class="open ? 'rotate-180' : ''"></i>
                            </button>

                            <div x-show="open" x-cloak
                                 class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl border border-sky-200 shadow-2xl py-1.5 max-h-64 overflow-y-auto z-50 space-y-0.5">
                                <button type="button" @click="selectedId = ''; selectedLabel = ''; open = false"
                                        :class="selectedId === '' ? 'bg-[#F3F0E6] text-[#5C4632] font-bold border border-[#DFD9C8]' : 'hover:bg-[#F9F8F4] font-semibold text-slate-700'"
                                        class="w-[calc(100%-0.75rem)] mx-1.5 px-3 py-2 rounded-xl text-sm text-left flex items-center justify-between cursor-pointer">
                                    <span>Tất cả tuyến đường</span>
                                    <i x-show="selectedId === ''" class="fa-solid fa-check text-xs text-[#5C4632]"></i>
                                </button>
                                @foreach($routes as $routeItem)
                                    @php $routeLabel = $routeItem->origin . ' ➔ ' . $routeItem->destination; @endphp
                                    <button type="button" @click="selectedId = '{{ $routeItem->id }}'; selectedLabel = @js($routeLabel); open = false"
                                            :class="selectedId === '{{ $routeItem->id }}' ? 'bg-[#F3F0E6] text-[#5C4632] font-bold border border-[#DFD9C8]' : 'hover:bg-[#F9F8F4] font-semibold text-slate-800'"
                                            class="w-[calc(100%-0.75rem)] mx-1.5 px-3 py-2 rounded-xl text-sm text-left flex items-center justify-between cursor-pointer">
                                        <span class="truncate">{{ $routeLabel }}</span>
                                        <i x-show="selectedId === '{{ $routeItem->id }}'" class="fa-solid fa-check text-xs text-[#5C4632]"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Ngày khởi hành -->
                        <div>
                            <label class="block text-xs font-bold text-slate-500 ml-1 mb-1.5">Ngày khởi hành</label>
                            <div class="relative">
                                <input type="date" name="date" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}"
                                       class="w-full h-12 bg-slate-50 hover:bg-slate-100 border border-slate-200/80 rounded-2xl px-4 text-sm font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:bg-white transition-all">
                            </div>
                        </div>

                        <!-- Nút tìm kiếm -->
                        <div>
                            <button type="submit"
                                    class="w-full h-12 rounded-2xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-sm shadow-lg shadow-sky-600/25 flex items-center justify-center gap-2 transition-all active:scale-[0.98] cursor-pointer">
                                <i class="fa-solid fa-magnifying-glass text-xs"></i>
                                <span>Tìm chuyến xe</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <!-- Các chuyến đi sắp khởi hành -->
        <section class="bg-[#F9F8F4] py-20 border-t border-slate-200/70">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-10 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900">
                            Các chuyến xe <span class="text-sky-600">sắp khởi hành</span>
                        </h2>
                    </div>

                    <a href="{{ route('trips.search') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 hover:border-sky-300 hover:bg-sky-50 text-sm font-bold text-slate-700 hover:text-sky-700 transition-colors w-fit">
                        <span>Tìm chuyến khác</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>

                @if($todayTrips->isEmpty())
                    <div class="rounded-3xl border border-dashed border-slate-200 bg-slate-50/70 px-6 py-12 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-sky-100 text-sky-600">
                            <i class="fa-regular fa-calendar-xmark"></i>
                        </div>
                        <h3 class="text-base font-bold text-slate-900">Chưa có chuyến sắp khởi hành</h3>
                        <p class="mt-1 text-sm text-slate-500">Hệ thống hiện chưa mở bán chuyến nào trong thời gian tới.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($todayTrips->take(4) as $trip)
                            @php
                                $depTime = \Carbon\Carbon::parse($trip->departure_time);
                                $arrTime = \Carbon\Carbon::parse($trip->arrival_time);
                            @endphp
                            <article class="group rounded-2xl bg-white p-4 sm:p-5 shadow-[0_8px_24px_-6px_rgba(15,23,42,0.08)] hover:shadow-[0_14px_32px_-6px_rgba(2,132,199,0.18)] transition-all duration-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                <div class="flex-1 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-1 rounded-xl bg-[#F3F0E6] text-[#5C4632] border border-[#DFD9C8] text-xs font-bold">
                                            {{ $depTime->format('d/m/Y') }}
                                        </span>
                                        <span class="text-xs font-bold px-2.5 py-1 rounded-xl bg-slate-50 text-slate-800">
                                            {{ $trip->vehicle->vehicle_type }}
                                        </span>
                                        <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-xl bg-[#F9F8F4] text-[#5C4632]">
                                            {{ $trip->vehicle->license_plate }}
                                        </span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-4 sm:gap-6 pt-1">
                                        <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                                            <div class="min-w-[115px]">
                                                <div class="inline-flex items-center gap-1 text-[10px] font-extrabold uppercase tracking-wider text-[#5C4632] mb-0.5">
                                                    <i class="fa-solid fa-bus text-[10px]"></i>
                                                    <span>Điểm đi</span>
                                                </div>
                                                <span class="text-xl sm:text-[22px] font-black text-[#5C4632] block leading-none tabular-nums">{{ $depTime->format('H:i') }}</span>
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
                                                <span class="text-xl sm:text-[22px] font-black text-[#5C4632] block leading-none tabular-nums">{{ $arrTime->format('H:i') }}</span>
                                                <span class="text-xs sm:text-sm text-slate-900 font-bold mt-1 block">{{ $trip->route->destination }}</span>
                                            </div>
                                        </div>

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

                                <div class="flex flex-row lg:flex-col items-center lg:items-end justify-between gap-2.5 pt-3 lg:pt-0 border-t lg:border-t-0 border-slate-100 flex-shrink-0">
                                    <div class="text-left lg:text-right">
                                        <span class="text-lg sm:text-xl font-extrabold text-slate-900 leading-tight">{{ number_format($trip->ticket_price, 0, ',', '.') }} đ</span>
                                    </div>
                                    <a href="{{ route('trips.show', $trip->id) }}"
                                       class="px-5 py-2.5 rounded-xl btn-sky-pink text-white font-bold text-sm shadow-sm hover:shadow transition-all inline-flex items-center gap-2">
                                        <i class="fa-solid fa-ticket"></i>
                                        <span>Đặt vé ngay</span>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <!-- Một nền tảng cho toàn bộ quy trình đặt vé (giống FeatureSection) -->
        <section class="bg-[#F9F8F4] py-20 border-t border-slate-200/70">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mx-auto mb-14 max-w-3xl text-center">
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 leading-tight">
                        Một nền tảng cho toàn bộ <span class="text-sky-600 italic">quy trình đặt vé</span>
                    </h2>
                    <p class="mt-3 text-base text-slate-500 font-medium">
                        Bến Xe Hòa Bình giúp hành khách tra cứu tuyến, chọn vị trí ghế trực quan, thanh toán linh hoạt và theo dõi lộ trình chuyến xe trên cùng một hệ thống.
                    </p>
                </div>

                <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                    <div class="group p-7 rounded-[1.75rem] border border-slate-200/80 bg-white shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1">
                        <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-600 mb-5 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-magnifying-glass text-lg"></i>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 mb-2">Tìm chuyến theo bến &amp; ngày</h3>
                        <p class="text-sm text-slate-500 leading-relaxed">Tra cứu nhanh hành trình từ Bến xe Hòa Bình đi các tỉnh theo ngày khởi hành.</p>
                    </div>

                    <div class="group p-7 rounded-[1.75rem] border border-slate-200/80 bg-white shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1">
                        <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-600 mb-5 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-couch text-lg"></i>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 mb-2">Chọn ghế trực quan</h3>
                        <p class="text-sm text-slate-500 leading-relaxed">Xem rõ ghế trống, ghế đã bán theo từng dòng xe ghế ngồi, giường nằm và cabin VIP.</p>
                    </div>

                    <div class="group p-7 rounded-[1.75rem] border border-slate-200/80 bg-white shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1">
                        <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-600 mb-5 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-credit-card text-lg"></i>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 mb-2">Thanh toán linh hoạt</h3>
                        <p class="text-sm text-slate-500 leading-relaxed">Thanh toán trực tuyến qua cổng VNPay hoặc giữ chỗ thanh toán trực tiếp tại quầy vé.</p>
                    </div>

                    <div class="group p-7 rounded-[1.75rem] border border-slate-200/80 bg-white shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1">
                        <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-600 mb-5 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-map-location-dot text-lg"></i>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 mb-2">Theo dõi hành trình</h3>
                        <p class="text-sm text-slate-500 leading-relaxed">Nhận thông báo sắp xuất bến, đang chạy, cập bến và xem lộ trình trên bản đồ trực quan.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer tối giản -->
    <footer class="border-t border-slate-200 bg-white py-10 text-center text-sm text-slate-500">
        <div class="max-w-7xl mx-auto px-4 flex flex-col items-center gap-2">
            <span class="font-extrabold text-sky-700 text-base">Bến Xe Khách Hòa Bình</span>
            <p>© 2026 Bến Xe Khách Hòa Bình. Hệ thống đặt vé xe khách và quản lý hành trình.</p>
        </div>
    </footer>

    @auth
        <x-trip-journey-map-scripts />
    @endauth
</body>
</html>
