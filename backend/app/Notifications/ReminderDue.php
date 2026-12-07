<?php

namespace App\Notifications;

use App\Models\UserReminder;

class ReminderDue extends BaseNotification
{
    protected ?string $preference = 'reminders';

    public function __construct(public UserReminder $reminder) {}

    public function title(): string
    {
        return 'Reminder: '.$this->reminder->title;
    }

    public function body(): string
    {
        return $this->reminder->title.'. Please check the latest details with your bank or programme.';
    }

    public function actionUrl(): ?string
    {
        return route('app.dashboard');
    }
}
