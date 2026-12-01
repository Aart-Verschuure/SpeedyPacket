<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ophaalpunten komen voortaan uit OpenStreetMap. Daarvoor bewaren we het
     * OSM-nummer en de coördinaten. De verzonnen punten van de oude seeder
     * (zonder OSM-nummer) worden verwijderd.
     */
    public function up(): void
    {
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->string('osm_id')->nullable()->unique()->after('id');
            $table->decimal('latitude', 10, 7)->nullable()->after('city');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        DB::table('pickup_points')->whereNull('osm_id')->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->dropUnique(['osm_id']);
            $table->dropColumn(['osm_id', 'latitude', 'longitude']);
        });
    }
};
