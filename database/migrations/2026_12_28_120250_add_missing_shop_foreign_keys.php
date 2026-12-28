<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = ['exports', 'webhook_events', 'order_activities'];

    /**
     * MyISAM ignored the shop_id foreign keys declared when these tables were created, and
     * converting to InnoDB does not bring them back. Skips any table that already has its key.
     */
    public function up(): void
    {
        foreach (self::TABLES as $name) {
            $hasKey = collect(Schema::getForeignKeys($name))
                ->contains(fn (array $key): bool => $key['columns'] === ['shop_id']);

            if (! $hasKey) {
                Schema::table($name, function (Blueprint $table): void {
                    $table->foreign('shop_id')->references('id')->on('users')->cascadeOnDelete();
                });
            }
        }
    }

    /**
     * Not reversed: the keys belong to the migrations that create the tables.
     */
    public function down(): void {}
};
