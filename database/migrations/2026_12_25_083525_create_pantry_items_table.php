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
        Schema::create('pantry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();

            $table->string('name');
            $table->string('category', 50)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('unit', 30)->default('porsi');

            // Tanggal perkiraan habis agar mudah diurutkan dari yang paling cepat basi
            $table->date('expires_at');
            $table->enum('status', ['stored', 'used', 'discarded'])->default('stored');
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pantry_items');
    }
};