<?php

namespace App\Services\Billing;

use App\Integrations\IntegrationRegistry;
use App\Integrations\IntegrationUnavailable;
use App\Integrations\Payments\PaymentProvider;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Notifications\SubscriptionChanged;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function __construct(
        private readonly IntegrationRegistry $integrations,
        private readonly PaymentProvider $provider,
        private readonly AuditLogger $audit,
    ) {}

    public function paymentsAvailable(): bool
    {
        return $this->integrations->isAvailable('payments');
    }

    /** @return string URL of the provider-hosted checkout page */
    public function startCheckout(User $user, Plan $plan): string
    {
        if (! $this->paymentsAvailable()) {
            throw new IntegrationUnavailable('payments', 'Paid plans are not available yet.');
        }
        if (! $plan->isReadyForSale()) {
            throw ValidationException::withMessages(['plan' => 'This plan is not available for purchase.']);
        }
        if ($user->activeSubscription()?->plan?->is($plan)) {
            throw ValidationException::withMessages(['plan' => 'You are already on this plan.']);
        }

        $idempotencyKey = 'sub_'.$user->id.'_'.$plan->id.'_'.now()->format('YmdH');
        $existing = Subscription::where('user_id', $user->id)->where('plan_id', $plan->id)->where('status', 'pending')
            ->where('created_at', '>=', now()->subHour())->latest('id')->first();
        if ($existing?->provider_subscription_id && cache()->has('checkout_url:'.$existing->id)) {
            return cache('checkout_url:'.$existing->id);
        }

        $result = $this->provider->createSubscription($user, $plan, $idempotencyKey);

        $subscription = new Subscription(['plan_id' => $plan->id, 'status' => 'pending', 'provider' => $this->provider->key(),
            'provider_subscription_id' => $result['provider_subscription_id']]);
        $subscription->user()->associate($user);
        $subscription->save();
        cache()->put('checkout_url:'.$subscription->id, $result['checkout_url'], now()->addHour());

        $this->audit->log('billing.checkout_started', $subscription, ['plan' => $plan->code], $user);

        return $result['checkout_url'];
    }

    public function cancel(User $user, Subscription $subscription): Subscription
    {
        if ($subscription->user_id !== $user->id) {
            abort(404);
        }
        if (! $subscription->isActive()) {
            throw ValidationException::withMessages(['subscription' => 'This subscription is not active.']);
        }
        if ($subscription->provider) {
            $this->provider->cancelSubscription($subscription, true);
        }
        $subscription->cancel_at_period_end = true;
        $subscription->save();
        $this->audit->log('billing.cancel_requested', $subscription, [], $user);

        return $subscription;
    }

    /**
     * Store and process a verified webhook exactly once.
     *
     * @return string received | duplicate | processed | ignored | failed
     */
    public function handleWebhook(string $rawBody, array $headers, ?string $signature): string
    {
        if (! $this->provider->verifyWebhook($rawBody, $signature)) {
            Log::warning('webhook.signature_invalid', ['provider' => $this->provider->key()]);

            return 'invalid';
        }
        $parsed = $this->provider->parseWebhook($rawBody, $headers);

        $known = WebhookEvent::where('provider', $this->provider->key())->where('event_id', $parsed['event_id'])->first();
        if ($known) {
            return $known->status === 'failed' ? $this->process($known) : 'duplicate';
        }

        try {
            $event = WebhookEvent::create([
                'provider' => $this->provider->key(),
                'event_id' => $parsed['event_id'],
                'event_type' => mb_substr($parsed['type'], 0, 80),
                'signature_valid' => true,
                'payload_sha256' => hash('sha256', $rawBody),
                'payload' => $parsed['payload'],
                'status' => 'received',
            ]);
        } catch (UniqueConstraintViolationException) {
            $existing = WebhookEvent::where('provider', $this->provider->key())->where('event_id', $parsed['event_id'])->first();
            if ($existing && $existing->status !== 'failed') {
                return 'duplicate';
            }
            $event = $existing;
        }

        return $this->process($event);
    }

    public function process(WebhookEvent $event): string
    {
        return DB::transaction(function () use ($event) {
            $event = WebhookEvent::lockForUpdate()->find($event->id);
            if (in_array($event->status, ['processed', 'ignored'], true)) {
                return 'duplicate';
            }
            $event->attempts++;
            try {
                $status = $this->apply($event->event_type, $event->payload ?? []);
                $event->status = $status;
                $event->processed_at = now();
                $event->error = null;
            } catch (\Throwable $e) {
                $event->status = 'failed';
                $event->error = mb_substr(class_basename($e).': '.$e->getMessage(), 0, 255);
                Log::error('webhook.processing_failed', ['event_id' => $event->event_id, 'type' => $event->event_type, 'error' => class_basename($e)]);
            }
            $event->save();

            return $event->status;
        });
    }

    private function apply(string $type, array $payload): string
    {
        $sub = $payload['payload']['subscription']['entity'] ?? null;
        $pay = $payload['payload']['payment']['entity'] ?? null;
        if (! $sub || empty($sub['id'])) {
            return 'ignored';
        }
        $subscription = Subscription::where('provider_subscription_id', $sub['id'])->lockForUpdate()->first();
        if (! $subscription) {
            return 'ignored';
        }

        $ts = fn ($v) => $v ? Carbon::createFromTimestamp((int) $v) : null;
        $previous = $subscription->status;

        switch ($type) {
            case 'subscription.authenticated':
                return 'processed';
            case 'subscription.activated':
            case 'subscription.resumed':
                $subscription->status = 'active';
                break;
            case 'subscription.charged':
                $subscription->status = 'active';
                if ($pay && ! empty($pay['id'])) {
                    $this->recordPayment($subscription, $pay, 'captured');
                }
                break;
            case 'subscription.pending':
            case 'subscription.halted':
                $subscription->status = 'past_due';
                break;
            case 'subscription.cancelled':
                $subscription->status = 'cancelled';
                $subscription->cancelled_at = now();
                break;
            case 'subscription.completed':
                $subscription->status = 'expired';
                break;
            case 'subscription.paused':
                $subscription->status = 'past_due';
                break;
            default:
                return 'ignored';
        }

        $subscription->current_period_start = $ts($sub['current_start'] ?? null) ?? $subscription->current_period_start;
        $subscription->current_period_end = $ts($sub['current_end'] ?? null) ?? $subscription->current_period_end;
        $subscription->save();

        if ($previous !== $subscription->status) {
            $this->audit->log('billing.subscription_status', $subscription, ['from' => $previous, 'to' => $subscription->status, 'event' => $type]);
            $subscription->user?->notify(new SubscriptionChanged($subscription));
        }

        return 'processed';
    }

    private function recordPayment(Subscription $subscription, array $pay, string $status): Payment
    {
        $existing = Payment::where('provider_payment_id', $pay['id'])->first();
        if ($existing) {
            return $existing; // idempotent: the same charge is never recorded twice
        }
        $plan = $subscription->plan;
        $amount = (int) ($pay['amount'] ?? 0);
        $tax = 0;
        if ($plan && $plan->tax_bps !== null) {
            $tax = $amount - intdiv($amount * 10000, 10000 + $plan->tax_bps);
        }

        $payment = new Payment([
            'subscription_id' => $subscription->id,
            'provider' => $this->provider->key(),
            'provider_payment_id' => $pay['id'],
            'provider_order_id' => $pay['order_id'] ?? null,
            'idempotency_key' => $this->provider->key().':'.$pay['id'],
            'amount_paise' => $amount,
            'tax_paise' => $tax,
            'currency' => strtoupper($pay['currency'] ?? 'INR'),
            'status' => $status,
            'receipt_number' => 'TC-'.now()->format('Ym').'-'.Str::upper(Str::random(8)),
            'paid_at' => now(),
        ]);
        $payment->user_id = $subscription->user_id;
        $payment->save();

        return $payment;
    }
}
