<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('city', 80)->nullable();
            $table->jsonb('notification_preferences')->nullable();
            $table->jsonb('privacy_preferences')->nullable();
            $table->timestamps();
        });

        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('consent_key', 64);          // terms, privacy_policy, marketing_email, ai_assistant, ...
            $table->boolean('granted');
            $table->string('policy_version', 32)->nullable();
            $table->string('ip_hash', 64)->nullable();  // HMAC of IP, not the raw address
            $table->string('channel', 16)->default('web'); // web | mobile
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'consent_key', 'created_at']);
        });

        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 16); // android | ios
            $table->text('token');           // encrypted cast
            $table->string('token_hash', 64)->unique();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
        Schema::dropIfExists('consent_records');
        Schema::dropIfExists('user_profiles');
    }
};
