<?php

namespace App\Integrations\Payments;

use App\Integrations\IntegrationUnavailable;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Razorpay Subscriptions with the Razorpay-hosted checkout page.
 *
 * Must be verified end to end in Razorpay test mode (keys starting rzp_test_)
 * before production keys are configured. See docs/integrations.md.
 */
class RazorpayProvider implements PaymentProvider
{
    public function key(): string
    {
        return 'razorpay';
    }

    private function client(): PendingRequest
    {
        $id = config('services.razorpay.key_id');
        $secret = config('services.razorpay.key_secret');
        if (blank($id) || blank($secret)) {
            throw new IntegrationUnavailable('payments', 'Payments are not configured.');
        }

        return Http::baseUrl(rtrim(config('services.razorpay.base_url'), '/'))
            ->withBasicAuth($id, $secret)
            ->acceptJson()
            ->timeout(config('services.razorpay.timeout', 10))
            ->connectTimeout(5);
    }

    public function createSubscription(User $user, Plan $plan, string $idempotencyKey): array
    {
        if (blank($plan->provider_plan_id)) {
            throw new IntegrationUnavailable('payments', 'This plan is not linked to a payment provider plan yet.');
        }
        try {
            // Not retried automatically: creating a subscription is not idempotent on the provider side.
            $response = $this->client()->post('/subscriptions', [
                'plan_id' => $plan->provider_plan_id,
                'total_count' => $plan->interval === 'year' ? 10 : 120,
                'customer_notify' => 1,
                'notes' => ['trivcash_user_id' => (string) $user->id, 'idempotency_key' => $idempotencyKey],
            ])->throw()->json();
        } catch (RequestException $e) {
            Log::warning('razorpay.create_subscription_failed', ['status' => $e->response?->status()]);
            throw new IntegrationUnavailable('payments', 'The payment provider could not start checkout. Please try again later.');
        }

        if (empty($response['id']) || empty($response['short_url'])) {
            throw new IntegrationUnavailable('payments', 'Unexpected response from the payment provider.');
        }

        return ['provider_subscription_id' => $response['id'], 'checkout_url' => $response['short_url']];
    }

    public function cancelSubscription(Subscription $subscription, bool $atPeriodEnd = true): void
    {
        if (! $subscription->provider_subscription_id) {
            return;
        }
        try {
            $this->client()->retry(2, 500, throw: false)
                ->post('/subscriptions/'.rawurlencode($subscription->provider_subscription_id).'/cancel', [
                    'cancel_at_cycle_end' => $atPeriodEnd ? 1 : 0,
                ])->throw();
        } catch (RequestException $e) {
            Log::warning('razorpay.cancel_failed', ['status' => $e->response?->status()]);
            throw new IntegrationUnavailable('payments', 'The payment provider could not cancel the subscription. Please contact support.');
        }
    }

    public function verifyWebhook(string $rawBody, ?string $signature): bool
    {
        $secret = config('services.razorpay.webhook_secret');
        if (blank($secret) || blank($signature)) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    public function parseWebhook(string $rawBody, array $headers): array
    {
        $payload = json_decode($rawBody, true, 64, JSON_THROW_ON_ERROR);
        $eventId = $headers['x-razorpay-event-id'][0] ?? null;
        if (! $eventId) {
            // Fall back to a deterministic hash so duplicates are still detected.
            $eventId = 'sha256:'.hash('sha256', $rawBody);
        }

        return ['event_id' => (string) $eventId, 'type' => (string) ($payload['event'] ?? 'unknown'), 'payload' => $payload];
    }

    public function healthCheck(): bool
    {
        try {
            return $this->client()->get('/plans', ['count' => 1])->successful();
        } catch (\Throwable) {
            return false;
        }
    }
}
