<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Sends to the in-app inbox always, and by email unless the user has turned
 * email off for this category. Security notifications ignore preferences.
 */
abstract class BaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** Preference key in user_profiles.notification_preferences, or null for mandatory notices. */
    protected ?string $preference = null;

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($notifiable instanceof User) {
            $prefs = $notifiable->profile?->notification_preferences ?? [];
            if ($this->preference === null || ($prefs[$this->preference.'_email'] ?? true) !== false) {
                $channels[] = 'mail';
            }
        }

        return $channels;
    }

    abstract public function title(): string;

    abstract public function body(): string;

    public function actionUrl(): ?string
    {
        return null;
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title(), 'body' => $this->body(), 'url' => $this->actionUrl(), 'kind' => class_basename($this)];
    }

    public function toMail(object $notifiable): \Illuminate\Notifications\Messages\MailMessage
    {
        $mail = (new \Illuminate\Notifications\Messages\MailMessage)
            ->subject($this->title().' | TrivCash')
            ->greeting('Hello '.($notifiable->name ?? ''))
            ->line($this->body());
        if ($url = $this->actionUrl()) {
            $mail->action('Open TrivCash', $url);
        }

        return $mail->line('TrivCash will never ask for your card number, CVV, OTP or banking password.');
    }
}
