<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->integer('max_duration')->nullable()->after('duration');
        });

        // Up to the last day of the itinerary, optional days included (see Trip::recalculateDuration()). duration needs
        // no recalculation: the optional type comes with this migration, so no trip has optional days yet.
        DB::table('trips')->update([
            'max_duration' => DB::table('itineraries')
                ->selectRaw('MAX(COALESCE(day_to, day_from))')
                ->whereColumn('itineraries.trip_id', 'trips.id')
                ->whereNull('itineraries.deleted_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn('max_duration');
        });
    }
};
