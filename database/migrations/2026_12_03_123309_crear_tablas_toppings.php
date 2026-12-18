<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_toppings')) {
            Schema::create('product_toppings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->string('name', 80);
                $table->unsignedInteger('price')->default(0);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('order_item_toppings')) {
            Schema::create('order_item_toppings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_topping_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name', 80);
                $table->unsignedInteger('price');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_toppings');
        Schema::dropIfExists('product_toppings');
    }
};
