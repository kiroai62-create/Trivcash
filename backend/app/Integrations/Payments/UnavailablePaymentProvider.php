<?php

namespace App\Integrations\Payments;

use App\Integrations\IntegrationUnavailable;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;

/** Used when no payment provider is configured. Never simulates a successful payment. */
class UnavailablePaymentProvider implements PaymentProvider
{
    public function key(): string
    {
        return 'none';
    }

    public function createSubscription(User $user, Plan $plan, string $idempotencyKey): array
    {
        throw new IntegrationUnavailable('payments', 'Paid plans are not available yet.');
    }

    public function cancelSubscription(Subscription $subscription, bool $atPeriodEnd = true): void
    {
        throw new IntegrationUnavailable('payments');
    }

    public function verifyWebhook(string $rawBody, ?string $signature): bool
    {
        return false;
    }

    public function parseWebhook(string $rawBody, array $headers): array
    {
        throw new IntegrationUnavailable('payments');
    }

    public function healthCheck(): bool
    {
        return false;
    }
}
