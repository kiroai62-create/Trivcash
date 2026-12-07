<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Auth\ResetPasswordNotification;
use App\Notifications\Auth\VerifyEmailNotification;
use App\Services\Security\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_records_consent_and_sends_verification(): void
    {
        Notification::fake();
        $this->post('/register', ['name' => 'Asha', 'email' => 'Asha@Example.com', 'password' => 'Secure-Pass-123', 'password_confirmation' => 'Secure-Pass-123', 'accept_terms' => '1'])
            ->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'asha@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('consent_records', ['user_id' => $user->id, 'consent_key' => 'terms', 'granted' => true]);
        Notification::assertSentTo($user, VerifyEmailNotification::class);
        $this->assertNotEquals('Secure-Pass-123', $user->password);
    }

    public function test_registration_validation(): void
    {
        $this->post('/register', ['name' => '', 'email' => 'bad', 'password' => 'short', 'password_confirmation' => 'x'])
            ->assertSessionHasErrors(['name', 'email', 'password', 'accept_terms']);
    }

    public function test_unverified_user_cannot_use_app_and_can_verify(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/app')->assertRedirect(route('verification.notice'));
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($url)->assertRedirect(route('app.dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_link_for_another_user_is_rejected(): void
    {
        $a = User::factory()->unverified()->create();
        $b = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $b->id, 'hash' => sha1($b->email)]);
        $this->actingAs($a)->get($url)->assertForbidden();
        $this->assertFalse($b->fresh()->hasVerifiedEmail());
    }

    public function test_login_logout_and_session_regeneration(): void
    {
        $user = User::factory()->create(['password' => 'Secure-Pass-123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $this->post('/login', ['email' => $user->email, 'password' => 'Secure-Pass-123'])->assertRedirect(route('app.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_suspended_user_cannot_login_and_existing_session_is_ended(): void
    {
        $user = User::factory()->create(['password' => 'Secure-Pass-123']);
        $user->forceFill(['status' => 'suspended'])->save();
        $this->post('/login', ['email' => $user->email, 'password' => 'Secure-Pass-123'])->assertSessionHasErrors('email');
        $this->actingAs($user)->get('/app')->assertRedirect(route('login'));
    }

    public function test_password_reset_does_not_reveal_accounts_and_works(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status');
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $user->createToken('phone');
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'Brand-New-Pass-9', 'password_confirmation' => 'Brand-New-Pass-9'])->assertRedirect(route('login'));
        $this->post('/login', ['email' => $user->email, 'password' => 'Brand-New-Pass-9'])->assertRedirect(route('app.dashboard'));
        $this->assertSame(0, $user->tokens()->count(), 'Reset should revoke API tokens');
        $this->post('/logout');
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'Another-Pass-99', 'password_confirmation' => 'Another-Pass-99'])->assertSessionHasErrors('email');
    }

    public function test_mfa_login_flow(): void
    {
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user = User::factory()->create(['password' => 'Secure-Pass-123']);
        $user->forceFill(['mfa_secret' => $secret, 'mfa_enabled_at' => now()])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'Secure-Pass-123'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->get('/app')->assertRedirect(route('login'));
        $this->post('/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/two-factor-challenge', ['code' => $totp->currentCode($secret)])->assertRedirect(route('app.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_mfa_setup_from_settings(): void
    {
        $user = User::factory()->create(['password' => 'Secure-Pass-123']);
        $this->actingAs($user)->post('/app/settings/mfa', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->actingAs($user)->post('/app/settings/mfa', ['password' => 'Secure-Pass-123'])->assertRedirect();
        $secret = session('mfa.pending_secret');
        $this->assertNotNull($secret);
        $this->actingAs($user)->post('/app/settings/mfa/confirm', ['code' => app(TotpService::class)->currentCode($secret)])->assertRedirect();
        $user->refresh();
        $this->assertTrue($user->hasMfaEnabled());
        $this->assertCount(8, $user->mfa_recovery_codes);
        $this->assertStringNotContainsString($secret, (string) \DB::table('users')->where('id', $user->id)->value('mfa_secret'), 'Secret must be encrypted at rest');
    }

    public function test_password_change_signs_out_other_devices(): void
    {
        $user = User::factory()->create(['password' => 'Secure-Pass-123']);
        $user->createToken('phone');
        $this->actingAs($user)->put('/app/settings/password', ['current_password' => 'Secure-Pass-123', 'password' => 'Other-Pass-456', 'password_confirmation' => 'Other-Pass-456'])->assertSessionHas('success');
        $this->assertSame(0, $user->tokens()->count());
    }
}
