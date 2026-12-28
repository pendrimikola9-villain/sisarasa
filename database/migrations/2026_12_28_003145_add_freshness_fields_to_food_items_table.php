<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('food_items', function (Blueprint $table) {
            if (! Schema::hasColumn('food_items', 'freshness_checked_at')) {
                $table->timestamp('freshness_checked_at')->nullable();
            }

            if (! Schema::hasColumn('food_items', 'freshness_checklist')) {
                $table->json('freshness_checklist')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('food_items', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('food_items', 'freshness_checked_at')) {
                $columns[] = 'freshness_checked_at';
            }

            if (Schema::hasColumn('food_items', 'freshness_checklist')) {
                $columns[] = 'freshness_checklist';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};