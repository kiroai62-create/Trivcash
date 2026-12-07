<?php

namespace App\Notifications;

class SupportTicketUpdated extends BaseNotification
{
    protected ?string $preference = 'support';

    public function __construct(public App\Models\SupportTicket $ticket) {}

    public function title(): string
    {
        return 'Support replied to '.$this->ticket->reference;
    }

    public function body(): string
    {
        return 'There is a new reply on your ticket "'.$this->ticket->subject.'".';
    }

    public function actionUrl(): ?string
    {
        return route('app.support.show', $this->ticket);
    }
}
