<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            // One logged-in customer may keep only one review per product.
            // Existing display-only rows with a null user_id stay valid:
            // unique indexes allow multiple nulls in MySQL and SQLite.
            $table->unique(['product_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'user_id']);
        });
    }
};
