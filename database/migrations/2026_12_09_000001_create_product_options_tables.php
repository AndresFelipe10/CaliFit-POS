<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_option_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->boolean('requerido')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'orden']);
        });

        Schema::create('product_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('product_option_groups')->cascadeOnDelete();
            $table->string('nombre', 120);
            $table->decimal('precio_extra', 12, 2)->default(0.00);
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index(['group_id', 'activo', 'orden']);
        });

        Schema::create('product_option_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('option_id')->constrained('product_options')->cascadeOnDelete();
            $table->foreignId('ingrediente_id')->constrained('products')->restrictOnDelete();
            $table->decimal('cantidad_por_porcion', 12, 3);
            $table->string('unidad', 20)->default('GRAMO');
            $table->timestamps();

            $table->index('option_id');
        });

        Schema::create('sale_detail_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_detail_id')->constrained('sale_details')->cascadeOnDelete();
            $table->foreignId('option_id')->nullable()->constrained('product_options')->nullOnDelete();
            $table->string('group_name', 100);
            $table->string('option_name', 120);
            $table->decimal('extra_price', 12, 2)->default(0.00);
            $table->decimal('quantity', 12, 3)->default(1.000);
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->json('ingredients_snapshot_json')->nullable();
            $table->timestamps();

            $table->index('sale_detail_id');
        });

        Schema::create('restaurant_order_item_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('restaurant_order_items')->cascadeOnDelete();
            $table->foreignId('option_id')->nullable()->constrained('product_options')->nullOnDelete();
            $table->string('group_name', 100);
            $table->string('option_name', 120);
            $table->decimal('extra_price', 12, 2)->default(0.00);
            $table->decimal('quantity', 12, 3)->default(1.000);
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->timestamps();

            $table->index('order_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_order_item_options');
        Schema::dropIfExists('sale_detail_options');
        Schema::dropIfExists('product_option_ingredients');
        Schema::dropIfExists('product_options');
        Schema::dropIfExists('product_option_groups');
    }
};
