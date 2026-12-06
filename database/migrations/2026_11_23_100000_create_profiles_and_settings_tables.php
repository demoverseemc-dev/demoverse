<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('creative_role', 32)->default('other');
            $table->string('headline', 120)->nullable();
            $table->text('bio')->nullable();
            $table->text('about')->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('location', 80)->nullable();
            $table->string('website_url')->nullable();
            $table->json('social_links')->nullable();
            $table->string('public_email')->nullable();
            $table->boolean('show_email')->default(false);
            $table->string('commission_status', 16)->default('closed');
            $table->string('collaboration_status', 16)->default('open');
            $table->boolean('is_public')->default(true);
            $table->timestamps();

            $table->index(['is_public', 'creative_role']);
            $table->index('commission_status');
        });

        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('email_notifications')->default(true);
            $table->boolean('notify_followers')->default(true);
            $table->boolean('notify_collaboration')->default(true);
            $table->boolean('notify_commissions')->default(true);
            $table->boolean('notify_messages')->default(true);
            $table->boolean('allow_messages_from_anyone')->default(true);
            $table->boolean('show_activity')->default(true);
            $table->boolean('sidebar_collapsed')->default(false);
            $table->boolean('reduce_motion')->default(false);
            $table->timestamps();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40)->unique();
            $table->string('slug', 48)->unique();
            $table->timestamps();
        });

        Schema::create('skill_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'skill_id']);
            $table->index('skill_id');
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->string('icon', 40)->default('sparkles');
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('follows', function (Blueprint $table) {
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('following_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['follower_id', 'following_id']);
            $table->index('following_id');
        });

        Schema::create('uploads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('disk', 20)->default('public');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime', 60);
            $table->unsignedInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->timestamp('attached_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'kind']);
            $table->index(['attached_at', 'created_at']);
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('email');
            $table->string('topic', 40);
            $table->text('message');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('uploads');
        Schema::dropIfExists('follows');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('skill_user');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('user_settings');
        Schema::dropIfExists('profiles');
    }
};
