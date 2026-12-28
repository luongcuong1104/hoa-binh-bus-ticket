<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') - @yield('title') | Bến Xe Khách Hòa Bình</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_app.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-[#F9F8F4] flex items-center justify-center p-4 text-slate-900">
    <div class="max-w-md w-full bg-white rounded-3xl border border-[#DFD9C8] shadow-xl p-8 text-center space-y-5">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-[#F3F0E6] text-[#5C4632] flex items-center justify-center text-2xl shadow-xs border border-[#DFD9C8]">
            <i class="@yield('icon', 'fa-solid fa-triangle-exclamation')" aria-hidden="true"></i>
        </div>

        <div class="space-y-2">
            <div class="inline-block px-3 py-1 rounded-full bg-[#F9F8F4] text-[#5C4632] border border-[#DFD9C8] font-mono font-extrabold text-xs tracking-wider">
                MÃ LỖI @yield('code')
            </div>
            <h1 class="text-xl font-black text-slate-900">@yield('title')</h1>
            <p class="text-sm text-slate-600 leading-relaxed">@yield('message')</p>
        </div>

        <div class="pt-2 flex flex-wrap items-center justify-center gap-2.5">
            <a href="{{ url('/') }}"
               class="px-5 py-2.5 rounded-xl bg-[#F3F0E6] hover:bg-[#E7E2D2] text-slate-900 border border-[#DFD9C8] font-bold text-sm shadow-sm transition-all">
                <i class="fa-solid fa-house mr-1.5 text-xs"></i>Về trang chủ
            </a>
        </div>
    </div>
</body>
</html>
