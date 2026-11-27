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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->dateTime('order_date');
            $table->boolean('is_paid')->default(false);
            $table->string('delivery_street');
            $table->string('delivery_house_number');
            $table->string('delivery_city');
            $table->string('delivery_postal_code');
            $table->date('desired_delivery_date');
            $table->enum('time_slot', ['morning', 'afternoon', 'evening']);
            $table->string('status');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
