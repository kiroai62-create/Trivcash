<?php

namespace Tests\Feature;

use App\Models\CardProduct;
use App\Models\RewardRule;
use App\Models\RewardRuleVersion;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** E2E: admin drafts → tests → another admin publishes → customers' comparisons use it → rollback. */
class RuleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_rule_lifecycle(): void
    {
        $this->seedPlatform();
        $product = CardProduct::factory()->create();
        $editor = $this->actingAsAdmin('content_editor');

        $this->post('/admin/rules', [
            'card_product_id' => $product->id, 'name' => 'Base rate', 'type' => 'base_earn', 'earn_points' => 4, 'per_spend' => '100',
            'cap_period' => 'none', 'source_url' => 'https://example.com/t', 'last_verified_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect();
        $v1 = RewardRuleVersion::firstOrFail();
        $this->assertSame('draft', $v1->status);
        $this->assertSame(10000, $v1->per_spend_paise);

        // Test calculation before publishing.
        $this->post("/admin/rule-versions/{$v1->id}/test", ['amount' => '1000', 'payment_method' => 'online'])->assertSessionHas('rule_test');
        $this->assertSame(40, session('rule_test')['result']['options'][0]['points_earned']);

        $this->post("/admin/rule-versions/{$v1->id}/submit")->assertSessionHas('success');
        $this->assertSame('in_review', $v1->fresh()->status);

        // Customer comparisons do not use unpublished rules.
        $user = User::factory()->create();
        $card = $user->cards()->create(['card_product_id' => $product->id]);
        $this->actingAs($user)->post('/app/compare', ['amount' => '1000', 'payment_method' => 'online', 'user_card_ids' => [$card->id]]);
        $this->assertSame('cannot_determine', $user->comparisons()->latest('id')->first()->decision);

        // Author cannot self-publish.
        $this->actingAs($editor, 'admin');
        $reviewer = $this->actingAsAdmin('rules_reviewer');
        $this->actingAs($editor, 'admin')->withSession(['admin_mfa_passed' => $editor->id, 'admin_reauth_at' => time(), 'admin_last_activity' => time()])
            ->post("/admin/rule-versions/{$v1->id}/publish")->assertForbidden();

        $this->actingAs($reviewer, 'admin')->withSession(['admin_mfa_passed' => $reviewer->id, 'admin_reauth_at' => time(), 'admin_last_activity' => time()])
            ->post("/admin/rule-versions/{$v1->id}/publish")->assertSessionHas('success');
        $this->assertSame('published', $v1->fresh()->status);
        $this->assertSame($reviewer->id, $v1->fresh()->published_by_admin_id);

        $this->actingAs($user)->post('/app/compare', ['amount' => '1000', 'payment_method' => 'online', 'user_card_ids' => [$card->id]]);
        $latest = $user->comparisons()->latest('id')->first();
        $this->assertSame(40, $latest->result['options'][0]['points_earned']);

        // New version 2 (bad change), published, then rolled back to v1.
        $this->actingAs($editor, 'admin')->withSession(['admin_mfa_passed' => $editor->id, 'admin_reauth_at' => time(), 'admin_last_activity' => time()]);
        $this->post("/admin/rule-versions/{$v1->id}/draft")->assertRedirect();
        $v2 = RewardRuleVersion::where('version', 2)->firstOrFail();
        $this->put("/admin/rule-versions/{$v2->id}", ['type' => 'base_earn', 'earn_points' => 40, 'per_spend' => '100', 'cap_period' => 'none',
            'source_url' => 'https://example.com/t', 'last_verified_at' => now()->format('Y-m-d\TH:i')])->assertRedirect();
        $this->post("/admin/rule-versions/{$v2->id}/submit");
        $this->actingAs($reviewer, 'admin')->withSession(['admin_mfa_passed' => $reviewer->id, 'admin_reauth_at' => time(), 'admin_last_activity' => time()]);
        $this->post("/admin/rule-versions/{$v2->id}/publish");
        $this->assertSame('superseded', $v1->fresh()->status);
        $this->post("/admin/rule-versions/{$v1->id}/rollback")->assertSessionHas('success');
        $live = RewardRule::first()->publishedVersion;
        $this->assertSame(3, $live->version);
        $this->assertSame(4, $live->earn_points);
        $this->assertSame(1, RewardRuleVersion::where('status', 'published')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'rule.rolled_back']);

        // Disabling removes it from comparisons.
        $this->post("/admin/rule-versions/{$live->id}/disable", ['reason' => 'Terms changed'])->assertSessionHas('warning');
        $this->assertNull(RewardRule::first()->publishedVersion);
    }

    public function test_submit_requires_source_and_fresh_verification(): void
    {
        $this->seedPlatform();
        $product = CardProduct::factory()->create();
        $this->actingAsAdmin('content_editor');
        $this->post('/admin/rules', ['card_product_id' => $product->id, 'name' => 'X', 'type' => 'base_earn', 'earn_points' => 1, 'per_spend' => '100', 'cap_period' => 'none']);
        $v = RewardRuleVersion::firstOrFail();
        $this->post("/admin/rule-versions/{$v->id}/submit")->assertSessionHasErrors(['source_url', 'last_verified_at']);
        $this->put("/admin/rule-versions/{$v->id}", ['type' => 'base_earn', 'earn_points' => 1, 'per_spend' => '100', 'cap_period' => 'none', 'source_url' => 'https://example.com', 'last_verified_at' => now()->subYears(2)->format('Y-m-d\TH:i')]);
        $this->post("/admin/rule-versions/{$v->id}/submit")->assertSessionHasErrors('last_verified_at');
    }

    public function test_only_one_published_version_per_rule_is_enforced_by_database(): void
    {
        $p = $this->productWithRule();
        $rule = RewardRule::firstOrFail();
        $v = new RewardRuleVersion(['type' => 'base_earn', 'cap_period' => 'none']);
        $v->reward_rule_id = $rule->id;
        $v->version = 2;
        $v->status = 'published';
        $this->expectException(QueryException::class);
        $v->save();
    }
}
