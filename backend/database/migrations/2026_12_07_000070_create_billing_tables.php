<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->text('description')->nullable();
            $table->string('interval', 8)->default('none'); // none | month | year
            $table->unsignedBigInteger('price_paise')->nullable(); // null = not priced yet
            $table->char('currency', 3)->default('INR');
            $table->unsignedInteger('tax_bps')->nullable();       // e.g. GST rate in bps, null = not configured
            $table->boolean('price_includes_tax')->default(false);
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_public')->default(false);
            $table->boolean('is_purchasable')->default(false);
            $table->string('provider_plan_id', 120)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('plan_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('feature_key', 64);
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('limit_value')->nullable(); // null = unlimited when enabled
            $table->unique(['plan_id', 'feature_key']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('status', 16); // pending | trialing | active | past_due | cancelled | expired
            $table->string('provider', 32)->nullable();
            $table->string('provider_subscription_id', 120)->nullable()->unique();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            // Payment records are retained (pseudonymised) for statutory accounting even after account deletion.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 32);
            $table->string('provider_payment_id', 120)->nullable()->unique();
            $table->string('provider_order_id', 120)->nullable()->index();
            $table->string('idempotency_key', 80)->unique();
            $table->unsignedBigInteger('amount_paise');
            $table->unsignedBigInteger('tax_paise')->default(0);
            $table->char('currency', 3)->default('INR');
            $table->string('status', 16); // created | authorized | captured | failed | refunded
            $table->string('receipt_number', 40)->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->string('status', 16)->default('submitted'); // submitted | approved | rejected | refunded
            $table->text('admin_notes')->nullable();
            $table->foreignId('resolved_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32);
            $table->string('event_id', 120);
            $table->string('event_type', 80);
            $table->boolean('signature_valid');
            $table->string('payload_sha256', 64);
            $table->jsonb('payload')->nullable();
            $table->string('status', 16)->default('received'); // received | processed | ignored | failed
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('processed_at')->nullable();
            $table->string('error', 255)->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_status_chk CHECK (status IN ('pending','trialing','active','past_due','cancelled','expired'))");
            DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_chk CHECK (status IN ('created','authorized','captured','failed','refunded'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('refund_requests');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plan_entitlements');
        Schema::dropIfExists('plans');
    }
};
