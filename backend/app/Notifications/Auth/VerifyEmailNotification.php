<?php

namespace App\Notifications\Auth;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Verify your email address | TrivCash')
            ->line('Please confirm your email address to finish setting up TrivCash.')
            ->action('Verify email address', $url)
            ->line('This link expires in '.config('auth.verification.expire', 60).' minutes. If you did not create an account, you can ignore this email.');
    }
}
