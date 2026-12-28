<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác minh Email - Bến Xe Khách Hòa Bình</title>
</head>
<body style="margin:0; padding:0; background-color:#F9F8F4; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color:#1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border-radius:20px; overflow:hidden; box-shadow:0 10px 25px rgba(15,23,42,0.08); border:1px solid #DFD9C8;">
                    <!-- Header -->
                    <tr>
                        <td style="background:#F3F0E6; border-bottom:1px solid #DFD9C8; padding:28px 32px; text-align:center;">
                            <div style="font-size:20px; font-weight:800; color:#1E293B; letter-spacing:0.5px;">
                                BẾN XE KHÁCH HÒA BÌNH
                            </div>
                            <div style="font-size:12px; color:#5C4632; margin-top:4px; font-weight:600;">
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
                                Cảm ơn Quý khách đã đăng ký tài khoản tại <strong>Bến xe Khách Hòa Bình</strong>. Vui lòng nhập mã xác minh gồm 6 chữ số dưới đây trên trang xác thực để hoàn tất xác minh Email:
                            </p>

                            <!-- OTP Box -->
                            <div style="background:#F9F8F4; border:2px dashed #DFD9C8; border-radius:16px; padding:20px; text-align:center; margin-bottom:20px;">
                                <div style="font-size:11px; text-transform:uppercase; letter-spacing:1.5px; color:#5C4632; font-weight:700; margin-bottom:8px;">
                                    Mã xác minh của bạn (Hiệu lực 3 phút)
                                </div>
                                <div style="font-size:34px; font-weight:900; letter-spacing:8px; color:#5C4632; font-family:monospace;">
                                    {{ $otpCode }}
                                </div>
                            </div>

                            <p style="margin:0; font-size:12px; line-height:1.6; color:#64748b;">
                                Vui lòng không chia sẻ mã xác minh này với bất kỳ ai. Nếu Quý khách không thực hiện đăng ký tài khoản, vui lòng bỏ qua email này.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#F9F8F4; padding:18px 32px; text-align:center; border-top:1px solid #DFD9C8;">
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
