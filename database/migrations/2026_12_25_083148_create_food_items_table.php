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
        Schema::create('food_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();

            // Pemisah stok: Harian (daily) vs Tahan Lama (durable)
            $table->enum('item_type', ['daily', 'durable'])->default('daily');
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('weight_grams')->default(250);

            // Harga dalam Rupiah (bilangan bulat)
            $table->unsignedInteger('original_price');
            $table->unsignedInteger('floor_price')->default(0);
            $table->unsignedInteger('current_price');
            $table->boolean('is_donation')->default(false);

            // Jadwal self-pickup & batas auto-lock kedaluwarsa (WITA)
            $table->dateTime('pickup_start')->nullable();
            $table->dateTime('expires_at');
            $table->enum('status', ['available', 'sold_out', 'expired', 'hidden'])->default('available');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('food_items');
    }
};