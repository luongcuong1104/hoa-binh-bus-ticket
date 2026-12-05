<?php

namespace App\Notifications;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyCustomerEmailNotification extends Notification
{
    use Queueable;

    public function __construct(public string $otpCode)
    {
    }

    /**
     * Kênh gửi thông báo.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Nội dung Email xác minh tiếng Việt.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );

        return (new MailMessage)
            ->subject('Xác minh địa chỉ Email | Bến Xe Khách Hòa Bình')
            ->view('emails.verify-email', [
                'user' => $notifiable,
                'otpCode' => $this->otpCode,
                'verificationUrl' => $verificationUrl,
            ]);
    }
}
