<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messaging 2.0: group conversations, participant roles/membership, image attachments and reactions.
 *
 * Strictly additive. Existing tables only receive new nullable/defaulted columns and plain indexes
 * ("alter table … add column" / "create index"), never a column change or a new foreign key: on SQLite
 * those rebuild the whole table, and a rebuild inside the migration transaction would cascade-delete
 * existing messages. Existing rows become direct conversations with ordinary members.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('type', 16)->default('direct')->index()->comment('direct | group');
            $table->string('name', 80)->nullable();
            $table->string('description', 500)->nullable();
            $table->string('avatar_path')->nullable()->comment('Private disk path; served through an authorized route');
            $table->unsignedBigInteger('owner_id')->nullable()->index();
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('conversations', function (Blueprint $table) {
                $table->foreign('owner_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        Schema::table('conversation_participants', function (Blueprint $table) {
            $table->string('role', 16)->default('member')->comment('owner | admin | member');
            $table->timestamp('joined_at')->nullable()->comment('Group members only see messages from this moment on');
            $table->timestamp('left_at')->nullable()->comment('Set when a member leaves or is removed; access ends');
            $table->index(['user_id', 'left_at']);
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->string('kind', 16)->default('text')->comment('text | system (group membership events)');
        });

        Schema::create('message_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 32);
            $table->string('storage_path');
            $table->string('mime_type', 64);
            $table->unsignedInteger('file_size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('original_filename', 180);
            $table->timestamps();

            $table->index('message_id');
        });

        Schema::create('message_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('emoji', 32);
            $table->timestamps();

            $table->unique(['message_id', 'user_id', 'emoji']);
            $table->index(['message_id', 'emoji']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_reactions');
        Schema::dropIfExists('message_attachments');

        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('kind');
        });

        Schema::table('conversation_participants', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'left_at']);
            $table->dropColumn(['role', 'joined_at', 'left_at']);
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('conversations', function (Blueprint $table) {
                $table->dropForeign(['owner_id']);
            });
        }

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropIndex(['owner_id']);
            $table->dropColumn(['type', 'name', 'description', 'avatar_path', 'owner_id']);
        });
    }
};
