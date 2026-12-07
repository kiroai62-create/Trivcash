<?php

namespace Tests\Feature;

use App\Models\CardProduct;
use App\Models\IntegrationSetting;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_test_123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPlatform();
    }

    private function configurePayments(bool $enabled = true): void
    {
        config(['services.razorpay.key_id' => 'rzp_test_x', 'services.razorpay.key_secret' => 'secret', 'services.razorpay.webhook_secret' => self::SECRET]);
        IntegrationSetting::updateOrCreate(['key' => 'payments'], ['enabled' => $enabled]);
    }

    private function webhook(array $payload, ?string $eventId = 'evt_1', ?string $secret = self::SECRET)
    {
        $raw = json_encode($payload);
        $headers = ['X-Razorpay-Signature' => hash_hmac('sha256', $raw, $secret), 'Content-Type' => 'application/json'];
        if ($eventId) {
            $headers['X-Razorpay-Event-Id'] = $eventId;
        }

        return $this->call('POST', '/webhooks/razorpay', [], [], [], $this->transformHeadersToServerVars($headers), $raw);
    }

    public function test_checkout_is_unavailable_without_configuration_and_no_fake_success(): void
    {
        $user = User::factory()->create();
        $plan = Plan::where('code', 'plus_monthly')->first();
        $plan->forceFill(['price_paise' => 19900, 'tax_bps' => 1800, 'is_purchasable' => true, 'provider_plan_id' => 'plan_x'])->save();
        $this->actingAs($user)->post("/app/billing/checkout/{$plan->code}", ['accept_renewal_terms' => '1'])->assertStatus(503);
        $this->assertDatabaseCount('subscriptions', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->actingAs($user)->get('/app/billing')->assertOk()->assertSee('Paid plans are not on sale yet');
    }

    public function test_checkout_redirects_to_provider_hosted_page_when_configured(): void
    {
        $this->configurePayments();
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'sub_123', 'short_url' => 'https://rzp.io/i/abc'])]);
        $user = User::factory()->create();
        $plan = Plan::where('code', 'plus_monthly')->first();
        $plan->forceFill(['price_paise' => 19900, 'tax_bps' => 1800, 'is_purchasable' => true, 'provider_plan_id' => 'plan_x'])->save();
        $this->actingAs($user)->post("/app/billing/checkout/{$plan->code}", [])->assertSessionHasErrors('accept_renewal_terms');
        $this->actingAs($user)->post("/app/billing/checkout/{$plan->code}", ['accept_renewal_terms' => '1'])->assertRedirect('https://rzp.io/i/abc');
        $this->assertDatabaseHas('subscriptions', ['user_id' => $user->id, 'status' => 'pending', 'provider_subscription_id' => 'sub_123']);
        $this->assertFalse($user->fresh()->activeSubscription()?->isActive() ?? false, 'Pending subscriptions grant nothing');
    }

    public function test_webhook_signature_is_verified(): void
    {
        $this->configurePayments();
        $this->webhook(['event' => 'subscription.activated'], 'evt_bad', 'wrong-secret')->assertStatus(400);
        $this->assertDatabaseCount('webhook_events', 0);
    }

    public function test_webhooks_activate_charge_and_are_idempotent(): void
    {
        $this->configurePayments();
        $user = User::factory()->create();
        $plan = Plan::where('code', 'plus_monthly')->first();
        $plan->forceFill(['price_paise' => 19900, 'tax_bps' => 1800])->save();
        $sub = new Subscription(['plan_id' => $plan->id, 'status' => 'pending', 'provider' => 'razorpay', 'provider_subscription_id' => 'sub_9']);
        $sub->user_id = $user->id;
        $sub->save();

        $end = now()->addMonth()->timestamp;
        $charged = ['event' => 'subscription.charged', 'payload' => [
            'subscription' => ['entity' => ['id' => 'sub_9', 'current_start' => now()->timestamp, 'current_end' => $end]],
            'payment' => ['entity' => ['id' => 'pay_1', 'amount' => 23482, 'currency' => 'INR']],
        ]];
        $this->webhook($charged, 'evt_c1')->assertOk()->assertJson(['status' => 'processed']);
        $this->webhook($charged, 'evt_c1')->assertOk()->assertJson(['status' => 'duplicate']);
        $this->webhook($charged, 'evt_c2')->assertOk(); // provider retry with a new event id: payment still recorded once

        $this->assertSame(1, Payment::where('provider_payment_id', 'pay_1')->count());
        $sub->refresh();
        $this->assertSame('active', $sub->status);
        $this->assertTrue($user->fresh()->activeSubscription()->isActive());
        $this->assertSame('plus_monthly', app(EntitlementService::class)->planFor($user->fresh())->code);

        $this->webhook(['event' => 'subscription.cancelled', 'payload' => ['subscription' => ['entity' => ['id' => 'sub_9']]]], 'evt_x')->assertOk();
        $this->assertSame('cancelled', $sub->fresh()->status);
        $this->webhook(['event' => 'subscription.charged', 'payload' => ['subscription' => ['entity' => ['id' => 'sub_unknown']]]], 'evt_u')->assertJson(['status' => 'ignored']);
    }

    public function test_entitlement_limits_are_enforced_server_side(): void
    {
        $user = User::factory()->create();
        $limit = Plan::where('code', 'free')->first()->entitlements()->where('feature_key', 'cards.max')->value('limit_value');
        for ($i = 0; $i < $limit; $i++) {
            $user->cards()->create(['card_product_id' => CardProduct::factory()->create()->id]);
        }
        $p = CardProduct::factory()->create();
        $this->actingAs($user)->post('/app/cards', ['card_product_id' => $p->id])->assertForbidden();
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/cards', ['card_product_id' => $p->id])->assertForbidden()->assertJson(['code' => 'http_403']);
        $this->postJson('/api/v1/assistant', ['question' => 'What is my best card?'])->assertForbidden();
    }

    public function test_refund_request_only_for_own_captured_payment(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $pay = new Payment(['provider' => 'razorpay', 'provider_payment_id' => 'p', 'idempotency_key' => 'k', 'amount_paise' => 100, 'status' => 'captured']);
        $pay->user_id = $a->id;
        $pay->save();
        $this->actingAs($b)->post('/app/billing/refunds', ['payment_id' => $pay->id, 'reason' => 'Please refund me now'])->assertSessionHasErrors('payment_id');
        $this->actingAs($a)->post('/app/billing/refunds', ['payment_id' => $pay->id, 'reason' => 'Please refund me now'])->assertSessionHas('success');
    }
}
