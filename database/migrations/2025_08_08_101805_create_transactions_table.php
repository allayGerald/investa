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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('ticker_id')->constrained()->onDelete('cascade');
            $table->date('transaction_date');
            $table->integer('shares_bought');
            $table->decimal('price_per_share', 10, 2);
            $table->decimal('total_amount_paid', 12, 2);
            $table->decimal('total_charges', 10, 2);
            $table->timestamps();
            
            // Index for user queries
            $table->index(['user_id', 'transaction_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
