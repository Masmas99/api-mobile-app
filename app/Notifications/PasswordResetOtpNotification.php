<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetOtpNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public string $otp)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode OTP Reset Password')
            ->greeting('Halo,')
            ->line('Kami menerima permintaan untuk mengatur ulang password akun Anda.')
            ->line('Gunakan kode OTP berikut:')
            ->line("**{$this->otp}**")
            ->line('Kode OTP ini berlaku selama 60 detik.')
            ->line('Jika Anda tidak meminta reset password, abaikan email ini.');
    }
}
