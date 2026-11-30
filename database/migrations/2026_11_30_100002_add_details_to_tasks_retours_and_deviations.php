<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Een taak van de coördinator voor een magazijnmedewerker.
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('description')->after('employee_id');
            $table->dateTime('completed_at')->nullable()->after('description');
        });

        // Het verloop van een retour: ontvangen in het DC, terug naar de verzender, gefactureerd.
        Schema::table('retours', function (Blueprint $table) {
            $table->dateTime('received_at')->nullable()->after('is_paid');
            $table->dateTime('returned_at')->nullable()->after('received_at');
            $table->dateTime('invoiced_at')->nullable()->after('returned_at');
        });

        // Meer soorten afwijkingen dan de oude enum toeliet (zie deviation::TYPES).
        Schema::table('deviations', function (Blueprint $table) {
            $table->string('type', 30)->change();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['description', 'completed_at']);
        });

        Schema::table('retours', function (Blueprint $table) {
            $table->dropColumn(['received_at', 'returned_at', 'invoiced_at']);
        });
    }
};
