<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fix the transaction_type CHECK constraint to include 'split'.
     *
     * SQLite does not enforce CHECK constraints strictly and does not support
     * ALTER TABLE to modify them. Recreating the table breaks foreign key
     * references from other tables (e.g. dividends). So for SQLite this is a
     * no-op — the column already accepts 'split' values.
     *
     * MySQL 8.0.16+: use ALTER TABLE MODIFY with an updated CHECK.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE transactions 
                MODIFY COLUMN transaction_type VARCHAR(255) 
                CHECK (transaction_type IN ('buy', 'sell', 'split')) 
                NOT NULL DEFAULT 'buy'
            ");
        }
        // SQLite: no-op — CHECK constraints are not enforced on existing columns
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE transactions 
                MODIFY COLUMN transaction_type VARCHAR(255) 
                CHECK (transaction_type IN ('buy', 'sell')) 
                NOT NULL DEFAULT 'buy'
            ");
        }
    }
};
