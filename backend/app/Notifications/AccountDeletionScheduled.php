<?php

namespace App\Notifications;

use App\Models\AccountDeletionRequest;

class AccountDeletionScheduled extends BaseNotification
{
    public function __construct(public AccountDeletionRequest $request) {}

    public function title(): string
    {
        return 'Account deletion scheduled';
    }

    public function body(): string
    {
        return 'Your TrivCash account and data will be permanently deleted on '.$this->request->scheduled_for->format('j M Y').'. You can cancel this from Settings before then by signing in.';
    }

    public function actionUrl(): ?string
    {
        return route('app.settings.privacy');
    }
}
