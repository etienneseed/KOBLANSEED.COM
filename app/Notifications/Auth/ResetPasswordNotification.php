<?php

namespace App\Notifications\Auth;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    /**
     * @param  string  $url
     */
    protected function buildMailMessage($url): MailMessage
    {
        $appName = config('app.name');

        return (new MailMessage)
            ->subject("Reset your {$appName} password")
            ->greeting('Hello!')
            ->line("We received a request to reset the password for your {$appName} account.")
            ->action('Reset password', $url)
            ->line('This link will expire in '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' minutes and can only be used once.')
            ->line('If you did not request a password reset, you can ignore this email. Your password will not change.');
    }
}
