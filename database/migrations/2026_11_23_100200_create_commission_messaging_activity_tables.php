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
        Schema::create('commission_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 120);
            $table->string('slug', 140)->unique();
            $table->text('description');
            $table->string('sample_image_path')->nullable();
            $table->unsignedInteger('price_min_cents');
            $table->unsignedInteger('price_max_cents')->nullable();
            $table->string('currency', 3)->default('USD');
            $table->unsignedSmallInteger('delivery_days')->default(14);
            $table->string('status', 16)->default('open');
            $table->timestamps();

            $table->index(['status', 'category_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('commission_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commission_offering_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('artist_id')->constrained('users')->cascadeOnDelete();
            $table->text('brief');
            $table->unsignedInteger('budget_cents')->nullable();
            $table->date('deadline')->nullable();
            $table->json('options')->nullable();
            $table->string('status', 16)->default('pending');
            $table->text('artist_note')->nullable();
            $table->unsignedTinyInteger('client_rating')->nullable()->comment('1-5, private experience feedback');
            $table->text('client_feedback')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();

            $table->index(['artist_id', 'status']);
            $table->index(['client_id', 'status']);
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('direct_key', 64)->unique()->comment('"{lowId}:{highId}" for 1:1 conversations');
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('conversation_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['conversation_id', 'id']);
        });

        Schema::create('activity_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->nullableMorphs('subject');
            $table->json('data')->nullable();
            $table->boolean('is_public')->default(true);
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_events');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_participants');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('commission_requests');
        Schema::dropIfExists('commission_offerings');
    }
};
