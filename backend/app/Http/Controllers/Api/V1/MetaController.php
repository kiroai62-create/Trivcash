<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Integrations\IntegrationRegistry;
use Illuminate\Http\JsonResponse;

class MetaController extends Controller
{
    /** Public capability flags so clients can hide features that are not available. No secrets. */
    public function status(IntegrationRegistry $integrations): JsonResponse
    {
        return Present::ok([
            'api_version' => 'v1',
            'min_supported_app_version' => config('app.min_mobile_version', '0.1.0'),
            'features' => [
                'assistant' => $integrations->isAvailable('ai'),
                'payments_web' => $integrations->isAvailable('payments'),
                'mobile_purchases' => false, // store billing not integrated; see docs/app-store.md
                'live_travel_availability' => false,
                'balance_sync' => false,
                'gift_card_purchase' => false,
            ],
            'support' => ['email' => config('trivcash.support.email'), 'response_time' => config('trivcash.support.response_time_text')],
        ]);
    }
}
