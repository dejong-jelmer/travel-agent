<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_calculations', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('trip_id')->nullable()->constrained()->nullOnDelete();
            // The customer's details stay with the request, which is deleted after its retention period
            $table->foreignId('trip_request_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('adults');
            $table->unsignedSmallInteger('children');
            // Amounts in cents, here and below, as on a booking
            $table->json('cost_items');
            $table->unsignedSmallInteger('margin_basis_points');
            $table->unsignedInteger('margin_amount')->nullable();
            $table->unsignedInteger('fee_per_person')->nullable();
            $table->json('fees_and_funds');
            $table->unsignedInteger('calculated_price');
            $table->unsignedInteger('final_price')->nullable();
            $table->decimal('eu_percentage', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_calculations');
    }
};
