<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CardProduct;
use App\Models\Merchant;
use App\Models\Offer;
use App\Models\RewardProgramme;
use App\Models\SpendingCategory;
use App\Models\TransferRule;
use App\Models\User;
use App\Services\Support\TicketService;
use Database\Seeders\DemoCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Web E2E: add card → enter points → compare → travel → goal → support. */
class CustomerFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_journey_and_all_app_pages_render(): void
    {
        $this->seedPlatform();
        $this->seed(DemoCatalogueSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);

        $voyager = CardProduct::where('slug', 'demo-horizon-voyager')->first();
        $everyday = CardProduct::where('slug', 'demo-meridian-everyday')->first();
        $this->post('/app/cards', ['card_product_id' => $voyager->id, 'nickname' => 'Travel'])->assertRedirect();
        $this->post('/app/cards', ['card_product_id' => $everyday->id])->assertRedirect();
        $this->post('/app/cards', ['card_product_id' => $everyday->id, 'nickname' => 'card 4111111111111111'])->assertSessionHasErrors('nickname');
        [$c1, $c2] = $user->cards()->pluck('id')->all();

        $this->post('/app/rewards', ['reward_programme_id' => $voyager->reward_programme_id, 'user_card_id' => $c1, 'balance_points' => 40000])->assertRedirect();

        $food = SpendingCategory::where('slug', 'food-delivery')->value('id');
        $merchant = Merchant::where('slug', 'demo-quickbite')->value('id');
        $this->post('/app/compare', ['amount' => '1000', 'payment_method' => 'online', 'spending_category_id' => $food, 'merchant_id' => $merchant, 'user_card_ids' => [$c1, $c2]])->assertRedirect();
        $cmp = $user->comparisons()->latest('id')->first();
        $best = $cmp->result['options'][0];
        $this->assertSame('Everyday Cashback (demo)', $best['card_name']);
        // 5% of ₹1000 = ₹50 (cap usage unknown → partial) + 10% offer capped at ₹150 → ₹100; offer stacks.
        $this->assertSame(5000 + 10000, $best['effective_benefit_paise']);
        $this->get("/app/compare/{$cmp->id}")->assertOk()->assertSee('Everyday Cashback (demo)')->assertSee('usage this period is unknown');

        $air = RewardProgramme::where('slug', 'demo-skyway-miles')->first();
        $transfer = TransferRule::where('to_programme_id', $air->id)->first();
        $this->post('/app/travel', ['cash_price' => '18500', 'points_required' => 15000, 'taxes' => '1200', 'travellers' => 1, 'target_programme_id' => $air->id,
            'transfer_rule_id' => $transfer->id, 'use_saved_balances' => '1', 'origin' => 'BLR', 'destination' => 'DEL'])->assertRedirect();
        $calc = $user->travelCalculations()->first();
        $this->assertSame(30000, $calc->result['points_option']['source_points_to_transfer']);
        $this->assertSame(0, $calc->result['gap']['source_shortfall']);
        $this->get("/app/travel/{$calc->id}")->assertOk()->assertSee('irreversible')->assertSee('Live availability not connected');

        $acct = $user->loyaltyAccounts()->first();
        $this->post('/app/goals', ['title' => 'Delhi trip', 'target_programme_id' => $air->id, 'target_points' => 30000, 'loyalty_account_ids' => [$acct->id]])->assertRedirect();
        $goal = $user->travelGoals()->first();
        $this->get("/app/goals/{$goal->id}")->assertOk()->assertSee('66%');

        $this->post('/app/support', ['category' => 'rewards', 'subject' => 'Points missing', 'body' => 'My OTP is 123456 please check'])->assertSessionHasErrors('body');
        $this->post('/app/support', ['category' => 'rewards', 'subject' => 'Points missing', 'body' => 'My points for last month are missing.'])->assertRedirect();
        $ticket = $user->supportTickets()->first();
        $admin = Admin::factory()->create();
        app(TicketService::class)->adminReply($admin, $ticket, 'Internal: check logs', true, null);
        app(TicketService::class)->adminReply($admin, $ticket, 'We are looking into it.', false, null);
        $this->get("/app/support/{$ticket->reference}")->assertOk()->assertSee('We are looking into it.')->assertDontSee('Internal: check logs');

        foreach (['/app', '/app/cards', '/app/cards/create', "/app/cards/{$c1}", "/app/cards/{$c1}/edit", '/app/rewards', '/app/rewards/create', "/app/rewards/{$acct->id}",
            '/app/compare', '/app/compare/history', '/app/offers', '/app/travel', '/app/goals', '/app/goals/create', "/app/goals/{$goal->id}/edit", '/app/assistant',
            '/app/support', '/app/support/new', '/app/billing', '/app/notifications', '/app/settings/profile', '/app/settings/security', '/app/settings/notifications', '/app/settings/privacy'] as $url) {
            $this->get($url)->assertOk();
        }
        $offer = Offer::where('type', 'gift_card')->first();
        $this->get("/app/offers/{$offer->id}")->assertOk()->assertSee('Refunds')->assertSee('not available yet');
    }
}
