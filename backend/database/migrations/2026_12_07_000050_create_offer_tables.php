<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16)->index();         // bank | merchant | travel | gift_card
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->foreignId('merchant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('benefit_kind', 24);           // instant_discount | cashback | bonus_points
            $table->unsignedInteger('discount_bps')->default(0);
            $table->unsignedBigInteger('flat_benefit_paise')->default(0);
            $table->unsignedBigInteger('bonus_points')->default(0);
            $table->unsignedBigInteger('max_benefit_paise')->nullable();
            $table->unsignedBigInteger('min_spend_paise')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 16)->default('pending_review'); // pending_review | active | expired | disabled
            $table->boolean('stackable_with_rewards')->nullable();   // null = terms are silent
            $table->boolean('stackable_with_other_offers')->default(false);
            $table->jsonb('payment_methods')->nullable();
            $table->text('terms')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->boolean('is_sponsored')->default(false);
            $table->foreignId('affiliate_partner_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
            $table->index(['status', 'ends_at']);
        });

        Schema::create('card_product_offer', function (Blueprint $table) {
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_product_id')->constrained()->cascadeOnDelete();
            $table->primary(['offer_id', 'card_product_id']);
        });

        Schema::create('issuer_offer', function (Blueprint $table) {
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('issuer_id')->constrained()->cascadeOnDelete();
            $table->primary(['offer_id', 'issuer_id']);
        });

        Schema::create('card_network_offer', function (Blueprint $table) {
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_network_id')->constrained()->cascadeOnDelete();
            $table->primary(['offer_id', 'card_network_id']);
        });

        Schema::create('offer_spending_category', function (Blueprint $table) {
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('spending_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['offer_id', 'spending_category_id']);
        });

        Schema::create('offer_conditions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->string('label', 120);
            $table->text('description');
            $table->unsignedSmallInteger('sort')->default(0);
        });

        Schema::create('gift_card_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('brand', 120);
            $table->text('usable_at');
            $table->text('restrictions');
            $table->string('validity', 160);
            $table->text('refund_policy');
            $table->text('important_conditions')->nullable();
            $table->string('provider_key', 64)->nullable();
            $table->boolean('purchasable')->default(false); // true only after a provider integration is live and tested
            $table->timestamps();
        });

        // Offers a user saw elsewhere and typed in. Never shown to anyone else; labelled unverified.
        Schema::create('user_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->foreignId('merchant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('card_product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('benefit_kind', 24);
            $table->unsignedInteger('discount_bps')->default(0);
            $table->unsignedBigInteger('flat_benefit_paise')->default(0);
            $table->unsignedBigInteger('max_benefit_paise')->nullable();
            $table->unsignedBigInteger('min_spend_paise')->default(0);
            $table->date('ends_on')->nullable();
            $table->boolean('stackable_with_rewards')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE offers ADD CONSTRAINT offers_status_chk CHECK (status IN ('pending_review','active','expired','disabled'))");
            DB::statement('ALTER TABLE offers ADD CONSTRAINT offers_dates_chk CHECK (ends_at IS NULL OR starts_at IS NULL OR ends_at >= starts_at)');
            DB::statement('ALTER TABLE offers ADD CONSTRAINT offers_bps_chk CHECK (discount_bps <= 10000)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_offers');
        Schema::dropIfExists('gift_card_details');
        Schema::dropIfExists('offer_conditions');
        Schema::dropIfExists('offer_spending_category');
        Schema::dropIfExists('card_network_offer');
        Schema::dropIfExists('issuer_offer');
        Schema::dropIfExists('card_product_offer');
        Schema::dropIfExists('offers');
    }
};
