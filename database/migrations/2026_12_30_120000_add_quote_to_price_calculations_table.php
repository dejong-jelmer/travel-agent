<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What the quote tells the customer besides the price; empty until a quote is made
        Schema::table('price_calculations', function (Blueprint $table) {
            // Only without a request, which holds the name otherwise. Cleared after the same retention period
            $table->string('customer_name')->nullable();
            $table->string('trip_name')->nullable();
            $table->date('departure_date')->nullable();
            $table->date('return_date')->nullable();
            // One item per line
            $table->text('inclusions')->nullable();
            $table->date('valid_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('price_calculations', function (Blueprint $table) {
            $table->dropColumn(['customer_name', 'trip_name', 'departure_date', 'return_date', 'inclusions', 'valid_until']);
        });
    }
};
