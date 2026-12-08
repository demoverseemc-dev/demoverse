<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Premium phase 2: project galleries and videos, profile customization, theme preference and the
 * verification request workflow.
 *
 * Additive only: existing tables only gain nullable/defaulted columns ("add column" never rebuilds a
 * SQLite table), so no existing record is changed except that already-verified accounts are labelled as
 * creators (the blue badge they already show).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // creator (blue badge) | organization (gold badge). Set only by admins, alongside verified_at.
            $table->string('verification_type', 16)->nullable();
        });

        DB::table('users')->whereNotNull('verified_at')->whereNull('verification_type')->update(['verification_type' => 'creator']);

        Schema::table('user_settings', function (Blueprint $table) {
            // light (default) | dark | system
            $table->string('theme', 8)->default('light');
        });

        Schema::table('profiles', function (Blueprint $table) {
            // Premium customization. Kept when Premium ends (not applied) and applied again on renewal.
            $table->string('avatar_animated_path')->nullable();
            $table->string('banner_animated_path')->nullable();
            $table->unsignedTinyInteger('banner_focus')->nullable();
            $table->string('banner_preset', 24)->nullable();
            $table->string('accent_color', 24)->nullable();
            $table->string('profile_theme', 24)->nullable();
            $table->string('portfolio_layout', 16)->nullable();
        });

        Schema::create('project_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('Uploader');
            $table->string('type', 8)->comment('image | video');
            $table->string('disk', 32);
            $table->string('path');
            $table->string('thumbnail_path')->nullable();
            $table->string('mime', 100);
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('caption', 200)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'position']);
            $table->index(['project_id', 'type']);
        });

        Schema::create('verification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16)->comment('creator | organization');
            $table->string('status', 16)->default('pending')->comment('pending | approved | rejected | canceled');
            $table->string('display_name', 120);
            $table->string('category', 80);
            $table->text('reason');
            $table->json('links');
            $table->string('contact_email')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_requests');
        Schema::dropIfExists('project_media');

        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['avatar_animated_path', 'banner_animated_path', 'banner_focus', 'banner_preset', 'accent_color', 'profile_theme', 'portfolio_layout']);
        });

        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn('theme');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('verification_type');
        });
    }
};
