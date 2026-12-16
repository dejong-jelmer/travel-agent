<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->json('practical_facts')->nullable()->after('travel_info');
            $table->string('page_url')->nullable()->after('practical_facts');
            $table->boolean('page_published')->default(false)->after('page_url');
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->dropColumn(['practical_facts', 'page_url', 'page_published']);
        });
    }
};
