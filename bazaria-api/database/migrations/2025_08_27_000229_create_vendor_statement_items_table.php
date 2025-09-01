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
        Schema::create('vendor_statement_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('statement_id');
            $table->unsignedBigInteger('vendor_id');
            $table->enum('type', ['sale', 'refund', 'adjustment']);
            $table->unsignedBigInteger('seller_order_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('order_item_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('MAD');
            $table->timestamp('occurred_at');
            $table->json('meta')->nullable();
            $table->timestamps();


            $table->index('statement_id');
            $table->index('vendor_id');
            $table->index('type');
            $table->index('seller_order_id');
            $table->index('order_id');
            $table->index('order_item_id');
            $table->index('occurred_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_statement_items');
    }
};
