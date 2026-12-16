<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('old_slugs', function (Blueprint $table) {
            $table->id();
            $table->morphs('sluggable');
            $table->string('slug');
            $table->timestamps();

            $table->unique(['sluggable_type', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('old_slugs');
    }
};
