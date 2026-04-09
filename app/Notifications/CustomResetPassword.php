<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;

class CustomResetPassword extends ResetPassword
{
    use Queueable;

    public function toMail($notifiable)
    {
        $url = $this->resetUrl($notifiable);

        if (static::$toMailCallback) {
            return call_user_func(static::$toMailCallback, $notifiable, $url);
        }

        return (new MailMessage)
            ->subject('Подтверждение email')
            ->markdown('emails.verify-email', [
                'user' => $notifiable,
                'verificationUrl' => $url,
            ]);
    }

}
