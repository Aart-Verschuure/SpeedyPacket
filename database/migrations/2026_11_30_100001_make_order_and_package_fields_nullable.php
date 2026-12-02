<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - orders.user_id mag leeg (ontvanger zonder account); dan staan e-mail
     *   en telefoon van de ontvanger bij de bestelling.
     * - Gewicht, afmetingen en prijs vult de verzender pas later in.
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
