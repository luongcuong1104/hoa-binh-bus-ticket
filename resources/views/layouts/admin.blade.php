<!DOCTYPE html>
<html lang="vi" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Quản Trị Bến Xe Hòa Bình - Ban Điều Hành')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_app.png') }}">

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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
        .nav-rail-item {
            position: relative;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        #admin-sidebar {
            width: 256px;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
            background-color: #ffffff;
            border-right: 1px solid #e2e8f0;
            transition: margin-left 0.3s cubic-bezier(0.22, 1, 0.36, 1), visibility 0.3s ease;
        }
        #admin-sidebar.sidebar-closed {
            margin-left: -256px;
            visibility: hidden;
            pointer-events: none;
        }
        #admin-sidebar.sidebar-open {
            margin-left: 0;
            visibility: visible;
            pointer-events: auto;
        }
        html.dark #admin-sidebar {
            background-color: #09090b !important;
            border-right-color: #27272a !important;
        }
        html.dark body {
            background-color: #09090b !important;
            color: #e2e8f0 !important;
        }
        html.dark #admin-topbar {
            background-color: #09090b !important;
            border-bottom-color: #27272a !important;
        }
        html.dark #admin-topbar h1 {
            color: #f8fafc !important;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
        }
        #admin-sidebar a:focus-visible,
        #admin-sidebar button:focus-visible,
        #admin-mobile-menu-btn:focus-visible {
            outline: 2px solid #5C4632;
            outline-offset: 2px;
        }
    </style>
</head>
<body class="h-screen overflow-hidden flex bg-[#F9F8F4] text-slate-800 antialiased"
      @keydown.escape.window="sidebarOpen = false"
      x-data="{
          sidebarOpen: false,
          darkMode: document.documentElement.classList.contains('dark'),
          toggleDarkMode() {
              this.darkMode = !this.darkMode;
              if (this.darkMode) {
                  document.documentElement.classList.add('dark');
                  localStorage.setItem('theme', 'dark');
              } else {
                  document.documentElement.classList.remove('dark');
                  localStorage.setItem('theme', 'light');
              }
          }
      }">

    <!-- ============================================================ -->
    <!-- SIDEBAR TRÁI ẨN MẶC ĐỊNH - KÉO ĐẨY CẢ TRANG SANG PHẢI       -->
    <!-- ============================================================ -->
    <aside id="admin-sidebar"
           :class="sidebarOpen ? 'sidebar-open' : 'sidebar-closed'"
           class="w-64 flex-shrink-0 bg-white border-r border-slate-200 flex flex-col justify-between">

        <div class="flex flex-col flex-1 min-h-0">
            <!-- Sidebar Header / Brand -->
            <div class="pt-5 pb-3 px-4 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-0 px-1.5 min-w-0 select-none">
                    <img src="{{ asset('images/logo_app.png') }}" alt="Logo Bến Xe Hòa Bình" class="w-[72px] h-[72px] object-contain flex-shrink-0">
                    <div class="flex flex-col min-w-0 -ml-1">
                        <span class="text-base font-extrabold text-slate-900 dark:text-white tracking-tight truncate leading-tight">Bến Xe Hòa Bình</span>
                        <span class="text-[10px] font-bold text-[#5C4632] truncate">
                            {{ auth()->user()?->isAdmin() ? 'Khu vực quản trị' : 'Khu vực nhân viên' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="px-2 pt-2 pb-4 overflow-y-auto flex-1 space-y-5">
                @php
                    $pendingCancelCount = \Illuminate\Support\Facades\Schema::hasTable('cancellation_requests')
                        ? \App\Models\CancellationRequest::where('status', 'pending')->count()
                        : 0;
                    $adminUnreadNotifs = (\Illuminate\Support\Facades\Schema::hasTable('app_notifications') && auth()->check())
                        ? \App\Models\AppNotification::where('user_id', auth()->id())->where('is_read', false)->count()
                        : 0;
                    $adminNavItems = [];
                    if (auth()->user()?->isAdmin()) {
                        $adminNavItems[] = ['title' => 'Thống kê doanh thu', 'url' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard'), 'icon' => 'fa-chart-line', 'badge' => 0];
                    }
                    $adminNavItems[] = ['title' => 'Bán vé tại quầy', 'url' => route('admin.counter.index'), 'active' => request()->routeIs('admin.counter*'), 'icon' => 'fa-cash-register', 'badge' => 0];
                    $adminNavItems[] = ['title' => 'Quản lý vé', 'url' => route('admin.tickets.index'), 'active' => request()->routeIs('admin.tickets*'), 'icon' => 'fa-ticket', 'badge' => 0];
                    $adminNavItems[] = ['title' => 'Quản lý chuyến xe', 'url' => route('admin.trips'), 'active' => request()->routeIs('admin.trips*'), 'icon' => 'fa-calendar-days', 'badge' => 0];
                    $adminNavItems[] = ['title' => 'Quản lý xe & ghế', 'url' => route('admin.operators'), 'active' => request()->routeIs('admin.operators*'), 'icon' => 'fa-bus', 'badge' => 0];
                    $adminNavItems[] = ['title' => 'Quản lý tuyến đường', 'url' => route('admin.routes'), 'active' => request()->routeIs('admin.routes*'), 'icon' => 'fa-route', 'badge' => 0];
                    if (auth()->user()?->isAdmin()) {
                        $adminNavItems[] = ['title' => 'Yêu cầu hủy đơn', 'url' => route('admin.cancellation_requests.index'), 'active' => request()->routeIs('admin.cancellation_requests*'), 'icon' => 'fa-file-signature', 'badge' => $pendingCancelCount];
                        $adminNavItems[] = ['title' => 'Quản lý tài khoản nội bộ', 'url' => route('admin.employees'), 'active' => request()->routeIs('admin.employees*'), 'icon' => 'fa-users-gear', 'badge' => 0];
                    }
                    $adminNavItems[] = ['title' => 'Thông báo', 'url' => route('notifications.index'), 'active' => request()->routeIs('notifications*'), 'icon' => 'fa-bell', 'badge' => $adminUnreadNotifs];

                    $adminCrossNav = [
                        ['title' => 'Về trang chủ', 'url' => route('home'), 'active' => false, 'icon' => 'fa-globe'],
                        ['title' => 'Trang khách hàng', 'url' => route('customer.home'), 'active' => false, 'icon' => 'fa-house-user'],
                    ];
                @endphp

                <div>
                    <p class="px-4 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Menu</p>
                    <div class="space-y-1">
                        @foreach($adminNavItems as $item)
                            <div class="relative group">
                                <a href="{{ $item['url'] }}" @click="sidebarOpen = false"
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

                <div>
                    <p class="px-4 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Chuyển đổi</p>
                    <div class="space-y-1">
                        @foreach($adminCrossNav as $item)
                            <div class="relative group">
                                <a href="{{ $item['url'] }}" @click="sidebarOpen = false"
                                   class="nav-rail-item flex items-center gap-3 h-11 px-4 rounded-xl text-[14px] {{ $item['active'] ? 'bg-[#F3F0E6] text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-[#F9F8F4] font-medium' }}">
                                    <i class="fa-solid {{ $item['icon'] }} w-5 text-center text-[15px] flex-shrink-0 {{ $item['active'] ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                    <span class="flex-1 truncate">{{ $item['title'] }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </nav>
        </div>
    </aside>

    <!-- ============================================================ -->
    <!-- KHUNG 2: KHU VỰC NỘI DUNG BÊN PHẢI                           -->
    <!-- ============================================================ -->
    <div id="admin-content-panel" class="flex-1 min-w-full lg:min-w-0 flex flex-col h-screen bg-[#F9F8F4]">
        <!-- Top Header Bar (Ghim cố định luôn hiển thị khi cuộn) -->
        <header id="admin-topbar" class="h-14 bg-white/95 backdrop-blur-xs border-b border-slate-200 px-5 sm:px-7 flex items-center justify-between relative z-40 flex-shrink-0">
            <!-- Left: Sidebar Toggle + Page Title -->
            <div class="flex items-center gap-3 min-w-0">
                <button id="admin-mobile-menu-btn" @click="sidebarOpen = !sidebarOpen" type="button" aria-label="Bật/tắt thanh điều hướng"
                        class="p-2 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] text-slate-800 transition-colors border border-[#DFD9C8] shadow-2xs flex items-center justify-center cursor-pointer flex-shrink-0"
                        :title="sidebarOpen ? 'Thu gọn thanh điều hướng' : 'Mở thanh điều hướng'">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4" aria-hidden="true">
                        <rect width="18" height="18" x="3" y="3" rx="2" />
                        <path d="M9 3v18" />
                    </svg>
                </button>
                <div class="min-w-0 flex items-center gap-2">
                    <h1 class="text-sm sm:text-base font-black text-[#5C4632] truncate tracking-tight">@yield('page-title', 'Điều hành Bến xe Hòa Bình')</h1>
                </div>
            </div>

            <!-- Right: Notification Bell & User Menu -->
            <div class="flex items-center gap-2.5 flex-shrink-0">
                <x-notification-bell align="right" />
                <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>
                <x-user-menu />
            </div>
        </header>

        <!-- Main Content Area (Cuộn độc lập bên dưới Header cố định) -->
        <main class="w-full flex-1 min-h-0 overflow-y-auto overflow-x-hidden px-5 pb-6 pt-4 sm:px-7 sm:pb-7 bg-[#F9F8F4]">
            @yield('admin-content')
        </main>
    </div>

    <!-- Toastify & Confirmation Modal Components -->
    <x-toastify />
    <x-confirm-modal />
    <x-trip-journey-map-scripts />

</body>
</html>
