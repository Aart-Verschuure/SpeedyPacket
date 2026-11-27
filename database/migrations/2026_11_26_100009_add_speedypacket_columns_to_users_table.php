<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Voegt de SpeedyPacket-velden toe aan de bestaande users-tabel.
     *
     * De users-tabel zelf (met email, password, enz.) wordt al gemaakt door
     * 0001_01_01_000000_create_users_table en de twee-factor-kolommen door
     * 2025_08_14_170933_add_two_factor_columns_to_users_table.
     *
     * De velden zijn nullable, zodat registreren via Fortify (alleen naam,
     * e-mail en wachtwoord) blijft werken.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('distribution_center_id')->nullable()->after('role_id')->constrained()->nullOnDelete();
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('first_name')->nullable()->after('username');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('street')->nullable()->after('last_name');
            $table->string('house_number')->nullable()->after('street');
            $table->string('postalcode')->nullable()->after('house_number');
            $table->string('city')->nullable()->after('postalcode');
            $table->string('phone_number')->nullable()->after('city');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropConstrainedForeignId('distribution_center_id');
            $table->dropColumn([
                'username',
                'first_name',
                'last_name',
                'street',
                'house_number',
                'postalcode',
                'city',
                'phone_number',
            ]);
        });
    }
};
