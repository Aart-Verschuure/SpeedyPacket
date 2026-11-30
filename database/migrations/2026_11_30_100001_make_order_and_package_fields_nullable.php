<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - Een bestelling kan door een ontvanger met account geplaatst worden,
     *   maar een verzender kan ook een pakket aanmelden voor iemand zonder
     *   account. Daarom mag orders.user_id leeg zijn en bewaren we het
     *   e-mailadres en telefoonnummer van de ontvanger bij de bestelling.
     * - Bij een bestelling door de ontvanger zijn gewicht, afmetingen en prijs
     *   nog niet bekend: die vult de verzender in bij het aanmelden.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('receiver_email')->nullable()->after('receiver_name');
            $table->string('receiver_phone')->nullable()->after('receiver_email');
            $table->string('description')->nullable()->after('receiver_phone');
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->decimal('weight_kg', 8, 2)->nullable()->change();
            $table->smallInteger('length_cm')->nullable()->change();
            $table->smallInteger('width_cm')->nullable()->change();
            $table->smallInteger('height_cm')->nullable()->change();
            $table->decimal('price', 8, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['receiver_email', 'receiver_phone', 'description']);
        });
    }
};
