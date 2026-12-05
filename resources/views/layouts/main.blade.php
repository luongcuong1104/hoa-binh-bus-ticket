<!DOCTYPE html>
<html lang="vi" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Bến Xe Khách Hòa Bình - Hệ Thống Đặt Vé Xe Trực Tuyến')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <meta name="description" content="Hệ thống đặt vé xe khách trực tuyến Bến xe Hòa Bình. Tra cứu lịch trình, giá vé các tuyến xe đi Hà Nội, Hải Phòng, Nam Định, Tây Bắc nhanh chóng, tiện lợi.">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:site_name" content="Bến Xe Khách Hòa Bình">
    <meta property="og:title" content="@yield('title', 'Bến Xe Khách Hòa Bình - Đặt Vé Xe Trực Tuyến')">
    <meta property="og:description" content="Tra cứu lịch trình, chọn ghế trực quan và đặt vé xe khách liên tỉnh Bến Xe Hòa Bình nhanh chóng, an toàn.">
    <meta property="og:image" content="{{ asset('images/logo.png') }}">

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
            background-color: #dbeafe !important; /* blue-100 */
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
            color: #1d4ed8 !important; /* Giữ mã xanh dương đậm rõ ràng trên nền trắng */
        }
        html.dark tbody tr:hover td .text-rose-600 {
            color: #e11d48 !important; /* Giá tiền đỏ nổi bật trên nền trắng */
        }

        /* Hiệu ứng động khi nhấn vào các nút menu */
        .menu-item-btn {
            position: relative;
            overflow: hidden;
            transition: transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.2s ease, box-shadow 0.2s ease;
        }
        .menu-item-btn:active {
            transform: scale(0.95) !important;
        }
        .menu-item-btn::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.25) 10%, transparent 10.01%);
            background-repeat: no-repeat;
            background-position: 50%;
            transform: scale(10, 10);
            opacity: 0;
            transition: transform 0.45s, opacity 0.6s;
            pointer-events: none;
        }
        .menu-item-btn:active::after {
            transform: scale(0, 0);
            opacity: 0.45;
            transition: 0s;
        }
        #main-sidebar .menu-item-btn:hover {
            color: #000000 !important;
        }
        #main-sidebar {
            width: 250px;
            flex-shrink: 0;
            background-color: #c2e0f6 !important;
            border-right: none !important;
        }
        .sidebar-tab-active {
            background-color: #ffffff !important;
            color: #000000 !important;
            border-radius: 12px;
            box-shadow: 0 2px 8px -2px rgba(15, 23, 42, 0.08);
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
        }
        #main-sidebar a:focus-visible,
        #main-sidebar button:focus-visible,
        #main-mobile-header button:focus-visible {
            outline: 2px solid #0f172a;
            outline-offset: 2px;
        }
        @media (min-width: 1024px) {
            #main-sidebar {
                position: sticky !important;
                top: 12px !important;
                height: calc(100vh - 24px) !important;
                margin: 12px 0 12px 12px !important;
                border-radius: 22px !important;
                box-shadow: 0 4px 20px -4px rgba(15, 23, 42, 0.08) !important;
                transform: translateX(0) !important;
                display: flex !important;
            }
            #main-content-panel {
                margin: 12px !important;
                min-height: calc(100vh - 24px) !important;
                border-radius: 22px !important;
                background-color: #ffffff !important;
                border: 1px solid rgba(226, 232, 240, 0.9) !important;
                box-shadow: 0 4px 24px -6px rgba(15, 23, 42, 0.06) !important;
            }
            #main-mobile-header,
            #main-mobile-close-btn,
            #main-mobile-backdrop {
                display: none !important;
            }
        }
    </style>
</head>

<body class="min-h-screen flex bg-slate-100 text-slate-800 antialiased overflow-x-hidden" x-data="{ mobileMenuOpen: false }">

    <!-- Backdrop cho mobile khi mở menu -->
    <div id="main-mobile-backdrop" x-show="mobileMenuOpen" x-cloak
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="mobileMenuOpen = false"
         class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 lg:hidden"></div>

    <!-- ============================================================ -->
    <!-- MENU BÊN TRÁI (HIỂN THỊ SẴN TRÊN DESKTOP, DRAWER TRÊN MOBILE) -->
    <!-- ============================================================ -->
    <aside id="main-sidebar" :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-50 w-64 flex-shrink-0 shadow-lg lg:shadow-none flex flex-col justify-between transition-transform duration-300 lg:static lg:translate-x-0">

        <div class="flex flex-col flex-1 min-h-0">
            <!-- Sidebar Logo -->
            <div class="h-16 flex items-center justify-between px-4 flex-shrink-0">
                <a href="{{ route('home') }}" class="flex items-center space-x-2.5 group min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-white p-1 border border-slate-200/90 flex items-center justify-center shadow-sm flex-shrink-0 group-hover:scale-105 transition-transform overflow-hidden">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo Bến Xe Hòa Bình" class="w-full h-full object-contain">
                    </div>
                    <div class="min-w-0">
                        <span class="block text-sm font-black text-slate-900 uppercase tracking-tight truncate">Bến Xe Hòa Bình</span>
                        <span class="text-[10px] font-bold text-blue-700 uppercase block truncate">Đặt Vé Trực Tuyến</span>
                    </div>
                </a>
                <button id="main-mobile-close-btn" @click="mobileMenuOpen = false" class="lg:hidden p-2 text-slate-500 hover:text-rose-500 hover:bg-white/60 rounded-xl transition-all cursor-pointer" title="Đóng menu">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <!-- Navigation Links (Chỉ chữ, không icon, không chia nhóm) -->
            <nav class="px-3.5 pt-2 pb-3.5 space-y-1 text-[13px] font-semibold overflow-y-auto flex-1">
                @if(auth()->user()?->isAdmin())
                <a href="{{ route('admin.dashboard') }}" @click="mobileMenuOpen = false"
                   class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.dashboard') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Thống kê doanh thu
                </a>
                @endif

                @if(auth()->user()?->isInternal())
                <a href="{{ route('admin.counter.index') }}" @click="mobileMenuOpen = false"
                   class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.counter*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Bán Vé Tại Quầy
                </a>

                <a href="{{ route('admin.tickets.index') }}" @click="mobileMenuOpen = false"
                   class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.tickets*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Vé
                </a>

                <a href="{{ route('admin.trips') }}" @click="mobileMenuOpen = false"
                   class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.trips*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Chuyến Xe
                </a>
                @endif

                <a href="{{ route('trips.search') }}" @click="mobileMenuOpen = false"
                   class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('trips.*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Tìm Kiếm Chuyến Xe
                </a>

                @if(auth()->user()?->isAdmin())
                <a href="{{ route('admin.operators') }}" @click="mobileMenuOpen = false"
                   class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.operators*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Xe & Sơ Đồ Ghế
                </a>

                <a href="{{ route('admin.routes') }}" @click="mobileMenuOpen = false"
                   class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.routes*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Tuyến Đường
                </a>

                <a href="{{ route('admin.employees') }}" @click="mobileMenuOpen = false"
                   class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.employees*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Tài Khoản
                </a>
                @endif

                @auth
                <a href="{{ route('booking.my-bookings') }}" @click="mobileMenuOpen = false"
                   class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('booking.my*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Vé Cá Nhân
                </a>
                @endauth
            </nav>
        </div>

        <!-- Khu vực dưới cùng thanh menu: Cá nhân -->
        <div class="p-3 flex-shrink-0">
            @auth
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" type="button"
                        class="w-full flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl bg-white/80 hover:bg-white border border-sky-200/80 transition-all cursor-pointer shadow-2xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-[#143d6b] text-white flex items-center justify-center text-xs font-bold flex-shrink-0">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div class="text-left min-w-0">
                            <span class="block text-xs font-bold text-slate-900 leading-tight truncate">{{ auth()->user()->full_name }}</span>
                            <span class="text-[10px] text-sky-700 uppercase font-bold block truncate">{{ auth()->user()->role_label }}</span>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-up text-[10px] text-slate-500 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                </button>

                <!-- Dropdown Menu xổ lên trên -->
                <div x-show="open" @click.outside="open = false" x-cloak
                     class="absolute bottom-full left-0 right-0 mb-2 bg-white rounded-2xl shadow-xl border border-slate-200 py-1.5 z-50">
                    <a href="{{ route('profile.edit') }}" class="flex items-center px-3.5 py-2.5 text-xs text-slate-700 hover:bg-slate-50 font-semibold">
                        <i class="fa-solid fa-user-pen w-4 mr-2 text-slate-400"></i> Trang cá nhân
                    </a>
                    <div class="border-t border-slate-100 my-1"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left flex items-center px-3.5 py-2.5 text-xs text-rose-600 hover:bg-rose-50 font-bold cursor-pointer">
                            <i class="fa-solid fa-arrow-right-from-bracket w-4 mr-2"></i> Đăng xuất
                        </button>
                    </form>
                </div>
            </div>
            @else
            <div class="space-y-1.5">
                <a href="{{ route('login') }}" class="block w-full text-center py-2.5 px-3 rounded-xl text-xs font-bold bg-[#143d6b] hover:bg-[#0f3056] text-white shadow-sm transition-colors">
                    Đăng Nhập
                </a>
                <a href="{{ route('register') }}" class="block w-full text-center py-2 px-3 rounded-xl text-xs font-bold bg-white/80 hover:bg-white text-slate-800 border border-sky-200 transition-colors">
                    Đăng Ký Tài Khoản
                </a>
            </div>
            @endauth
        </div>
    </aside>

    <!-- ============================================================ -->
    <!-- KHUNG 2: KHU VỰC NỘI DUNG BÊN PHẢI                           -->
    <!-- ============================================================ -->
    <div id="main-content-panel" class="flex-1 flex flex-col min-w-0 min-h-screen bg-white overflow-hidden">
        <!-- Mobile Top Bar (Chỉ hiện trên màn hình nhỏ < 1024px) -->
        <header id="main-mobile-header" class="lg:hidden h-14 bg-white border-b border-slate-200 px-4 flex items-center justify-between sticky top-0 z-30 flex-shrink-0">
            <div class="flex items-center space-x-3">
                <button @click="mobileMenuOpen = true" type="button" aria-label="Mở danh mục" class="menu-item-btn p-2 rounded-xl bg-slate-50 hover:bg-blue-50 text-slate-700 hover:text-blue-600 transition-colors border border-slate-200 shadow-xs flex items-center justify-center cursor-pointer" title="Mở danh mục">
                    <i class="fa-solid fa-bars text-base" aria-hidden="true"></i>
                </button>
                <a href="{{ route('home') }}" class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-lg bg-white p-0.5 border border-slate-200 flex items-center justify-center overflow-hidden">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo Bến xe Hòa Bình" class="w-full h-full object-contain">
                    </div>
                    <span class="text-sm font-bold text-slate-900">Bến xe Hòa Bình</span>
                </a>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-grow w-full">
            @yield('content')
        </main>
    </div>

    <!-- Toastify & Confirmation Modal Components -->
    <x-toastify />
    <x-confirm-modal />

</body>

</html>