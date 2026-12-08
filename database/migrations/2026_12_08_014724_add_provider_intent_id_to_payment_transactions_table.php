<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PayMongo payment events (payment.paid / payment.failed / payment.refunded) carry the payment intent id,
 * not the checkout session id, so the intent id is stored to match them to a transaction. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->string('provider_intent_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropIndex(['provider_intent_id']);
            $table->dropColumn('provider_intent_id');
        });
    }
};
