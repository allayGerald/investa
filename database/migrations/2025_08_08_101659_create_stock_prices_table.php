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
        Schema::create('stock_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticker_id')->constrained()->onDelete('cascade');
            $table->decimal('closing_price', 10, 2); // Current price in TZS
            $table->date('price_date'); // Date of the price
            $table->timestamps();
            
            // Index for fast lookups
            $table->index(['ticker_id', 'price_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_prices');
    }
};
