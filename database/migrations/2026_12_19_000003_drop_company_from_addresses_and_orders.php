<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('addresses', 'company')) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->dropColumn('company');
            });
        }

        if (Schema::hasColumn('orders', 'company')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('company');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('addresses', 'company')) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->string('company')->nullable()->after('phone');
            });
        }

        if (! Schema::hasColumn('orders', 'company')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('company')->nullable()->after('phone');
            });
        }
    }
};
