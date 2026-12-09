<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('restaurant_orders', 'external_reference')) {
            Schema::table('restaurant_orders', function (Blueprint $table) {
                $table->string('external_reference', 80)->nullable()->unique()->after('order_number');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('restaurant_orders', 'external_reference')) {
            Schema::table('restaurant_orders', function (Blueprint $table) {
                $table->dropUnique(['external_reference']);
                $table->dropColumn('external_reference');
            });
        }
    }
};
