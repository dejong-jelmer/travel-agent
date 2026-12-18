<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            // Off for every existing trip: the block only shows once it has points
            $table->boolean('show_fit_points')->default(false)->after('highlights');
            // Null uses the default closing line (trip_show.fit.closing_line_default in the JSON translations)
            $table->string('fit_closing_line')->nullable()->after('show_fit_points');
        });
    }

    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn(['show_fit_points', 'fit_closing_line']);
        });
    }
};
