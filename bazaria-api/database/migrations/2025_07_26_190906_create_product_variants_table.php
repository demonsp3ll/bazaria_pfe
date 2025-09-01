<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();


            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();


            $table->string('name')->nullable();


            $table->string('sku')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('stock_quantity')->default(0);


            $table->json('attributes')->nullable();
            $table->char('attributes_hash', 32);


            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->default(0);


            $table->decimal('weight', 10, 3)->nullable();
            $table->json('dimensions')->nullable();

            $table->timestamps();
            $table->softDeletes();


            $table->index('product_id');
            $table->index('is_active');
            $table->index('price');
            $table->index('stock_quantity');


            $table->unique(['product_id', 'attributes_hash']);


            $table->unique(['product_id', 'sku']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
