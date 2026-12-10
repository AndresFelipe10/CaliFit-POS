<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'requiere_desechable')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('requiere_desechable')->nullable()->default(null)->after('activo');
            });
        }

        if (! Schema::hasColumn('sales', 'packaging_fee')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->decimal('packaging_fee', 12, 2)->default(0.00)->after('service_fee');
            });
        }

        if (! Schema::hasColumn('restaurant_orders', 'packaging_fee')) {
            Schema::table('restaurant_orders', function (Blueprint $table) {
                $table->decimal('packaging_fee', 12, 2)->default(0.00)->after('delivery_fee');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('restaurant_orders', 'packaging_fee')) {
            Schema::table('restaurant_orders', function (Blueprint $table) {
                $table->dropColumn('packaging_fee');
            });
        }
        if (Schema::hasColumn('sales', 'packaging_fee')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropColumn('packaging_fee');
            });
        }
        if (Schema::hasColumn('products', 'requiere_desechable')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('requiere_desechable');
            });
        }
    }
};
