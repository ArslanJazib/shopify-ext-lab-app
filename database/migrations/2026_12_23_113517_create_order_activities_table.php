<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per order, from order webhooks. Deliberately no personal data.
     * order_updated_at is compared with each payload's updated_at to skip stale updates.
     */
    public function up(): void
    {
        Schema::create('order_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('order_id');
            $table->string('name', 50);
            $table->decimal('total_price', 12, 2);
            $table->string('currency', 3);
            $table->string('financial_status', 50)->nullable();
            $table->string('fulfillment_status', 50)->nullable();
            $table->timestamp('order_created_at');
            $table->timestamp('order_updated_at');
            $table->timestamps();

            $table->unique(['shop_id', 'order_id']);
            $table->index(['shop_id', 'order_created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_activities');
    }
};
