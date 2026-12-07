<?php

namespace Tests\Feature;

use App\Admin\ResourceRegistry;
use App\Models\Admin;
use App\Models\FeatureFlag;
use App\Models\RewardRuleVersion;
use App\Models\Role;
use App\Models\User;
use App\Services\Security\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPlatform();
    }

    public function test_guests_and_customers_cannot_reach_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/r/plans')->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_admin_without_mfa_is_forced_to_enrol_and_unpassed_mfa_is_challenged(): void
    {
        $admin = Admin::factory()->create(['password' => 'Admin-Password-123!']);
        $admin->roles()->sync([Role::where('key', 'super_admin')->value('id')]);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Admin-Password-123!'])->assertRedirect(route('admin.mfa.setup'));
        $this->get('/admin')->assertRedirect(route('admin.mfa.setup'));

        $this->get('/admin/mfa/setup')->assertOk();
        $secret = session('admin_mfa_setup_secret');
        $this->post('/admin/mfa/setup', ['code' => app(TotpService::class)->currentCode($secret)])->assertOk()->assertSee('recovery codes');
        $this->assertTrue($admin->fresh()->hasMfa());
        $this->get('/admin')->assertOk();
    }

    public function test_mfa_challenge_required_on_each_login(): void
    {
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $admin = Admin::factory()->create(['password' => 'Admin-Password-123!']);
        $admin->forceFill(['mfa_secret' => $secret, 'mfa_confirmed_at' => now()])->save();
        $admin->roles()->sync([Role::where('key', 'super_admin')->value('id')]);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Admin-Password-123!'])->assertRedirect(route('admin.mfa.challenge'));
        $this->get('/admin')->assertRedirect(route('admin.mfa.challenge'));
        $this->post('/admin/mfa', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->post('/admin/mfa', ['code' => $totp->currentCode($secret)])->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk();
    }

    public function test_admin_login_rejects_bad_credentials_and_disabled_admins(): void
    {
        $admin = Admin::factory()->create(['password' => 'Admin-Password-123!', 'status' => 'disabled']);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Admin-Password-123!'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'x@example.com', 'password' => 'nope'])->assertSessionHasErrors('email');
    }

    public function test_role_permissions_are_enforced_server_side(): void
    {
        $this->actingAsAdmin('support_agent');
        $this->get('/admin/support')->assertOk();
        $this->get('/admin/rules')->assertForbidden();
        $this->get('/admin/r/plans')->assertForbidden();
        $this->post('/admin/r/plans', ['code' => 'x'])->assertForbidden();
        $this->get('/admin/admins')->assertForbidden();
        $this->get('/admin/audit')->assertForbidden();
    }

    public function test_content_editor_can_edit_catalogue_but_not_publish_rules(): void
    {
        $this->actingAsAdmin('content_editor');
        $this->get('/admin/r/issuers')->assertOk();
        $this->post('/admin/r/issuers', ['name' => 'New Bank', 'slug' => 'new-bank', 'is_active' => '1'])->assertRedirect();
        $this->assertDatabaseHas('issuers', ['slug' => 'new-bank']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.issuers.created']);
        $p = $this->productWithRule();
        $v = $p->rules->first()?->versions()->first() ?? RewardRuleVersion::first();
        $this->post("/admin/rule-versions/{$v->id}/disable", ['reason' => 'x'])->assertForbidden();
    }

    public function test_sensitive_actions_require_reauthentication(): void
    {
        $this->actingAsAdmin('super_admin', reauthed: false);
        $this->post('/admin/r/plans', ['code' => 'gold', 'name' => 'Gold', 'interval' => 'month'])->assertRedirect(route('admin.reauth'));
        $this->assertDatabaseMissing('plans', ['code' => 'gold']);
        $this->put('/admin/flags/'.FeatureFlag::firstOrFail()->id, ['enabled' => 1])->assertRedirect(route('admin.reauth'));
    }

    public function test_plan_cannot_be_opened_for_purchase_without_price_and_tax(): void
    {
        $this->actingAsAdmin();
        $this->post('/admin/r/plans', ['code' => 'gold', 'name' => 'Gold', 'interval' => 'month', 'is_purchasable' => '1'])->assertSessionHasErrors('is_purchasable');
        $this->post('/admin/r/plans', ['code' => 'gold', 'name' => 'Gold', 'interval' => 'month', 'price_paise' => '299', 'tax_bps' => '18', 'is_purchasable' => '1'])->assertRedirect();
        $this->assertDatabaseHas('plans', ['code' => 'gold', 'price_paise' => 29900, 'tax_bps' => 1800, 'is_purchasable' => true]);
    }

    public function test_integrations_page_never_shows_secret_values(): void
    {
        config(['services.razorpay.key_secret' => 'super-secret-value-123']);
        $this->actingAsAdmin();
        $this->get('/admin/integrations')->assertOk()->assertDontSee('super-secret-value-123')->assertSee('Not implemented');
        $this->post('/admin/integrations/flight_search/toggle', ['enabled' => 1])->assertSessionHas('error');
    }

    public function test_admin_user_view_does_not_expose_wallet_details_and_is_logged(): void
    {
        $user = User::factory()->create();
        $p = $this->productWithRule();
        $user->cards()->create(['card_product_id' => $p->id, 'nickname' => 'Secret nickname']);
        $this->actingAsAdmin('support_agent');
        $this->get("/admin/users/{$user->id}")->assertOk()->assertDontSee('Secret nickname');
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.user_viewed', 'subject_id' => $user->id]);
    }

    public function test_suspending_user_revokes_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('phone');
        $this->actingAsAdmin();
        $this->post("/admin/users/{$user->id}/suspend", ['reason' => 'abuse'])->assertRedirect();
        $this->assertSame('suspended', $user->fresh()->status);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_all_admin_pages_render_for_super_admin(): void
    {
        $this->productWithRule();
        $this->actingAsAdmin();
        foreach (['/admin', '/admin/freshness', '/admin/users', '/admin/rules', '/admin/rules/create', '/admin/support', '/admin/integrations', '/admin/flags', '/admin/jobs', '/admin/audit', '/admin/admins'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (array_keys(ResourceRegistry::all()) as $key) {
            $this->get("/admin/r/{$key}")->assertOk();
            $this->get("/admin/r/{$key}/create")->assertOk();
        }
    }
}
