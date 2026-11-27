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
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('status_id')->constrained('statuses')->onDelete('cascade');
            $table->foreignId('province_id')->constrained('provinces')->onDelete('cascade');
            $table->foreignId('storage_id')->nullable()->constrained('storage_locations')->onDelete('set null');
            $table->foreignId('trip_id')->nullable()->constrained('trips')->onDelete('set null');
            $table->string('package_number')->unique();
            $table->string('tracking_code')->unique();
            $table->decimal('weight_kg', 8, 2);
            $table->smallInteger('length_cm');
            $table->smallInteger('width_cm');
            $table->smallInteger('height_cm');
            $table->decimal('price', 8, 2);
            $table->date('expected_delivery_date')->nullable();
            $table->enum('delivered_to', ['receiver', 'neighbor', 'returned', 'broken', 'package_pickup'])->nullable();
            $table->string('delivered_note')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('invoiced_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
