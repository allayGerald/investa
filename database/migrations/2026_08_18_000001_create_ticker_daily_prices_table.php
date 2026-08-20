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
        Schema::create('ticker_daily_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticker_id')->constrained()->cascadeOnDelete();
            $table->date('trading_date');

            // Prices (TZS) - precise decimals rather than floats
            $table->decimal('opening_price', 12, 2)->nullable();
            $table->decimal('previous_close', 12, 2)->nullable();
            $table->decimal('closing_price', 12, 2)->nullable();
            $table->decimal('high', 12, 2)->nullable();
            $table->decimal('low', 12, 2)->nullable();

            // Value fields - large magnitudes (turnover, market cap in TZS)
            $table->decimal('turnover', 20, 2)->nullable();
            $table->decimal('market_cap', 20, 2)->nullable();

            // Activity/order-book counts
            $table->unsignedBigInteger('deals')->nullable();
            // Total volume as reported in the equity table.
            $table->unsignedBigInteger('volume')->nullable();
            // Volume traded on the normal (open) board only.
            $table->unsignedBigInteger('normal_board_volume')->nullable();
            // Volume from pre-arranged block trades only.
            $table->unsignedBigInteger('block_trade_volume')->nullable();
            $table->unsignedBigInteger('outstanding_bids')->nullable();
            $table->unsignedBigInteger('outstanding_offers')->nullable();

            $table->timestamps();

            $table->unique(['ticker_id', 'trading_date']);
            $table->index('trading_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticker_daily_prices');
    }
};
