<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-day derived condition snapshot for a ticker.
     *
     * This is the foundation for future "what historically happened under
     * similar conditions" analysis: the state (condition_tags) is recorded as
     * it was known that day, and forward-return columns are backfilled once the
     * future arrives - so outcome studies become a plain query with no
     * reprocessing. Everything here is derivable/rebuildable from
     * ticker_daily_prices, so the builder is safe to re-run.
     */
    public function up(): void
    {
        Schema::create('ticker_daily_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticker_id')->constrained()->cascadeOnDelete();
            $table->date('trading_date');

            $table->decimal('price', 12, 2)->nullable();

            // Derived metric snapshot
            $table->decimal('ma_short', 12, 2)->nullable();
            $table->decimal('ma_long', 12, 2)->nullable();
            $table->decimal('rvol', 8, 2)->nullable();
            $table->decimal('volatility_pct', 6, 2)->nullable();
            $table->decimal('nearest_support', 12, 2)->nullable();
            $table->decimal('nearest_resistance', 12, 2)->nullable();

            // Labelled states
            $table->string('trend_state')->nullable();
            $table->string('momentum_state')->nullable();
            $table->string('order_state')->nullable();
            $table->boolean('order_confirmed')->default(false);

            // Searchable condition state as known that day.
            $table->json('condition_tags')->nullable();

            $table->unsignedSmallInteger('obs_count')->default(0);

            // Forward outcomes (backfilled once the future day exists).
            $table->decimal('fwd_return_1d', 8, 2)->nullable();
            $table->decimal('fwd_return_5d', 8, 2)->nullable();
            $table->decimal('fwd_return_20d', 8, 2)->nullable();

            $table->timestamps();

            $table->unique(['ticker_id', 'trading_date']);
            $table->index('trading_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticker_daily_signals');
    }
};
