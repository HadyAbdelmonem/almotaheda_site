<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Customer password reset email (Arabic, RTL). Built here instead of using
 * Laravel's default English notification so the shop's own layout and brand
 * name are used.
 */
class ResetPasswordNotification extends Notification
{
    public function __construct(public string $url) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $store = (string) setting('store_name', 'الصفا للتوريدات الكهربائية');
        $minutes = (int) config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject('إعادة تعيين كلمة المرور — '.$store)
            ->view('emails.reset-password', [
                'url' => $this->url,
                'recipientName' => (string) ($notifiable->name ?? ''),
                'storeName' => $store,
                'minutes' => $minutes,
            ]);
    }
}
