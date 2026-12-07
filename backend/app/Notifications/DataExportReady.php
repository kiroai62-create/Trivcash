<?php

namespace App\Notifications;

use App\Models\DataExportRequest;

class DataExportReady extends BaseNotification
{
    public function __construct(public DataExportRequest $export) {}

    public function title(): string
    {
        return 'Your data export is ready';
    }

    public function body(): string
    {
        return 'Your TrivCash data export is ready. Sign in to download it before '.$this->export->expires_at?->format('j M Y, H:i').' IST.';
    }

    public function actionUrl(): ?string
    {
        return route('app.settings.privacy');
    }
}
