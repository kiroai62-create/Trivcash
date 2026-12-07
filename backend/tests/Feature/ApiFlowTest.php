<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Security\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Mirrors what the Flutter app does, end to end over the JSON API. */
class ApiFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_journey(): void
    {
        $this->seedPlatform();
        $product = $this->productWithRule();

        $this->postJson('/api/v1/auth/register', ['name' => 'Ravi', 'email' => 'ravi@example.com', 'password' => 'Secure-Pass-123', 'password_confirmation' => 'Secure-Pass-123', 'device_name' => 'Pixel'])
            ->assertStatus(422)->assertJsonPath('code', 'validation_failed')->assertJsonStructure(['errors' => ['accept_terms']]);

        $reg = $this->postJson('/api/v1/auth/register', ['name' => 'Ravi', 'email' => 'ravi@example.com', 'password' => 'Secure-Pass-123', 'password_confirmation' => 'Secure-Pass-123', 'accept_terms' => true, 'device_name' => 'Pixel'])
            ->assertCreated()->assertJsonStructure(['data' => ['token', 'expires_at', 'user' => ['id', 'email', 'email_verified']]]);
        $token = $reg->json('data.token');
        $auth = ['Authorization' => 'Bearer '.$token];

        // Unverified users can read their identity but not wallet endpoints.
        $this->getJson('/api/v1/auth/me', $auth)->assertOk()->assertJsonPath('data.email_verified', false);
        $this->getJson('/api/v1/cards', $auth)->assertForbidden();
        User::where('email', 'ravi@example.com')->first()->markEmailAsVerified();
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/catalogue/meta', $auth)->assertOk()->assertJsonStructure(['data' => ['categories', 'merchants', 'payment_methods']]);
        $this->getJson('/api/v1/card-products', $auth)->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/card-products/{$product->id}", $auth)->assertOk()->assertJsonPath('data.rules.0.description', '2 pts per ₹150');

        $card = $this->postJson('/api/v1/cards', ['card_product_id' => $product->id, 'nickname' => '4111111111111111'], $auth)->assertStatus(422);
        $card = $this->postJson('/api/v1/cards', ['card_product_id' => $product->id, 'nickname' => 'Daily'], $auth)->assertCreated()->json('data.id');

        $this->postJson('/api/v1/loyalty-accounts', ['reward_programme_id' => $product->reward_programme_id, 'user_card_id' => $card, 'balance_points' => 12000], $auth)
            ->assertCreated()->assertJsonPath('data.balance_source', 'manual')->assertJsonPath('data.freshness', 'manual');

        $cmp = $this->postJson('/api/v1/comparisons', ['amount_paise' => 1000000, 'payment_method' => 'online', 'user_card_ids' => [$card]], $auth)
            ->assertCreated()->assertJsonPath('data.options.0.points_earned', 132)->assertJsonPath('data.options.0.effective_benefit_paise', 3300);
        $this->getJson('/api/v1/comparisons/'.$cmp->json('data.id'), $auth)->assertOk();

        $this->postJson('/api/v1/travel/calculations', ['cash_price_paise' => 2000000, 'points_required' => 15000, 'taxes_paise' => 150000, 'travellers' => 1, 'target_balance' => 20000], $auth)
            ->assertCreated()->assertJsonPath('data.cash_saved_paise', 1850000)->assertJsonPath('data.live_availability_connected', false);

        $this->postJson('/api/v1/travel-goals', ['title' => 'Goa', 'target_programme_id' => $product->reward_programme_id, 'target_points' => 24000], $auth)
            ->assertCreated()->assertJsonPath('data.progress.target_points', 24000);

        $this->postJson('/api/v1/support/tickets', ['category' => 'payment', 'subject' => 'Charged twice', 'body' => 'I was charged twice for my plan.'], $auth)
            ->assertCreated()->assertJsonPath('data.priority', 'high')->assertJsonPath('data.escalated', true);

        $this->getJson('/api/v1/dashboard', $auth)->assertOk()->assertJsonCount(1, 'data.cards')->assertJsonCount(1, 'data.balances');
        $this->getJson('/api/v1/subscription', $auth)->assertOk()->assertJsonPath('data.purchase_available_in_app', false);
        $this->getJson('/api/v1/status')->assertOk()->assertJsonPath('data.features.live_travel_availability', false);

        // Logout revokes this token.
        $this->postJson('/api/v1/auth/logout', [], $auth)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me', $auth)->assertUnauthorized();
    }

    public function test_login_errors_and_mfa_required(): void
    {
        $user = User::factory()->create(['password' => 'Secure-Pass-123']);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'bad', 'device_name' => 'x'])->assertStatus(422)->assertJsonPath('code', 'validation_failed');
        $user->forceFill(['mfa_secret' => app(TotpService::class)->generateSecret(), 'mfa_enabled_at' => now()])->save();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Secure-Pass-123', 'device_name' => 'x'])->assertStatus(422)->assertJsonPath('code', 'mfa_required');
    }

    public function test_logout_all_and_expired_token(): void
    {
        $user = User::factory()->create();
        $t1 = $user->createToken('a')->plainTextToken;
        $t2 = $user->createToken('b')->plainTextToken;
        $this->postJson('/api/v1/auth/logout-all', [], ['Authorization' => 'Bearer '.$t1])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$t2])->assertUnauthorized();

        $expired = $user->createToken('c', ['app'], now()->subMinute())->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$expired])->assertUnauthorized();
    }

    public function test_errors_never_leak_stack_traces(): void
    {
        config(['app.debug' => false]);
        $this->getJson('/api/v1/nope')->assertNotFound()->assertExactJson(['message' => 'Not found.', 'code' => 'not_found']);
    }

    public function test_api_rate_limit(): void
    {
        config(['trivcash.rate_limits.login_per_minute' => 2]);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'x', 'device_name' => 'x']);
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'x', 'device_name' => 'x'])->assertStatus(429)->assertJsonPath('code', 'rate_limited');
    }

    public function test_pagination_is_bounded(): void
    {
        $this->productWithRule();
        $u = User::factory()->create();
        Sanctum::actingAs($u);
        $this->getJson('/api/v1/card-products?per_page=100000')->assertOk()->assertJsonPath('meta.per_page', 100);
    }
}
