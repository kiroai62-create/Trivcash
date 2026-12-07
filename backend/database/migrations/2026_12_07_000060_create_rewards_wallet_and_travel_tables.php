<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_programme_id')->constrained('reward_programmes')->cascadeOnDelete();
            $table->foreignId('to_programme_id')->constrained('reward_programmes')->cascadeOnDelete();
            $table->unsignedInteger('ratio_from');
            $table->unsignedInteger('ratio_to');
            $table->unsignedBigInteger('minimum_source_points')->default(0);
            $table->unsignedBigInteger('source_multiple')->default(1);
            $table->unsignedBigInteger('fee_paise')->nullable(); // null = unknown
            $table->string('estimated_time', 120)->nullable();
            $table->boolean('irreversible')->default(true);
            $table->unsignedBigInteger('max_source_points_per_period')->nullable();
            $table->string('limit_period', 24)->nullable();
            $table->string('status', 16)->default('draft')->index(); // draft | active | disabled
            $table->string('source_url', 500)->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->index(['from_programme_id', 'to_programme_id', 'status']);
        });

        Schema::create('user_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_product_id')->constrained()->restrictOnDelete();
            $table->string('nickname', 60)->nullable();
            $table->unsignedTinyInteger('statement_day')->nullable(); // optional, used for cap periods
            $table->timestamps();
            $table->index(['user_id', 'card_product_id']);
        });

        Schema::create('loyalty_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reward_programme_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_card_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label', 80)->nullable();
            $table->unsignedBigInteger('balance_points')->nullable();
            $table->string('balance_source', 16)->default('manual'); // manual | connected | estimated
            $table->date('balance_as_of')->nullable();
            $table->unsignedBigInteger('expiring_points')->nullable();
            $table->date('expiry_date')->nullable();
            $table->boolean('expiry_reminder')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'reward_programme_id']);
            $table->index(['expiry_date', 'expiry_reminder']);
        });

        Schema::create('points_balance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loyalty_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('balance_after');
            $table->bigInteger('delta')->nullable();
            $table->string('source', 16)->default('manual');
            $table->string('note', 255)->nullable();
            $table->date('recorded_on');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['loyalty_account_id', 'recorded_on']);
        });

        Schema::create('purchase_comparisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_paise');
            $table->foreignId('spending_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('merchant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_method', 24);
            $table->string('decision', 24);
            $table->foreignId('best_card_product_id')->nullable()->constrained('card_products')->nullOnDelete();
            $table->string('engine_version', 16);
            $table->jsonb('result');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('travel_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('origin', 80)->nullable();
            $table->string('destination', 80)->nullable();
            $table->string('trip_type', 16)->default('one_way');
            $table->date('depart_on')->nullable();
            $table->date('return_on')->nullable();
            $table->unsignedTinyInteger('travellers')->default(1);
            $table->string('cabin', 24)->nullable();
            $table->string('kind', 16)->default('flight'); // flight | hotel
            $table->foreignId('target_programme_id')->nullable()->constrained('reward_programmes')->nullOnDelete();
            $table->foreignId('transfer_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->jsonb('inputs');
            $table->jsonb('result');
            $table->string('verdict', 32);
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('travel_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('destination', 120)->nullable();
            $table->date('target_date')->nullable();
            $table->foreignId('target_programme_id')->nullable()->constrained('reward_programmes')->nullOnDelete();
            $table->unsignedBigInteger('target_points');
            $table->text('notes')->nullable();
            $table->boolean('reminder_enabled')->default(false);
            $table->string('status', 16)->default('active'); // active | achieved | archived
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('travel_goal_loyalty_account', function (Blueprint $table) {
            $table->foreignId('travel_goal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('loyalty_account_id')->constrained()->cascadeOnDelete();
            $table->primary(['travel_goal_id', 'loyalty_account_id']);
        });

        Schema::create('user_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32); // points_expiry | goal_date | annual_fee | custom
            $table->nullableMorphs('remindable');
            $table->string('title', 160);
            $table->date('remind_on');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['remind_on', 'sent_at']);
            $table->index(['user_id', 'remind_on']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE transfer_rules ADD CONSTRAINT transfer_rules_ratio_chk CHECK (ratio_from > 0 AND ratio_to > 0 AND source_multiple > 0)');
            DB::statement('ALTER TABLE transfer_rules ADD CONSTRAINT transfer_rules_distinct_chk CHECK (from_programme_id <> to_programme_id)');
            DB::statement("ALTER TABLE loyalty_accounts ADD CONSTRAINT loyalty_source_chk CHECK (balance_source IN ('manual','connected','estimated'))");
            DB::statement('ALTER TABLE travel_goals ADD CONSTRAINT travel_goals_target_chk CHECK (target_points > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_reminders');
        Schema::dropIfExists('travel_goal_loyalty_account');
        Schema::dropIfExists('travel_goals');
        Schema::dropIfExists('travel_calculations');
        Schema::dropIfExists('purchase_comparisons');
        Schema::dropIfExists('points_balance_entries');
        Schema::dropIfExists('loyalty_accounts');
        Schema::dropIfExists('user_cards');
        Schema::dropIfExists('transfer_rules');
    }
};
