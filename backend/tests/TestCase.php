<?php

namespace Tests;

use App\Models\Admin;
use App\Models\CardProduct;
use App\Models\RewardRule;
use App\Models\RewardRuleVersion;
use App\Models\Role;
use App\Models\User;
use App\Services\Security\TotpService;
use Database\Seeders\PlatformSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function seedPlatform(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, PlatformSeeder::class]);
    }

    /** An admin with the given role, MFA enrolled, and an MFA-passed, recently re-authenticated session. */
    protected function actingAsAdmin(string $role = 'super_admin', bool $reauthed = true): Admin
    {
        $admin = Admin::factory()->create();
        $admin->forceFill(['mfa_secret' => app(TotpService::class)->generateSecret(), 'mfa_confirmed_at' => now()])->save();
        $admin->roles()->sync([Role::where('key', $role)->value('id')]);
        $this->actingAs($admin, 'admin')->withSession(array_filter([
            'admin_mfa_passed' => $admin->id,
            'admin_last_activity' => time(),
            'admin_reauth_at' => $reauthed ? time() : null,
        ]));

        return $admin;
    }

    /** A published card product with a published, freshly verified rule version. */
    protected function productWithRule(array $rule = [], array $product = []): CardProduct
    {
        $p = CardProduct::factory()->create($product);
        $r = RewardRule::create(['card_product_id' => $p->id, 'name' => $rule['name'] ?? 'Base rate']);
        $v = new RewardRuleVersion(array_merge([
            'type' => 'base_earn', 'earn_points' => 2, 'per_spend_paise' => 15000, 'cap_period' => 'none',
            'source_url' => 'https://example.com/terms', 'last_verified_at' => now()->subDays(3),
        ], array_diff_key($rule, ['name' => 1])));
        $v->reward_rule_id = $r->id;
        $v->version = 1;
        $v->status = 'published';
        $v->save();

        return $p;
    }

    protected function verifiedUser(array $attrs = []): User
    {
        return User::factory()->create($attrs);
    }
}
