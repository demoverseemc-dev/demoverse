<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Real view tracking for project and profile analytics (App\Services\ViewTracker).
 *
 * One row per visitor, subject and day; repeat views that day increment "hits". The visitor hash is a keyed
 * hash of the session (never an IP address), so visitors are counted without storing who they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 20)->comment('project | profile');
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('viewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->char('visitor_hash', 64);
            $table->date('viewed_on');
            $table->unsignedInteger('hits')->default(1);
            $table->timestamps();

            $table->unique(['subject_type', 'subject_id', 'visitor_hash', 'viewed_on'], 'page_views_unique_daily');
            $table->index(['owner_id', 'viewed_on']);
            $table->index(['subject_type', 'subject_id', 'viewed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
