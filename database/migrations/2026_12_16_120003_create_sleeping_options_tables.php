<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Shared by every night train trip, so the texts are maintained once
        Schema::create('sleeping_options', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('space');
            $table->string('lockable');
            $table->string('washing');
            $table->string('bed');
            $table->string('breakfast');
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('sleeping_option_trip', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sleeping_option_id')->constrained('sleeping_options')->cascadeOnDelete();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->integer('order')->default(0);
            $table->unique(['trip_id', 'sleeping_option_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sleeping_option_trip');
        Schema::dropIfExists('sleeping_options');
    }
};
