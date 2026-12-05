<!DOCTYPE html>
<html lang="vi" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Quản Trị Bến Xe Hòa Bình - Ban Điều Hành')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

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
            background: radial-gradient(circle, rgba(59, 130, 246, 0.22) 10%, transparent 10.01%);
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
        #admin-sidebar .menu-item-btn:hover {
            color: #000000 !important;
        }
        #admin-sidebar {
            width: 250px;
            flex-shrink: 0;
            background-color: #fed7aa !important;
            border-right: none !important;
        }
        .sidebar-tab-active {
            background-color: #ffffff !important;
            color: #000000 !important;
            border-radius: 12px;
            box-shadow: 0 2px 8px -2px rgba(15, 23, 42, 0.08);
        }
        html.dark #admin-sidebar {
            background: linear-gradient(180deg, #431407 0%, #2a0c04 100%) !important;
            border-right-color: #7c2d12 !important;
        }
        html.dark body {
            background-color: #0b1120 !important;
            color: #e2e8f0 !important;
        }
        html.dark #admin-topbar {
            background-color: #0f172a !important;
            border-bottom-color: #1e293b !important;
        }
        html.dark #admin-topbar h1 {
            color: #f8fafc !important;
        }
        html.dark #admin-sidebar .menu-item-btn:not(.bg-\[\#143d6b\]) {
            color: #cbd5e1 !important;
        }
        html.dark #admin-sidebar .menu-item-btn:not(.bg-\[\#143d6b\]):hover {
            background-color: rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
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
            outline: 2px solid #0f172a;
            outline-offset: 2px;
        }
        @media (min-width: 1024px) {
            #admin-sidebar {
                position: sticky !important;
                top: 12px !important;
                height: calc(100vh - 24px) !important;
                margin: 12px 0 12px 12px !important;
                border-radius: 22px !important;
                box-shadow: 0 4px 20px -4px rgba(15, 23, 42, 0.08) !important;
                transform: translateX(0) !important;
                display: flex !important;
            }
            #admin-content-panel {
                margin: 12px !important;
                min-height: calc(100vh - 24px) !important;
                border-radius: 22px !important;
                background-color: #ffebd5 !important;
                border: 1px solid #fed7aa !important;
                box-shadow: 0 4px 24px -6px rgba(15, 23, 42, 0.06) !important;
            }
            #admin-mobile-menu-btn,
            #admin-mobile-close-btn,
            #admin-mobile-backdrop {
                display: none !important;
            }
        }
    </style>
</head>
<body class="min-h-screen flex bg-slate-100 text-slate-800 antialiased overflow-x-hidden"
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

    <!-- Backdrop cho mobile khi mở menu -->
    <div id="admin-mobile-backdrop" x-show="sidebarOpen" x-cloak
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false"
         class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 lg:hidden"></div>

    <!-- ============================================================ -->
    <!-- MENU BÊN TRÁI (HIỂN THỊ SẴN TRÊN DESKTOP, DRAWER TRÊN MOBILE) -->
    <!-- ============================================================ -->
    <aside id="admin-sidebar" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-50 w-64 flex-shrink-0 shadow-lg lg:shadow-none flex flex-col justify-between transition-transform duration-300 lg:static lg:translate-x-0">

        <div class="flex flex-col flex-1 min-h-0">
            <!-- Sidebar Logo -->
            <div class="h-16 flex items-center justify-between px-4 flex-shrink-0">
                <a href="{{ auth()->user()?->isStaff() ? route('admin.counter.index') : route('admin.dashboard') }}" class="flex items-center space-x-2.5 group min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-white p-1 border border-orange-200 flex items-center justify-center shadow-sm flex-shrink-0 group-hover:scale-105 transition-transform overflow-hidden">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo Bến Xe Hòa Bình" class="w-full h-full object-contain">
                    </div>
                    <div class="min-w-0">
                        <span class="block text-sm font-black text-slate-900 uppercase tracking-tight truncate">Bến Xe Hòa Bình</span>
                        <span class="text-[10px] font-bold text-orange-700 uppercase block truncate">{{ auth()->user()?->isAdmin() ? 'Ban Điều Hành' : 'Quầy Bán Vé' }}</span>
                    </div>
                </a>
                <button id="admin-mobile-close-btn" @click="sidebarOpen = false" class="lg:hidden p-2 text-slate-500 hover:text-rose-500 hover:bg-white/60 rounded-xl transition-all cursor-pointer" title="Đóng menu">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="px-3.5 pt-2 pb-3.5 space-y-1 text-[13px] font-semibold overflow-y-auto flex-1">
                @if(auth()->user()?->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.dashboard') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Thống kê doanh thu
                </a>
                @endif

                <a href="{{ route('admin.counter.index') }}" class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.counter*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Bán Vé Tại Quầy
                </a>

                <a href="{{ route('admin.tickets.index') }}" class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.tickets*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Vé
                </a>

                <a href="{{ route('admin.trips') }}" class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.trips*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Chuyến Xe
                </a>

                <a href="{{ route('trips.search') }}" class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('trips.*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Tìm Kiếm Chuyến Xe
                </a>

                @if(auth()->user()?->isAdmin())
                <a href="{{ route('admin.operators') }}" class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.operators*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Xe & Sơ Đồ Ghế
                </a>

                <a href="{{ route('admin.routes') }}" class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.routes*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Tuyến Đường
                </a>

                <a href="{{ route('admin.employees') }}" class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.employees*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Tài Khoản
                </a>
                @endif

                <a href="{{ route('booking.my-bookings') }}" class="menu-item-btn block px-4 py-2.5 rounded-xl transition-all duration-150 {{ request()->routeIs('booking.my*') ? 'sidebar-tab-active font-extrabold' : 'text-slate-800 hover:bg-white/55 hover:text-black' }}">
                    Quản Lý Vé Cá Nhân
                </a>
            </nav>
        </div>

        <!-- Khu vực dưới cùng thanh menu: Cá nhân -->
        <div class="p-3 flex-shrink-0">
            <!-- Nút Cá nhân (Xổ menu lên trên) -->
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" type="button"
                        class="w-full flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl bg-white/80 dark:bg-slate-800/80 hover:bg-white dark:hover:bg-slate-800 border border-orange-200/90 dark:border-slate-700 transition-all cursor-pointer shadow-2xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-orange-600 text-white flex items-center justify-center text-xs font-bold flex-shrink-0">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div class="text-left min-w-0">
                            <span class="block text-xs font-bold text-slate-900 dark:text-white leading-tight truncate">{{ auth()->user()?->full_name ?? 'Admin' }}</span>
                            <span class="text-[10px] text-orange-700 dark:text-orange-300 uppercase font-bold block truncate">{{ auth()->user()?->role_label }}</span>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-up text-[10px] text-slate-500 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                </button>

                <!-- Dropdown Menu xổ lên trên -->
                <div x-show="open" @click.outside="open = false" x-cloak
                     class="absolute bottom-full left-0 right-0 mb-2 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 py-1.5 z-50">
                    <a href="{{ route('profile.edit') }}" class="flex items-center px-3.5 py-2.5 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 font-semibold">
                        <i class="fa-solid fa-user-pen w-4 mr-2 text-slate-400"></i> Trang cá nhân
                    </a>
                    <div class="border-t border-slate-100 dark:border-slate-700 my-1"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left flex items-center px-3.5 py-2.5 text-xs text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/30 font-bold cursor-pointer">
                            <i class="fa-solid fa-arrow-right-from-bracket w-4 mr-2"></i> Đăng xuất
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <!-- ============================================================ -->
    <!-- KHUNG 2: KHU VỰC NỘI DUNG BÊN PHẢI                           -->
    <!-- ============================================================ -->
    <div id="admin-content-panel" class="flex-1 flex flex-col min-w-0 min-h-screen overflow-hidden" style="background-color: #ffebd5;">
        <!-- Top Header Bar -->
        <header id="admin-topbar" class="h-14 bg-transparent px-5 sm:px-7 pt-2 flex items-center justify-between flex-shrink-0">
            <!-- Left: Mobile hamburger + Page Title -->
            <div class="flex items-center space-x-3 min-w-0">
                <button id="admin-mobile-menu-btn" @click="sidebarOpen = true" type="button" aria-label="Mở danh mục menu" class="lg:hidden menu-item-btn p-2 rounded-xl bg-slate-50 hover:bg-orange-50 text-slate-700 hover:text-orange-600 transition-colors border border-slate-200 shadow-xs flex items-center justify-center cursor-pointer" title="Mở danh mục menu">
                    <i class="fa-solid fa-bars text-base" aria-hidden="true"></i>
                </button>
                <h1 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight truncate">
                    @yield('page-title', 'Quản Trị Hệ Thống')
                </h1>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="w-full flex-grow px-5 pb-6 pt-3 sm:px-7 sm:pb-7">
            @yield('admin-content')
        </main>
    </div>

    <!-- Toastify & Confirmation Modal Components -->
    <x-toastify />
    <x-confirm-modal />

</body>
</html>
