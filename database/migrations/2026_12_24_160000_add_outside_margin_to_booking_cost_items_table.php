<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_cost_items', function (Blueprint $table) {
            // Charged on at cost: no margin percentage is made on it
            $table->boolean('outside_margin')->default(false)->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('booking_cost_items', function (Blueprint $table) {
            $table->dropColumn('outside_margin');
        });
    }
};
