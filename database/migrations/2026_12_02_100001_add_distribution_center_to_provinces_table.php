<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Een distributiecentrum kan nu meerdere provincies bedienen. Per provincie
     * staat welk centrum de pakketten daarheen verwerkt. Bestaande centra
     * houden hun eigen provincie.
     */
    public function up(): void
    {
        Schema::table('provinces', function (Blueprint $table) {
            $table->foreignId('distribution_center_id')->nullable()->after('name')
                ->constrained('distribution_centers')->nullOnDelete();
        });

        foreach (DB::table('distribution_centers')->get(['id', 'province_id']) as $center) {
            DB::table('provinces')->where('id', $center->province_id)->update(['distribution_center_id' => $center->id]);
        }
    }

    public function down(): void
    {
        Schema::table('provinces', function (Blueprint $table) {
            $table->dropConstrainedForeignId('distribution_center_id');
        });
    }
};
