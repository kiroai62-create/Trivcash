<?php

namespace App\Notifications;

use App\Models\Subscription;

class SubscriptionChanged extends BaseNotification
{
    protected ?string $preference = 'billing';

    public function __construct(public Subscription $subscription) {}

    public function title(): string
    {
        return 'Your subscription was updated';
    }

    public function body(): string
    {
        return 'Your '.($this->subscription->plan?->name ?? 'TrivCash').' subscription status is now '.str_replace('_', ' ', $this->subscription->status).'.';
    }

    public function actionUrl(): ?string
    {
        return route('app.billing');
    }
}
