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
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();

            // Kode ambil unik untuk verifikasi self-pickup (contoh: SR-4821)
            $table->string('pickup_code', 20)->unique();
            $table->unsignedInteger('quantity')->default(1);

            // Snapshot harga & berat saat transaksi diklaim
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('total_price');
            $table->unsignedInteger('original_total_price')->default(0);
            $table->unsignedInteger('saved_weight_grams')->default(0);

            // Status alur self-pickup
            $table->enum('status', ['pending', 'completed', 'cancelled', 'expired'])->default('pending');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('picked_up_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};