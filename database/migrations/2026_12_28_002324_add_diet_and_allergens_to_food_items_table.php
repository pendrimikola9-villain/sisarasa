<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('food_items', function (Blueprint $table) {
            if (! Schema::hasColumn('food_items', 'diet_tags')) {
                $table->json('diet_tags')->nullable();
            }
            if (! Schema::hasColumn('food_items', 'allergens')) {
                $table->json('allergens')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('food_items', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('food_items', 'diet_tags') ? 'diet_tags' : null,
                Schema::hasColumn('food_items', 'allergens') ? 'allergens' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};