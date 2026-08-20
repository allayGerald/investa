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
        Schema::table('transactions', function (Blueprint $table) {
            // Add transaction type (buy/sell)
            $table->enum('transaction_type', ['buy', 'sell', 'split'])->default('buy')->after('ticker_id');
            
            // Rename columns to be neutral (not buy-specific)
            $table->renameColumn('shares_bought', 'shares');
            $table->renameColumn('total_amount_paid', 'total_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Rename columns back to original names
            $table->renameColumn('shares', 'shares_bought');
            $table->renameColumn('total_amount', 'total_amount_paid');
            
            // Remove transaction type column
            $table->dropColumn('transaction_type');
        });
    }
};
