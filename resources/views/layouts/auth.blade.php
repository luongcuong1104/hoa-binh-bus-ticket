<!DOCTYPE html>
<html lang="vi" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tài Khoản | Bến Xe Khách Hòa Bình')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_app.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        [x-cloak] {
            display: none !important;
        }
        .auth-btn {
            transition: transform 0.16s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.2s ease, box-shadow 0.2s ease;
        }
        .auth-btn:active {
            transform: scale(0.97);
        }
    </style>
</head>

<body class="min-h-screen bg-slate-900 text-slate-800 antialiased flex flex-col justify-center py-8 px-4 relative overflow-x-hidden">

    <!-- Ảnh nền toàn màn hình có làm mờ nhẹ -->
    <div aria-hidden="true" class="fixed inset-0 -z-10 pointer-events-none"
         style="background-image: linear-gradient(rgba(15, 23, 42, 0.28), rgba(15, 23, 42, 0.28)), url('{{ asset('images/background.png') }}?v={{ file_exists(public_path('images/background.png')) ? filemtime(public_path('images/background.png')) : 1 }}'); background-size: cover; background-position: center center; background-repeat: no-repeat; filter: blur(2.8px); transform: scale(1.02);">
    </div>

    <div class="w-full max-w-[420px] mx-auto relative z-10">
        <div class="rounded-3xl shadow-xl border @yield('card_class', 'p-6 sm:p-8 space-y-6')" style="@yield('card_style', 'background-color: #F9F8F4; border-color: #E7E2D2;')">
            <!-- Logo & Tên ngắn -->
            <div class="flex flex-col items-center text-center @yield('logo_wrapper_class', 'gap-2') select-none">
                <img src="{{ asset('images/logo_app.png') }}" alt="Logo Bến Xe Hòa Bình" class="w-28 h-28 object-contain">
                <span class="text-sm font-black tracking-tight uppercase @yield('brand_text_class', 'text-slate-900') @yield('brand_text_offset', '')">Bến Xe Hòa Bình</span>
            </div>

            @yield('auth-content')
        </div>
    </div>

    <x-toastify />
</body>
</html>
