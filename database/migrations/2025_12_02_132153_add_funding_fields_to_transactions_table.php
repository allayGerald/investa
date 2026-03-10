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
            // Amount funded/remitted to broker for the order (may differ from transaction cost)
            $table->decimal('funded_amount', 12, 2)->nullable()->after('total_charges');
            
            // Payment references
            $table->string('control_number', 50)->nullable()->after('funded_amount');
            $table->string('bank_reference', 50)->nullable()->after('control_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['funded_amount', 'control_number', 'bank_reference']);
        });
    }
};
