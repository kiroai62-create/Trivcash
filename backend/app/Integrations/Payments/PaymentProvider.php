<?php

namespace App\Integrations\Payments;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;

interface PaymentProvider
{
    public function key(): string;

    /**
     * Create a provider-hosted subscription checkout. TrivCash never sees card data.
     *
     * @return array{provider_subscription_id:string, checkout_url:string}
     */
    public function createSubscription(User $user, Plan $plan, string $idempotencyKey): array;

    public function cancelSubscription(Subscription $subscription, bool $atPeriodEnd = true): void;

    /** Verify the webhook signature over the exact raw request body. */
    public function verifyWebhook(string $rawBody, ?string $signature): bool;

    /** @return array{event_id:string, type:string, payload:array} */
    public function parseWebhook(string $rawBody, array $headers): array;

    public function healthCheck(): bool;
}
