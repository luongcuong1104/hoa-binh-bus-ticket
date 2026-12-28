<!DOCTYPE html>
<html lang="vi" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Bến Xe Khách Hòa Bình - Hệ Thống Đặt Vé Xe Trực Tuyến')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_app.png') }}">
    <meta name="description" content="Hệ thống đặt vé xe khách trực tuyến Bến xe Hòa Bình. Tra cứu lịch trình, giá vé các tuyến xe đi Hà Nội, Hải Phòng, Nam Định, Tây Bắc nhanh chóng, tiện lợi.">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:site_name" content="Bến Xe Khách Hòa Bình">
    <meta property="og:title" content="@yield('title', 'Bến Xe Khách Hòa Bình - Đặt Vé Xe Trực Tuyến')">
    <meta property="og:description" content="Tra cứu lịch trình, chọn ghế trực quan và đặt vé xe khách liên tỉnh Bến Xe Hòa Bình nhanh chóng, an toàn.">
    <meta property="og:image" content="{{ asset('images/logo_app.png') }}">

    <script>
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Scripts & Tailwind CSS via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        [x-cloak] {
            display: none !important;
        }

        /* Dark mode global transitions & styling overrides */
        html.dark, html.dark body {
            background-color: #0f172a !important;
            color: #f8fafc !important;
        }
        html.dark header {
            background-color: rgba(15, 23, 42, 0.95) !important;
            border-color: #1e293b !important;
        }
        html.dark .bg-white {
            background-color: #1e293b !important;
            color: #f8fafc !important;
        }
        html.dark .bg-slate-50, html.dark .bg-slate-100 {
            background-color: #0f172a !important;
        }
        html.dark .text-slate-900, html.dark .text-slate-800 {
            color: #f8fafc !important;
        }
        html.dark .text-slate-700, html.dark .text-slate-600 {
            color: #cbd5e1 !important;
        }
        html.dark .text-slate-500 {
            color: #94a3b8 !important;
        }
        html.dark .border-slate-200, html.dark .border-slate-100 {
            border-color: #334155 !important;
        }
        html.dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]) {
            border-color: #334155 !important;
        }

        /* Chế độ sáng: chỉ khi di chuột vào các hàng dữ liệu trong tbody thì mới hiện màu xanh */
        html:not(.dark) tbody tr:hover {
            background-color: #F3F0E6 !important;
        }

        /* Giữ cố định header thead không bị đổi màu khi hover */
        thead tr:hover {
            background-color: inherit !important;
        }

        /* Khi ở chế độ tối: khi di chuột vào dòng dữ liệu tbody, nền chuyển màu trắng và chữ đổi màu đen */
        html.dark tbody tr:hover {
            background-color: #ffffff !important;
            color: #0f172a !important;
        }
        html.dark tbody tr:hover td,
        html.dark tbody tr:hover td span,
        html.dark tbody tr:hover td .text-slate-900,
        html.dark tbody tr:hover td .text-slate-800,
        html.dark tbody tr:hover td .text-slate-700,
        html.dark tbody tr:hover td .text-slate-600,
        html.dark tbody tr:hover td .text-slate-500,
        html.dark tbody tr:hover td .text-slate-400 {
            color: #0f172a !important;
        }
        html.dark tbody tr:hover td .font-mono {
            color: #5C4632 !important;
        }
        html.dark tbody tr:hover td .text-rose-600 {
            color: #e11d48 !important; /* Giá tiền đỏ nổi bật trên nền trắng */
        }

        /* Hiệu ứng động khi nhấn vào các nút menu */
        .nav-rail-item {
            position: relative;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        #main-sidebar {
            width: 256px;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
            background-color: #ffffff;
            border-right: 1px solid #e2e8f0;
            transition: margin-left 0.3s cubic-bezier(0.22, 1, 0.36, 1), visibility 0.3s ease;
        }
        #main-sidebar.sidebar-closed {
            margin-left: -256px;
            visibility: hidden;
            pointer-events: none;
        }
        #main-sidebar.sidebar-open {
            margin-left: 0;
            visibility: visible;
            pointer-events: auto;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
        }
        #main-sidebar a:focus-visible,
        #main-sidebar button:focus-visible,
        #main-topbar-toggle:focus-visible {
            outline: 2px solid #5C4632;
            outline-offset: 2px;
        }
    </style>
</head>

<body class="h-screen overflow-hidden flex bg-[#F9F8F4] text-slate-800 antialiased" x-data="{ mobileMenuOpen: false }" @keydown.escape.window="mobileMenuOpen = false">

    <!-- ============================================================ -->
    <!-- SIDEBAR TRÁI ẨN MẶC ĐỊNH - KÉO ĐẨY CẢ TRANG SANG PHẢI       -->
    <!-- ============================================================ -->
    <aside id="main-sidebar"
           :class="mobileMenuOpen ? 'sidebar-open' : 'sidebar-closed'"
           class="w-64 flex-shrink-0 bg-white border-r border-slate-200 flex flex-col justify-between">

        <div class="flex flex-col flex-1 min-h-0">
            <!-- Sidebar Header / Brand -->
            <div class="pt-5 pb-3 px-4 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-0 px-1.5 min-w-0 select-none">
                    <img src="{{ asset('images/logo_app.png') }}" alt="Logo Bến Xe Hòa Bình" class="w-[72px] h-[72px] object-contain flex-shrink-0">
                    <div class="flex flex-col min-w-0 -ml-1">
                        <span class="text-base font-extrabold text-slate-900 tracking-tight truncate leading-tight">Bến Xe Hòa Bình</span>
                        <span class="text-[10px] font-bold text-sky-600 truncate">
                            {{ auth()->user()?->isInternal() ? 'Khu vực điều hành' : 'Khu vực khách hàng' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Navigation Links (Phân nhóm Menu + Chuyển đổi giống Railflow) -->
            <nav class="px-2 pt-2 pb-4 overflow-y-auto flex-1 space-y-5">
                @php
                    $mainUnreadNotifs = (\Illuminate\Support\Facades\Schema::hasTable('app_notifications') && auth()->check())
                        ? \App\Models\AppNotification::where('user_id', auth()->id())->where('is_read', false)->count()
                        : 0;
                    $pendingCancelMain = (\Illuminate\Support\Facades\Schema::hasTable('cancellation_requests') && auth()->user()?->isAdmin())
                        ? \App\Models\CancellationRequest::where('status', 'pending')->count()
                        : 0;

                    $mainNavItems = [
                        ['title' => 'Trang chủ', 'url' => auth()->check() ? route('customer.home') : route('home'), 'active' => request()->routeIs('customer.home') || request()->routeIs('home'), 'icon' => 'fa-house', 'badge' => 0],
                        ['title' => 'Tìm chuyến xe', 'url' => route('trips.search'), 'active' => request()->routeIs('trips.*'), 'icon' => 'fa-magnifying-glass', 'badge' => 0],
                        ['title' => 'Đặt vé online', 'url' => route('booking.online'), 'active' => request()->routeIs('booking.online'), 'icon' => 'fa-calendar-days', 'badge' => 0],
                    ];
                    if (auth()->check()) {
                        $mainNavItems[] = ['title' => 'Vé của tôi', 'url' => route('booking.my-bookings'), 'active' => request()->routeIs('booking.my*') || request()->routeIs('booking.ticket'), 'icon' => 'fa-ticket', 'badge' => 0];
                        $mainNavItems[] = ['title' => 'Thông báo', 'url' => route('notifications.index'), 'active' => request()->routeIs('notifications*'), 'icon' => 'fa-bell', 'badge' => $mainUnreadNotifs];
                    }

                    $mainCrossNav = [
                        ['title' => 'Về trang chủ', 'url' => route('home'), 'active' => false, 'icon' => 'fa-globe', 'badge' => 0],
                    ];
                    if (auth()->user()?->isInternal()) {
                        $mainCrossNav[] = [
                            'title' => 'Trang quản trị',
                            'url' => auth()->user()->isStaff() ? route('admin.counter.index') : route('admin.dashboard'),
                            'active' => false,
                            'icon' => 'fa-sliders',
                            'badge' => $pendingCancelMain,
                        ];
                    }
                @endphp

                <div>
                    <p class="px-4 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Menu</p>
                    <div class="space-y-1">
                        @foreach($mainNavItems as $item)
                            <div class="relative group">
                                <a href="{{ $item['url'] }}" @click="mobileMenuOpen = false"
                                   class="nav-rail-item flex items-center gap-3 h-11 px-4 rounded-xl text-[14px] {{ $item['active'] ? 'bg-[#F3F0E6] text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-[#F9F8F4] font-medium' }}">
                                    <i class="fa-solid {{ $item['icon'] }} w-5 text-center text-[15px] flex-shrink-0 {{ $item['active'] ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                    <span class="flex-1 truncate">{{ $item['title'] }}</span>
                                    @if(($item['badge'] ?? 0) > 0)
                                        <span class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black leading-none">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if(count($mainCrossNav) > 0)
                <div>
                    <p class="px-4 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Chuyển đổi</p>
                    <div class="space-y-1">
                        @foreach($mainCrossNav as $item)
                            <div class="relative group">
                                <a href="{{ $item['url'] }}" @click="mobileMenuOpen = false"
                                   class="nav-rail-item flex items-center gap-3 h-11 px-4 rounded-xl text-[14px] {{ $item['active'] ? 'bg-[#F3F0E6] text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-[#F9F8F4] font-medium' }}">
                                    <i class="fa-solid {{ $item['icon'] }} w-5 text-center text-[15px] flex-shrink-0 {{ $item['active'] ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                    <span class="flex-1 truncate">{{ $item['title'] }}</span>
                                    @if(($item['badge'] ?? 0) > 0)
                                        <span class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black leading-none">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </nav>
        </div>
    </aside>

    <!-- ============================================================ -->
    <!-- KHUNG 2: KHU VỰC NỘI DUNG BÊN PHẢI                           -->
    <!-- ============================================================ -->
    <div id="main-content-panel" class="flex-1 min-w-full lg:min-w-0 flex flex-col h-screen bg-[#F9F8F4]">
        <!-- Top Bar (Ghim cố định luôn hiển thị nút mở/đóng Sidebar + Nút Back + Chuông thông báo + Profile) -->
        <header id="main-mobile-header" class="h-14 bg-white/95 backdrop-blur-xs border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between relative z-40 flex-shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button id="main-topbar-toggle" @click="mobileMenuOpen = !mobileMenuOpen" type="button" aria-label="Bật/tắt thanh điều hướng"
                        class="p-2 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] text-slate-800 transition-colors border border-[#DFD9C8] shadow-2xs flex items-center justify-center cursor-pointer flex-shrink-0"
                        :title="mobileMenuOpen ? 'Thu gọn thanh điều hướng' : 'Mở thanh điều hướng'">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4" aria-hidden="true">
                        <rect width="18" height="18" x="3" y="3" rx="2" />
                        <path d="M9 3v18" />
                    </svg>
                </button>
                @hasSection('page-title')
                    <h1 class="text-sm sm:text-base font-black text-[#5C4632] truncate tracking-tight">@yield('page-title')</h1>
                @endif
            </div>
            <div class="flex items-center gap-2.5 flex-shrink-0">
                <x-notification-bell align="right" />
                @auth
                    <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>
                @endauth
                <x-user-menu />
            </div>
        </header>

        <!-- Main Content (Cuộn độc lập bên dưới Header cố định) -->
        <main class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden w-full">
            @yield('content')
        </main>
    </div>

    <!-- Toastify & Confirmation Modal Components -->
    <x-toastify />
    <x-confirm-modal />
    <x-trip-journey-map-scripts />

</body>

</html>