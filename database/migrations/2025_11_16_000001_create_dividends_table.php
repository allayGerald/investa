<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dividends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('ticker_id')->constrained()->onDelete('cascade');
            
            $table->date('ex_dividend_date');
            $table->date('record_date')->nullable();
            $table->date('payment_date')->nullable();
            $table->decimal('amount_per_share', 10, 4);
            $table->integer('shares_held');
            $table->decimal('total_amount', 12, 2);
            
            $table->enum('dividend_type', ['regular', 'special', 'stock', 'return_of_capital'])
                  ->default('regular');
            
            $table->decimal('tax_withheld', 10, 2)->nullable();
            $table->decimal('net_amount', 12, 2)->nullable();
            
            // Yield calculation fields (stored at save time for performance)
            $table->decimal('wap_at_ex_date', 12, 4)->nullable();
            $table->decimal('yield_on_cost_gross', 8, 4)->nullable();
            $table->decimal('yield_on_cost_net', 8, 4)->nullable();
            
            $table->text('notes')->nullable();
            $table->boolean('is_reinvested')->default(false);
            $table->foreignId('reinvestment_transaction_id')->nullable()
                  ->constrained('transactions')->onDelete('set null');
            
            $table->timestamps();
            
            $table->index(['user_id', 'ex_dividend_date']);
            $table->index(['user_id', 'ticker_id']);
            $table->index(['ticker_id', 'ex_dividend_date']);
            $table->index(['payment_date']);
            $table->unique(['user_id', 'ticker_id', 'ex_dividend_date'], 'unique_user_ticker_dividend');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dividends');
    }
};
