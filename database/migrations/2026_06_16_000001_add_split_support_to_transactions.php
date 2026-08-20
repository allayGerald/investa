<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedSmallInteger('split_ratio_from')->nullable()->after('total_charges');
            $table->unsignedSmallInteger('split_ratio_to')->nullable()->after('split_ratio_from');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['split_ratio_from', 'split_ratio_to']);
        });
    }
};
