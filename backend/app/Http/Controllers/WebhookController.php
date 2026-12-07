<?php

namespace App\Http\Controllers;

use App\Services\Billing\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function razorpay(Request $request, SubscriptionService $billing): JsonResponse
    {
        $raw = $request->getContent();
        if (strlen($raw) > 256 * 1024) {
            return response()->json(['status' => 'too_large'], 413);
        }

        $status = $billing->handleWebhook($raw, $request->headers->all(), $request->header('X-Razorpay-Signature'));

        // Invalid signatures get 400 so they are not mistaken for success. Duplicates and
        // ignored events return 200 so the provider stops retrying them.
        return match ($status) {
            'invalid' => response()->json(['status' => 'invalid_signature'], 400),
            'failed' => response()->json(['status' => 'failed'], 500),
            default => response()->json(['status' => $status]),
        };
    }
}
