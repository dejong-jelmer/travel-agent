<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            // The h2 of the "over deze reis" section; null shows the section without one
            $table->string('about_title')->nullable()->after('practical_info');
            // Null uses the default of config/trip-about.php
            $table->string('timetable_disclaimer')->nullable()->after('about_title');
            // What differs on this route from the shared notes of the sleeping options
            $table->string('route_exceptions', 500)->nullable()->after('timetable_disclaimer');
        });
    }

    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn(['about_title', 'timetable_disclaimer', 'route_exceptions']);
        });
    }
};
