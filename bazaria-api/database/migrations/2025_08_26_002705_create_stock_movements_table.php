<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();


            $t->foreignId('variant_id')->constrained('product_variants');
            $t->foreignId('product_id')->nullable()->constrained('products');
            $t->foreignId('vendor_id')->nullable()->constrained('vendors');


            $t->integer('delta');


            $t->integer('balance_after')->nullable();


            $t->foreignId('order_id')->nullable()->constrained('orders');
            $t->foreignId('seller_order_id')->nullable()->constrained('seller_orders');
            $t->foreignId('order_item_id')->nullable()->constrained('order_items');


            $t->string('action', 32);
            $t->string('reason', 255)->nullable();
            $t->foreignId('caused_by')->nullable()->constrained('users');

            $t->timestamps();

            $t->index(['variant_id','created_at']);
            $t->index(['action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
