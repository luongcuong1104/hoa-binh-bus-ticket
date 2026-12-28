<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SecurityOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $otpCode,
        public string $purpose = 'reset_password'
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isReset = $this->purpose === 'reset_password';
        $subject = $isReset
            ? 'Mã OTP đặt lại mật khẩu | Bến Xe Khách Hòa Bình'
            : 'Mã OTP xác thực đổi mật khẩu | Bến Xe Khách Hòa Bình';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.security-otp', [
                'user' => $notifiable,
                'otpCode' => $this->otpCode,
                'purposeTitle' => $isReset ? 'Đặt lại mật khẩu tài khoản' : 'Xác thực đổi mật khẩu',
                'purposeDesc' => $isReset
                    ? 'Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn. Vui lòng nhập mã OTP 6 chữ số dưới đây để tiếp tục:'
                    : 'Bạn đang thực hiện đổi mật khẩu trong phần Hồ sơ cá nhân. Vui lòng nhập mã OTP 6 chữ số dưới đây để xác nhận:',
            ]);
    }
}
