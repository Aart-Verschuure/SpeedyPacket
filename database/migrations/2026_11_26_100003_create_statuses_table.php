<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->enum('phase', [
                'Besteld (= betaald)',
                'Aangemeld bij verzender',
                'Inpakken door verzender',
                'Sorteren door verzender',
                'Verzending door koerier naar distributiecentrum',
                'Afgeleverd bij distributiecentrum',
                'Aangemeld bij distributiecentrum',
                'Sorteren in distributiecentrum',
                'Klaarzetten in distributiecentrum',
                'Meegegeven aan koerier naar lokaal verzamelpunt (provincie)',
                'Afgegeven bij lokaal verzamelpunt',
                'Sorteren bij verzamelpunt',
                'Klaarzetten bij verzamelpunt',
                'Onderweg met koerier naar klant',
                'Afgeleverd bij klant (of bij buren / ophaalpunt)',
            ])->default('Besteld (= betaald)');
            $table->string('color');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('statuses');
    }
};
