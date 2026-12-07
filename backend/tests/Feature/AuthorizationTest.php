<?php

namespace Tests\Feature;

use App\Models\DataExportRequest;
use App\Models\User;
use App\Services\Rewards\ComparisonService;
use App\Services\Rewards\LoyaltyService;
use App\Services\Support\TicketService;
use App\Services\Travel\TravelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * IDOR coverage: user B must never reach user A's records by URL, form or API.
 * Foreign records return 404 so their existence is not revealed.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $a;

    private User $b;

    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPlatform();
        $this->a = User::factory()->create();
        $this->b = User::factory()->create();
        $product = $this->productWithRule();
        $card = $this->a->cards()->create(['card_product_id' => $product->id, 'nickname' => 'A card']);
        $acct = app(LoyaltyService::class)->save($this->a, ['reward_programme_id' => $product->reward_programme_id, 'balance_points' => 5000]);
        $cmp = app(ComparisonService::class);
        $comparison = $cmp->store($this->a, $cmp->compareForUser($this->a, ['amount_paise' => 100000, 'payment_method' => 'online'], [$card->id]));
        $calc = app(TravelService::class)->calculate($this->a, ['cash_price_paise' => 1000000, 'points_required' => 10000, 'taxes_paise' => 0, 'travellers' => 1])['calculation'];
        $goal = $this->a->travelGoals()->create(['title' => 'A goal', 'target_programme_id' => $product->reward_programme_id, 'target_points' => 1000, 'status' => 'active']);
        $ticket = app(TicketService::class)->open($this->a, 'cards', 'A private ticket', 'Private ticket body text');
        $export = $this->a->dataExports()->create(['status' => 'ready', 'file_path' => 'user-'.$this->a->id.'/x.zip', 'expires_at' => now()->addDay()]);
        \Storage::disk('exports')->put($export->file_path, 'secret');
        $uo = $this->a->userOffers()->create(['title' => 'A offer', 'benefit_kind' => 'cashback', 'discount_bps' => 100]);
        $this->ids = compact('card', 'acct', 'comparison', 'calc', 'goal', 'ticket', 'export', 'uo');
    }

    public function test_web_urls_for_another_users_records_return_404(): void
    {
        $i = $this->ids;
        $this->actingAs($this->b);
        foreach ([
            "/app/cards/{$i['card']->id}", "/app/cards/{$i['card']->id}/edit", "/app/rewards/{$i['acct']->id}", "/app/rewards/{$i['acct']->id}/edit",
            "/app/compare/{$i['comparison']->id}", "/app/travel/{$i['calc']->id}", "/app/goals/{$i['goal']->id}", "/app/goals/{$i['goal']->id}/edit",
            "/app/support/{$i['ticket']->reference}",
        ] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->put("/app/cards/{$i['card']->id}", ['nickname' => 'hacked'])->assertNotFound();
        $this->delete("/app/cards/{$i['card']->id}")->assertNotFound();
        $this->put("/app/rewards/{$i['acct']->id}", ['reward_programme_id' => $i['acct']->reward_programme_id, 'balance_points' => 1])->assertNotFound();
        $this->delete("/app/rewards/{$i['acct']->id}")->assertNotFound();
        $this->delete("/app/goals/{$i['goal']->id}")->assertNotFound();
        $this->delete("/app/my-offers/{$i['uo']->id}")->assertNotFound();
        $this->post("/app/support/{$i['ticket']->reference}/reply", ['body' => 'injected'])->assertNotFound();
        $this->withSession(['auth.password_confirmed_at' => time()])->get("/app/settings/exports/{$i['export']->id}/download")->assertNotFound();

        $this->assertDatabaseHas('user_cards', ['id' => $i['card']->id, 'nickname' => 'A card']);
        $this->assertDatabaseHas('travel_goals', ['id' => $i['goal']->id]);
        $this->assertDatabaseMissing('support_messages', ['body' => 'injected']);
    }

    public function test_cannot_compare_with_another_users_card_or_link_their_card(): void
    {
        $this->actingAs($this->b)->post('/app/compare', ['amount' => '1000', 'payment_method' => 'online', 'user_card_ids' => [$this->ids['card']->id]])
            ->assertSessionHasErrors('user_card_ids');
        $this->actingAs($this->b)->post('/app/rewards', ['reward_programme_id' => $this->ids['acct']->reward_programme_id, 'user_card_id' => $this->ids['card']->id])
            ->assertSessionHasErrors('user_card_id');
        $this->actingAs($this->b)->post('/app/goals', ['title' => 'x', 'target_programme_id' => $this->ids['acct']->reward_programme_id, 'target_points' => 10, 'loyalty_account_ids' => [$this->ids['acct']->id]])
            ->assertSessionHasErrors('loyalty_account_ids.0');
    }

    public function test_listing_pages_only_show_own_records(): void
    {
        $this->actingAs($this->b);
        $this->get('/app/cards')->assertOk()->assertDontSee('A card');
        $this->get('/app/support')->assertOk()->assertDontSee('A private ticket');
        $this->get('/app/goals')->assertOk()->assertDontSee('A goal');
        $this->get('/app/compare/history')->assertOk()->assertDontSee(route('app.compare.show', $this->ids['comparison']));
    }

    public function test_api_denies_access_to_another_users_records(): void
    {
        $i = $this->ids;
        Sanctum::actingAs($this->b);
        foreach (["/api/v1/cards/{$i['card']->id}", "/api/v1/loyalty-accounts/{$i['acct']->id}", "/api/v1/loyalty-accounts/{$i['acct']->id}/history",
            "/api/v1/comparisons/{$i['comparison']->id}", "/api/v1/travel/calculations/{$i['calc']->id}", "/api/v1/travel-goals/{$i['goal']->id}",
            "/api/v1/support/tickets/{$i['ticket']->reference}", "/api/v1/privacy/exports/{$i['export']->id}/download"] as $url) {
            $this->getJson($url)->assertNotFound()->assertJson(['code' => 'not_found']);
        }
        $this->patchJson("/api/v1/cards/{$i['card']->id}", ['nickname' => 'x'])->assertNotFound();
        $this->deleteJson("/api/v1/cards/{$i['card']->id}")->assertNotFound();
        $this->deleteJson("/api/v1/travel-goals/{$i['goal']->id}")->assertNotFound();
        $this->postJson('/api/v1/comparisons', ['amount_paise' => 1000, 'payment_method' => 'online', 'user_card_ids' => [$i['card']->id]])->assertStatus(422);
        $this->getJson('/api/v1/cards')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('user_cards', ['id' => $i['card']->id]);
    }

    public function test_owner_can_access_and_download_own_export(): void
    {
        $this->actingAs($this->a)->withSession(['auth.password_confirmed_at' => time()])
            ->get("/app/settings/exports/{$this->ids['export']->id}/download")->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_expired_export_cannot_be_downloaded(): void
    {
        DataExportRequest::whereKey($this->ids['export']->id)->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($this->a)->withSession(['auth.password_confirmed_at' => time()])
            ->get("/app/settings/exports/{$this->ids['export']->id}/download")->assertNotFound();
    }

    public function test_non_numeric_and_guessed_ids_are_404(): void
    {
        $this->actingAs($this->b)->get('/app/cards/abc')->assertNotFound();
        $this->actingAs($this->b)->get('/app/cards/999999')->assertNotFound();
    }

    public function test_guests_are_redirected_and_api_returns_401(): void
    {
        $this->get('/app/cards')->assertRedirect(route('login'));
        $this->getJson('/api/v1/cards')->assertUnauthorized()->assertJson(['code' => 'unauthenticated']);
    }
}
