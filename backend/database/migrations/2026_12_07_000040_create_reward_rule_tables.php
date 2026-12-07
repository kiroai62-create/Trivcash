<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        // Every change is a new version. Only one version per rule may be "published".
        Schema::create('reward_rule_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reward_rule_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('status', 16)->default('draft'); // draft | in_review | published | superseded | disabled | rejected
            $table->string('type', 24);                     // base_earn | accelerated_earn | cashback | exclusion
            $table->foreignId('spending_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('merchant_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('earn_points')->default(0);
            $table->unsignedBigInteger('per_spend_paise')->default(0);
            $table->unsignedInteger('cashback_bps')->default(0);
            $table->unsignedBigInteger('min_transaction_paise')->default(0);
            $table->string('cap_period', 24)->default('none');
            $table->unsignedBigInteger('cap_points')->nullable();
            $table->unsignedBigInteger('cap_cashback_paise')->nullable();
            $table->jsonb('payment_methods')->nullable();
            $table->jsonb('excluded_payment_methods')->nullable();
            $table->boolean('stacks_with_base')->default(false);
            $table->boolean('international_only')->default(false);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('change_summary', 255)->nullable();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('published_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('disabled_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('disabled_at')->nullable();
            $table->foreignId('restored_from_version_id')->nullable()->constrained('reward_rule_versions')->nullOnDelete();
            $table->timestamps();
            $table->unique(['reward_rule_id', 'version']);
            $table->index(['status', 'last_verified_at']);
        });

        // Partial unique index: at most one published version per rule (PostgreSQL and SQLite).
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement("CREATE UNIQUE INDEX reward_rule_versions_one_published ON reward_rule_versions (reward_rule_id) WHERE status = 'published'");
        }
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE reward_rule_versions ADD CONSTRAINT rrv_status_chk CHECK (status IN ('draft','in_review','published','superseded','disabled','rejected'))");
            DB::statement("ALTER TABLE reward_rule_versions ADD CONSTRAINT rrv_type_chk CHECK (type IN ('base_earn','accelerated_earn','cashback','exclusion'))");
            DB::statement('ALTER TABLE reward_rule_versions ADD CONSTRAINT rrv_dates_chk CHECK (effective_to IS NULL OR effective_from IS NULL OR effective_to >= effective_from)');
            DB::statement('ALTER TABLE reward_rule_versions ADD CONSTRAINT rrv_cashback_chk CHECK (cashback_bps <= 10000)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_rule_versions');
        Schema::dropIfExists('reward_rules');
    }
};
