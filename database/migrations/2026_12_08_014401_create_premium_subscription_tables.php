<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Premium subscriptions, payments, webhook log, admin audit log and pinned projects.
 *
 * Additive only: existing tables only gain nullable/defaulted columns ("add column" never rebuilds a
 * SQLite table), so no existing record is touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Platform staff flag for the admin area. Never mass-assignable; set with `php artisan demoverse:admin`.
            $table->boolean('is_admin')->default(false);
            // Denormalized end of the paid Premium period, kept in sync by App\Services\SubscriptionService.
            // Premium is "now < premium_expires_at", so access ends on time even if a scheduled job is late.
            $table->timestamp('premium_expires_at')->nullable()->index();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->timestamp('pinned_at')->nullable();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('plan', 20)->default('premium');
            $table->string('interval', 10)->nullable()->comment('monthly | yearly (last purchased)');
            $table->string('status', 20)->default('active')->comment('active | canceled | expired | revoked');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->timestamp('canceled_at')->nullable();
            $table->string('payment_provider', 20)->nullable();
            $table->string('provider_subscription_id')->nullable();
            $table->unsignedSmallInteger('last_reminder_days')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_reference', 40)->unique();
            $table->string('provider', 20)->default('paymongo');
            $table->string('provider_checkout_id')->nullable()->unique();
            $table->string('provider_payment_id')->nullable()->unique();
            $table->string('plan', 20)->default('premium');
            $table->string('interval', 10);
            $table->unsignedInteger('amount');
            $table->string('currency', 3)->default('PHP');
            $table->string('payment_method', 30)->nullable();
            $table->string('status', 20)->default('pending')->comment('pending | paid | failed | expired | canceled | refunded');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamp('period_starts_at')->nullable();
            $table->timestamp('period_ends_at')->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'paid_at']);
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('event_id')->unique();
            $table->string('type', 80);
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('subscriptions');

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('pinned_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['premium_expires_at']);
            $table->dropColumn(['is_admin', 'premium_expires_at']);
        });
    }
};
