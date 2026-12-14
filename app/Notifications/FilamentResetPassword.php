<?php

namespace App\Notifications;

use Filament\Auth\Notifications\ResetPassword as BaseNotification;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The admin panel's password reset email, in the shop's own Arabic wording.
 * Filament resolves its notification class from the container, so binding
 * this subclass in AppServiceProvider replaces only the email, not the flow.
 */
class FilamentResetPassword extends BaseNotification
{
    public function toMail($notifiable): MailMessage
    {
        $store = (string) setting('store_name', 'الصفا للتوريدات الكهربائية');
        $minutes = (int) config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject('إعادة تعيين كلمة مرور لوحة التحكم — '.$store)
            ->view('emails.reset-password', [
                'url' => $this->url,
                'recipientName' => (string) ($notifiable->name ?? ''),
                'storeName' => $store,
                'minutes' => $minutes,
            ]);
    }
}
