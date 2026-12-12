<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (! Schema::hasColumn('sales', 'external_reference')) {
                $table->string('external_reference', 80)->nullable()->unique()->after('invoice_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'external_reference')) {
                $table->dropUnique(['external_reference']);
                $table->dropColumn('external_reference');
            }
        });
    }
};
