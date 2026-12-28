<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every received webhook. Duplicate deliveries are kept as their own rows with
     * status skipped_duplicate, so dedupe_key (shop + event ID) is set only on the first
     * delivery: MySQL allows many NULLs in a unique index, but only one matching key.
     *
     * dedupe_key uses X-Shopify-Webhook-Id, which Shopify keeps the same across retries of one delivery.
     * event_id (X-Shopify-Event-Id) only links deliveries of one store action to several subscriptions.
     */
    public function up(): void
    {
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('users')->cascadeOnDelete();
            $table->string('topic', 100);
            $table->string('event_id');
            $table->string('webhook_id')->nullable();
            $table->string('dedupe_key')->nullable()->unique();
            $table->timestamp('triggered_at')->nullable();
            $table->longText('payload');
            $table->string('status', 30);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->json('result')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'topic', 'status']);
            $table->index(['shop_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
