<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The local MySQL server created the tables as MyISAM, which ignores transactions and row locks.
     * Does nothing where the tables are already InnoDB, or on another database (the tests use SQLite).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (Schema::getTables(DB::getDatabaseName()) as $table) {
            if ($table['engine'] === 'MyISAM') {
                DB::statement('ALTER TABLE '.DB::getQueryGrammar()->wrapTable($table['name']).' ENGINE = InnoDB');
            }
        }
    }

    /**
     * Not reversed: nothing in the app needs MyISAM.
     */
    public function down(): void {}
};
