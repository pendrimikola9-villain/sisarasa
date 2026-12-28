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
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();

            // Jenis: ulasan toko/makanan atau saran umum website
            $table->enum('type', ['ulasan', 'saran'])->default('ulasan');
            $table->string('reviewer_name', 100)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('comment');

            // Kontrol moderasi admin (sembunyikan jika tidak pantas)
            $table->boolean('is_visible')->default(true);
            $table->timestamps();

            // Mencegah satu transaksi completed diulas lebih dari sekali
            $table->unique('reservation_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};