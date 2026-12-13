<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'deleted_at')) {
            Schema::table('products', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (! Schema::hasColumn('product_option_groups', 'replaces_group_id')) {
            Schema::table('product_option_groups', function (Blueprint $table) {
                $table->foreignId('replaces_group_id')
                    ->nullable()
                    ->after('requerido')
                    ->constrained('product_option_groups')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('product_option_groups', 'replaces_group_id')) {
            Schema::table('product_option_groups', function (Blueprint $table) {
                $table->dropConstrainedForeignId('replaces_group_id');
            });
        }

        if (Schema::hasColumn('products', 'deleted_at')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
