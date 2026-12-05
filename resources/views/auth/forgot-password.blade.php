<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên mật khẩu | Bến xe Khách Hòa Bình</title>

    <!-- Google Fonts: Plus Jakarta Sans / Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Shadcn CSS Variables & Tailwind Config -->
    <style>
        :root {
            --background: 210 40% 98%;
            --foreground: 222.2 84% 4.9%;
            --card: 0 0% 100%;
            --card-foreground: 222.2 84% 4.9%;
            --primary: 217 91% 40%;
            --primary-foreground: 210 40% 98%;
            --secondary: 210 40% 96.1%;
            --secondary-foreground: 222.2 47.4% 11.2%;
            --muted: 210 40% 96.1%;
            --muted-foreground: 215.4 16.3% 46.9%;
            --destructive: 0 84.2% 60.2%;
            --destructive-foreground: 210 40% 98%;
            --border: 214.3 31.8% 91.4%;
            --input: 214.3 31.8% 91.4%;
            --ring: 217 91% 40%;
            --radius: 0.65rem;
        }

        body {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        }

        .bus-bg-gradient {
            background: radial-gradient(circle at 10% 20%, rgba(30, 64, 175, 0.06) 0%, rgba(243, 244, 246, 0.95) 90%);
        }
    </style>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        border: "hsl(var(--border))",
                        input: "hsl(var(--input))",
                        ring: "hsl(var(--ring))",
                        background: "hsl(var(--background))",
                        foreground: "hsl(var(--foreground))",
                        primary: {
                            DEFAULT: "hsl(var(--primary))",
                            foreground: "hsl(var(--primary-foreground))",
                        },
                        secondary: {
                            DEFAULT: "hsl(var(--secondary))",
                            foreground: "hsl(var(--secondary-foreground))",
                        },
                        destructive: {
                            DEFAULT: "hsl(var(--destructive))",
                            foreground: "hsl(var(--destructive-foreground))",
                        },
                        muted: {
                            DEFAULT: "hsl(var(--muted))",
                            foreground: "hsl(var(--muted-foreground))",
                        },
                        card: {
                            DEFAULT: "hsl(var(--card))",
                            foreground: "hsl(var(--card-foreground))",
                        },
                    },
                    borderRadius: {
                        lg: "var(--radius)",
                        md: "calc(var(--radius) - 2px)",
                        sm: "calc(var(--radius) - 4px)",
                    },
                }
            }
        }
    </script>
</head>

<body class="bus-bg-gradient min-h-screen flex flex-col justify-center items-center p-4 md:p-8 text-foreground antialiased">

    <div class="w-full max-w-[440px] space-y-6">
        <!-- Logo and Brand Header -->
        <div class="flex flex-col items-center text-center space-y-2">
            <a href="{{ route('home') }}" class="group flex items-center justify-center w-14 h-14 p-1.5 bg-white border border-slate-200 rounded-2xl shadow-lg hover:scale-105 transition-transform overflow-hidden">
                <img src="{{ asset('images/logo.png') }}" alt="Logo Bến Xe Khách Hòa Bình" class="w-full h-full object-contain">
            </a>
            <div>
                <h1 class="text-2xl font-black tracking-tight text-slate-900">Bến Xe Khách Hòa Bình</h1>
                <p class="text-xs text-slate-500 mt-0.5">Khôi phục mật khẩu tài khoản</p>
            </div>
        </div>

        <!-- Forgot Password Card -->
        <div class="bg-card text-card-foreground border border-border rounded-2xl shadow-xl p-6 md:p-8 space-y-5">
            <!-- Icon & Heading -->
            <div class="text-center space-y-2">
                <div class="w-14 h-14 rounded-2xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center text-2xl mx-auto shadow-inner">
                    <i class="fa-solid fa-key"></i>
                </div>
                <h2 class="text-lg font-bold text-slate-900 tracking-tight">Quên Mật Khẩu?</h2>
                <p class="text-xs text-slate-600 leading-relaxed max-w-xs mx-auto">
                    Đừng lo lắng! Vui lòng nhập địa chỉ email đã đăng ký tài khoản. Chúng tôi sẽ gửi một liên kết xác thực an toàn để bạn thiết lập mật khẩu mới.
                </p>
            </div>

            <!-- Success Alert if sent -->
            @if (session('status') == 'reset-link-sent')
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-start space-x-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-base shrink-0 mt-0.5"></i>
                    <div class="leading-relaxed">
                        <span class="font-semibold block mb-0.5">Đã gửi liên kết khôi phục!</span>
                        Vui lòng kiểm tra hộp thư đến (hoặc thư mục Spam) của email <strong>{{ session('sent_email') }}</strong>.
                    </div>
                </div>

                <!-- Local Testing Shortcut -->
                @if(app()->environment('local') && session('local_reset_url'))
                    <div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs space-y-1.5">
                        <div class="font-bold flex items-center gap-1.5 text-blue-700">
                            <i class="fa-solid fa-bolt text-amber-500"></i>
                            <span>[Chế Độ Test Local] Liên kết đặt lại mật khẩu:</span>
                        </div>
                        <a href="{{ session('local_reset_url') }}" class="block text-center py-2 px-3 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold transition-all text-xs shadow-sm">
                            Bấm vào đây để mở trang đặt mật khẩu mới &rarr;
                        </a>
                    </div>
                @endif
            @endif

            <!-- Form -->
            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Email Input -->
                <div class="space-y-1.5">
                    <label for="email" class="text-xs font-semibold text-slate-700">Địa chỉ Email của bạn</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-regular fa-envelope text-sm"></i>
                        </span>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                            placeholder="Nhập địa chỉ email"
                            class="w-full bg-background border border-input rounded-xl pl-9 pr-4 py-2.5 text-sm placeholder:text-muted-foreground/60 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-all h-11 @error('email') border-rose-500 @enderror">
                    </div>
                    @error('email')
                        <p class="text-xs text-rose-600 font-medium mt-1 flex items-center gap-1">
                            <i class="fa-solid fa-circle-exclamation text-[11px]"></i> {{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full bg-blue-600 text-white hover:bg-blue-700 h-11 px-4 py-2.5 rounded-xl text-xs font-bold tracking-wide transition-all shadow-md shadow-blue-500/20 hover:shadow flex items-center justify-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Gửi Liên Kết Xác Thực Email</span>
                </button>
            </form>

            <!-- Bottom navigation links -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <a href="{{ route('login') }}" class="text-slate-600 hover:text-blue-600 font-semibold flex items-center gap-1.5 transition-colors">
                    <i class="fa-solid fa-arrow-left text-[11px]"></i> Quay lại đăng nhập
                </a>
                <a href="{{ route('register') }}" class="text-blue-600 hover:underline font-semibold">
                    Đăng ký tài khoản mới
                </a>
            </div>
        </div>

        <!-- Footer -->
        <p class="text-center text-xs text-slate-400">
            Hệ thống Quản lý Bến xe Khách Hòa Bình &copy; {{ date('Y') }}.
        </p>
    </div>

    <!-- Toastify Component -->
    <x-toastify />
</body>

</html>
