<!DOCTYPE html>
<html lang="vi" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tài Khoản | Bến Xe Khách Hòa Bình')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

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

<body class="min-h-screen bg-slate-100 text-slate-800 antialiased flex flex-col justify-center py-8 px-4">

    <div class="w-full max-w-[420px] mx-auto">
        <div class="rounded-3xl shadow-xl border p-6 sm:p-8 space-y-6" style="@yield('card_style', 'background-color: #c2e0f6; border-color: #96c8ee;')">
            <!-- Logo & Tên ngắn -->
            <a href="{{ route('home') }}" class="flex flex-col items-center text-center gap-2 group">
                <div class="w-14 h-14 rounded-2xl bg-white p-1.5 border border-slate-200 flex items-center justify-center shadow-sm group-hover:scale-105 transition-transform overflow-hidden">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Bến Xe Hòa Bình" class="w-full h-full object-contain">
                </div>
                <span class="text-sm font-black tracking-tight uppercase @yield('brand_text_class', 'text-slate-900')">Bến Xe Hòa Bình</span>
            </a>

            @yield('auth-content')
        </div>
    </div>

    <x-toastify />
</body>
</html>
