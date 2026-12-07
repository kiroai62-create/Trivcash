<?php

namespace Tests\Feature;

use App\Console\Maintenance;
use App\Models\AccountDeletionRequest;
use App\Models\Offer;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserReminder;
use App\Notifications\ReminderDue;
use App\Services\Privacy\PrivacyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivacyAndJobsTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_is_generated_privately_and_csv_is_formula_safe(): void
    {
        Storage::fake('exports');
        $user = User::factory()->create();
        $p = $this->productWithRule();
        $user->cards()->create(['card_product_id' => $p->id, 'nickname' => '=HYPERLINK("http://evil")']);
        $this->actingAs($user)->post('/app/settings/exports')->assertSessionHas('success');
        $export = $user->dataExports()->first();
        $this->assertSame('ready', $export->status);
        Storage::disk('exports')->assertExists($export->file_path);
        $this->assertStringStartsWith('user-'.$user->id.'/', $export->file_path);
        $this->assertFalse(str_contains(config('filesystems.disks.exports.root'), 'public'));

        $zip = new \ZipArchive;
        $tmp = tempnam(sys_get_temp_dir(), 'z');
        file_put_contents($tmp, Storage::disk('exports')->get($export->file_path));
        $zip->open($tmp);
        $this->assertStringContainsString("'=HYPERLINK", $zip->getFromName('cards.csv'));
        $this->assertStringNotContainsString('password', strtolower($zip->getFromName('trivcash-data.json')));
    }

    public function test_deletion_request_cancel_and_purge(): void
    {
        $user = User::factory()->create(['password' => 'Secure-Pass-123']);
        $this->actingAs($user)->post('/app/settings/deletion', ['password' => 'wrong', 'confirm' => 'DELETE'])->assertSessionHasErrors('password');
        $this->actingAs($user)->post('/app/settings/deletion', ['password' => 'Secure-Pass-123', 'confirm' => 'delete'])->assertSessionHasErrors('confirm');
        $this->actingAs($user)->post('/app/settings/deletion', ['password' => 'Secure-Pass-123', 'confirm' => 'DELETE'])->assertSessionHas('warning');
        $this->assertSame('pending_deletion', $user->fresh()->status);
        $this->actingAs($user)->delete('/app/settings/deletion')->assertSessionHas('success');
        $this->assertSame('active', $user->fresh()->status);

        $req = app(PrivacyService::class)->requestDeletion($user->fresh(), null);
        $pay = new Payment(['provider' => 'razorpay', 'provider_payment_id' => 'p1', 'idempotency_key' => 'k1', 'amount_paise' => 100, 'status' => 'captured']);
        $pay->user_id = $user->id;
        $pay->save();
        $user->cards()->create(['card_product_id' => $this->productWithRule()->id]);
        AccountDeletionRequest::whereKey($req->id)->update(['scheduled_for' => now()->subMinute()]);

        Maintenance::run('purge_deleted_accounts', fn () => Maintenance::purgeDeletedAccounts(app(PrivacyService::class)));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('user_cards', ['user_id' => $user->id]);
        $this->assertDatabaseHas('payments', ['id' => $pay->id, 'user_id' => null]);
        $this->assertDatabaseHas('job_heartbeats', ['name' => 'purge_deleted_accounts', 'last_status' => 'ok']);
    }

    public function test_scheduled_tasks_expire_offers_and_send_reminders(): void
    {
        Notification::fake();
        $o = Offer::create(['type' => 'bank', 'title' => 'Old', 'benefit_kind' => 'cashback', 'status' => 'active', 'ends_at' => now()->subDay(), 'last_verified_at' => now()]);
        Maintenance::run('expire_offers', fn () => Maintenance::expireOffers());
        $this->assertSame('expired', $o->fresh()->status);

        $user = User::factory()->create();
        $r = new UserReminder(['type' => 'custom', 'title' => 'Points expiring', 'remind_on' => now()->toDateString()]);
        $r->user_id = $user->id;
        $r->save();
        Maintenance::sendReminders();
        Notification::assertSentTo($user, ReminderDue::class);
        $this->assertNotNull($r->fresh()->sent_at);
        Maintenance::sendReminders();
        Notification::assertSentToTimes($user, ReminderDue::class, 1);
    }

    public function test_expiry_reminder_is_created_from_balance(): void
    {
        $user = User::factory()->create();
        $p = $this->productWithRule();
        $this->actingAs($user)->post('/app/rewards', ['reward_programme_id' => $p->reward_programme_id, 'balance_points' => 1000, 'expiry_date' => now()->addMonths(2)->toDateString(), 'expiry_reminder' => '1'])->assertRedirect();
        $this->assertDatabaseHas('user_reminders', ['user_id' => $user->id, 'type' => 'points_expiry']);
        $this->assertDatabaseHas('points_balance_entries', ['user_id' => $user->id, 'balance_after' => 1000, 'source' => 'manual']);
        $this->assertDatabaseHas('loyalty_accounts', ['user_id' => $user->id, 'balance_source' => 'manual']);
    }

    public function test_users_cannot_claim_connected_balance_source(): void
    {
        $user = User::factory()->create();
        $p = $this->productWithRule();
        $this->actingAs($user)->post('/app/rewards', ['reward_programme_id' => $p->reward_programme_id, 'balance_points' => 10, 'balance_source' => 'connected']);
        $this->assertDatabaseHas('loyalty_accounts', ['user_id' => $user->id, 'balance_source' => 'manual']);
    }
}
