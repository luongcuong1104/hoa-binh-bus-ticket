<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thiết lập mật khẩu mới | Bến xe Khách Hòa Bình</title>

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
                <p class="text-xs text-slate-500 mt-0.5">Xác thực & Thiết lập mật khẩu mới</p>
            </div>
        </div>

        <!-- Reset Password Card -->
        <div class="bg-card text-card-foreground border border-border rounded-2xl shadow-xl p-6 md:p-8 space-y-5">
            <!-- Icon & Heading -->
            <div class="text-center space-y-2">
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center text-2xl mx-auto shadow-inner">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h2 class="text-lg font-bold text-slate-900 tracking-tight">Thiết Lập Mật Khẩu Mới</h2>
                <p class="text-xs text-slate-600 leading-relaxed max-w-xs mx-auto">
                    Liên kết xác thực email hợp lệ. Vui lòng nhập mật khẩu mới để bảo vệ tài khoản của bạn.
                </p>
            </div>

            <!-- Form -->
            <form action="{{ route('password.store') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Password Reset Token -->
                <input type="hidden" name="token" value="{{ $token }}">

                <!-- Email Input -->
                <div class="space-y-1.5">
                    <label for="email" class="text-xs font-semibold text-slate-700">Địa chỉ Email xác nhận</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-regular fa-envelope text-sm"></i>
                        </span>
                        <input type="email" name="email" id="email" value="{{ old('email', $email) }}" required
                            placeholder="Nhập địa chỉ email"
                            class="w-full bg-slate-50 border border-input rounded-xl pl-9 pr-4 py-2.5 text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-all h-11 @error('email') border-rose-500 @enderror">
                    </div>
                    @error('email')
                        <p class="text-xs text-rose-600 font-medium mt-1 flex items-center gap-1">
                            <i class="fa-solid fa-circle-exclamation text-[11px]"></i> {{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- New Password Input -->
                <div class="space-y-1.5">
                    <label for="password" class="text-xs font-semibold text-slate-700">Mật khẩu mới</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input type="password" name="password" id="password" required autofocus
                            placeholder="Nhập mật khẩu mới"
                            class="w-full bg-background border border-input rounded-xl pl-9 pr-10 py-2.5 text-sm placeholder:text-muted-foreground/60 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-all h-11 @error('password') border-rose-500 @enderror">
                        <button type="button" onclick="togglePasswordVisibility('password', 'toggleIcon1')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700">
                            <i class="fa-regular fa-eye" id="toggleIcon1"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-rose-600 font-medium mt-1 flex items-center gap-1">
                            <i class="fa-solid fa-circle-exclamation text-[11px]"></i> {{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Confirm Password Input -->
                <div class="space-y-1.5">
                    <label for="password_confirmation" class="text-xs font-semibold text-slate-700">Xác nhận mật khẩu mới</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-lock-open text-sm"></i>
                        </span>
                        <input type="password" name="password_confirmation" id="password_confirmation" required
                            placeholder="Nhập lại mật khẩu mới"
                            class="w-full bg-background border border-input rounded-xl pl-9 pr-10 py-2.5 text-sm placeholder:text-muted-foreground/60 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-all h-11">
                        <button type="button" onclick="togglePasswordVisibility('password_confirmation', 'toggleIcon2')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700">
                            <i class="fa-regular fa-eye" id="toggleIcon2"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full bg-blue-600 text-white hover:bg-blue-700 h-11 px-4 py-2.5 rounded-xl text-xs font-bold tracking-wide transition-all shadow-md shadow-blue-500/20 hover:shadow flex items-center justify-center gap-2">
                    <i class="fa-solid fa-check"></i>
                    <span>Cập Nhật Mật Khẩu & Kích Hoạt</span>
                </button>
            </form>

            <!-- Bottom navigation links -->
            <div class="pt-3 border-t border-slate-100 text-center text-xs">
                <a href="{{ route('login') }}" class="text-slate-600 hover:text-blue-600 font-semibold inline-flex items-center gap-1.5 transition-colors">
                    <i class="fa-solid fa-arrow-left text-[11px]"></i> Hủy và quay lại Đăng nhập
                </a>
            </div>
        </div>

        <!-- Footer -->
        <p class="text-center text-xs text-slate-400">
            Hệ thống Quản lý Bến xe Khách Hòa Bình &copy; {{ date('Y') }}.
        </p>
    </div>

    <!-- Toggle Password Visibility Script -->
    <script>
        function togglePasswordVisibility(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fa-regular fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fa-regular fa-eye';
            }
        }
    </script>

    <!-- Toastify Component -->
    <x-toastify />
</body>

</html>
