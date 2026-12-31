<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('price_calculations', function (Blueprint $table) {
            // The booking made from the quote
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('price_calculations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('booking_id');
        });
    }
};
