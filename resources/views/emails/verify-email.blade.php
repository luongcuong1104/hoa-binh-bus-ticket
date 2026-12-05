<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác minh Email - Bến Xe Khách Hòa Bình</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color:#1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border-radius:20px; overflow:hidden; box-shadow:0 10px 25px rgba(15,23,42,0.08); border:1px solid #e2e8f0;">
                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #1d4ed8, #4338ca); padding:28px 32px; text-align:center;">
                            <div style="font-size:20px; font-weight:800; color:#ffffff; letter-spacing:0.5px;">
                                BẾN XE KHÁCH HÒA BÌNH
                            </div>
                            <div style="font-size:12px; color:#bfdbfe; margin-top:4px;">
                                Hệ thống đặt vé xe trực tuyến chính thức
                            </div>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 12px; font-size:15px; font-weight:700; color:#0f172a;">
                                Xin chào {{ $user->full_name }},
                            </p>
                            <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#475569;">
                                Cảm ơn Quý khách đã đăng ký tài khoản tại <strong>Bến xe Khách Hòa Bình</strong>. Vui lòng nhập mã xác minh dưới đây hoặc nhấn vào nút kích hoạt để hoàn tất xác thực Email:
                            </p>

                            <!-- OTP Box -->
                            <div style="background:#eff6ff; border:2px dashed #3b82f6; border-radius:16px; padding:20px; text-align:center; margin-bottom:24px;">
                                <div style="font-size:11px; text-transform:uppercase; letter-spacing:1.5px; color:#1d4ed8; font-weight:700; margin-bottom:8px;">
                                    Mã xác minh của bạn (Hiệu lực 10 phút)
                                </div>
                                <div style="font-size:34px; font-weight:900; letter-spacing:8px; color:#1e3a8a; font-family:monospace;">
                                    {{ $otpCode }}
                                </div>
                            </div>

                            <!-- Button -->
                            <div style="text-align:center; margin-bottom:24px;">
                                <a href="{{ $verificationUrl }}" style="display:inline-block; background:#2563eb; color:#ffffff; text-decoration:none; padding:14px 28px; border-radius:12px; font-size:14px; font-weight:700; box-shadow:0 4px 12px rgba(37,99,235,0.25);">
                                    Xác Minh Email Ngay
                                </a>
                            </div>

                            <p style="margin:0; font-size:12px; line-height:1.6; color:#64748b;">
                                Nếu nút bấm không hoạt động, Quý khách có thể sao chép đường dẫn sau vào trình duyệt:<br>
                                <a href="{{ $verificationUrl }}" style="color:#2563eb; word-break:break-all;">{{ $verificationUrl }}</a>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc; padding:18px 32px; text-align:center; border-top:1px solid #e2e8f0;">
                            <p style="margin:0; font-size:11px; color:#94a3b8;">
                                Email này được gửi tự động từ Hệ thống Bến xe Khách Hòa Bình. Nếu bạn không thực hiện đăng ký này, vui lòng bỏ qua.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
