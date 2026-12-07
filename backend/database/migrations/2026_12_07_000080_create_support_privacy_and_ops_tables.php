<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 20)->unique();
            $table->string('category', 24);  // account | cards | rewards | travel | billing | payment | privacy | other
            $table->string('priority', 12);  // low | normal | high | urgent
            $table->string('status', 20)->default('open'); // open | awaiting_support | awaiting_user | resolved | closed
            $table->string('subject', 160);
            $table->boolean('escalated')->default(false);
            $table->foreignId('assigned_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'priority']);
            $table->index(['user_id', 'last_activity_at']);
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('author_type', 8); // user | admin
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->text('body');
            $table->boolean('is_internal')->default(false); // admin-only notes, never shown to the user
            $table->timestamp('created_at')->useCurrent();
            $table->index(['support_ticket_id', 'created_at']);
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 191);
            $table->string('topic', 32);
            $table->text('message');
            $table->string('ip_hash', 64)->nullable();
            $table->string('status', 16)->default('new');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->text('body');
            $table->string('level', 12)->default('info'); // info | warning
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('data_export_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('pending'); // pending | processing | ready | expired | failed
            $table->string('file_path', 255)->nullable();     // on the private "exports" disk
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });

        Schema::create('account_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('pending'); // pending | cancelled | completed
            $table->string('reason', 500)->nullable();
            $table->timestamp('scheduled_for');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'scheduled_for']);
        });

        // Audit log for administrative and security-relevant actions. Never stores secrets or raw tokens.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor_type', 16); // admin | user | system
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 96);
            $table->string('subject_type', 96)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['actor_type', 'actor_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
            $table->index(['action', 'created_at']);
        });

        Schema::create('feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->boolean('enabled')->default(false);
            $table->string('description', 255)->nullable();
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        // Operational state for integrations. Secrets live in the environment, never here.
        Schema::create('integration_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 48)->unique();
            $table->boolean('enabled')->default(false);
            $table->timestamp('last_checked_at')->nullable();
            $table->string('last_status', 24)->nullable(); // healthy | failing | unconfigured
            $table->string('last_error', 255)->nullable();
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('source_verifications', function (Blueprint $table) {
            $table->id();
            $table->morphs('verifiable');
            $table->string('source_url', 500)->nullable();
            $table->string('outcome', 16); // confirmed | changed | unreachable
            $table->text('notes')->nullable();
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('verified_at');
            $table->timestamps();
        });

        Schema::create('job_heartbeats', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->timestamp('last_ran_at')->nullable();
            $table->string('last_status', 16)->nullable();
            $table->string('last_message', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('content_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('title', 160);
            $table->string('meta_description', 300)->nullable();
            $table->longText('body'); // Markdown; rendered with raw HTML stripped
            $table->boolean('is_published')->default(false);
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('category', 40);
            $table->string('question', 255);
            $table->text('answer');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // Metadata only. Prompt and answer text are never stored.
        Schema::create('assistant_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32);
            $table->string('status', 16); // answered | refused | error
            $table->unsignedInteger('question_chars');
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['assistant_usage', 'faqs', 'content_pages', 'job_heartbeats', 'source_verifications', 'integration_settings',
            'feature_flags', 'audit_logs', 'account_deletion_requests', 'data_export_requests', 'announcements',
            'notifications', 'contact_messages', 'support_messages', 'support_tickets'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
