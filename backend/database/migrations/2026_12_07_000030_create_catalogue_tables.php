<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Card and rewards catalogue. Units:
 *  - *_paise: integer INR paise (bigint)
 *  - *_bps:   integer basis points (1% = 100 bps)
 *  - reference_value_paise: paise per point, decimal(12,4)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_networks', function (Blueprint $table) {
            $table->id();
            $table->string('key', 32)->unique();
            $table->string('name', 64);
            $table->timestamps();
        });

        Schema::create('issuers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('website_url', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('reward_programmes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 140);
            $table->string('slug', 160)->unique();
            $table->string('type', 16)->index(); // card | airline | hotel | other
            $table->foreignId('issuer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('website_url', 500)->nullable();
            $table->decimal('reference_value_paise', 12, 4)->nullable();
            $table->string('value_basis', 160)->nullable();
            $table->string('value_source_url', 500)->nullable();
            $table->timestamp('value_verified_at')->nullable();
            $table->text('expiry_policy')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('spending_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('spending_categories')->nullOnDelete();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->string('icon', 40)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('merchants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spending_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('website_url', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('card_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issuer_id')->constrained()->restrictOnDelete();
            $table->foreignId('card_network_id')->constrained()->restrictOnDelete();
            $table->foreignId('reward_programme_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('tier', 40)->nullable();
            $table->unsignedBigInteger('joining_fee_paise')->nullable();
            $table->unsignedBigInteger('annual_fee_paise')->nullable();
            $table->string('annual_fee_waiver', 255)->nullable();
            $table->unsignedInteger('forex_markup_bps')->nullable();
            $table->text('lounge_access')->nullable();
            $table->text('benefits_summary')->nullable();
            $table->text('eligibility')->nullable();
            $table->string('official_url', 500)->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->string('status', 16)->default('draft')->index(); // draft | published | discontinued
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
            $table->index(['issuer_id', 'status']);
        });

        Schema::create('card_product_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_product_id')->constrained()->cascadeOnDelete();
            $table->string('tag', 32); // travel | lounge | dining | cashback | shopping | fuel | premium | lifetime_free
            $table->unique(['card_product_id', 'tag']);
            $table->index('tag');
        });

        Schema::create('affiliate_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('disclosure_text');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Sponsored or affiliate placements are labelled and never used for ranking.
        Schema::create('card_product_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('affiliate_partner_id')->nullable()->constrained()->nullOnDelete();
            $table->string('placement_type', 16); // sponsored | affiliate
            $table->string('apply_url', 500)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE reward_programmes ADD CONSTRAINT reward_programmes_type_chk CHECK (type IN ('card','airline','hotel','other'))");
            DB::statement("ALTER TABLE card_products ADD CONSTRAINT card_products_status_chk CHECK (status IN ('draft','published','discontinued'))");
            DB::statement('ALTER TABLE reward_programmes ADD CONSTRAINT reward_programmes_value_chk CHECK (reference_value_paise IS NULL OR reference_value_paise >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('card_product_placements');
        Schema::dropIfExists('affiliate_partners');
        Schema::dropIfExists('card_product_tags');
        Schema::dropIfExists('card_products');
        Schema::dropIfExists('merchants');
        Schema::dropIfExists('spending_categories');
        Schema::dropIfExists('reward_programmes');
        Schema::dropIfExists('issuers');
        Schema::dropIfExists('card_networks');
    }
};
