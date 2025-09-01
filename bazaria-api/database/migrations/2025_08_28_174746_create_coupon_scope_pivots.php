<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {

        Schema::create('coupon_products', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('coupon_id');
            $t->unsignedBigInteger('product_id');
            $t->timestamps();

            $t->unique(['coupon_id','product_id']);
            $t->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
            $t->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });


        Schema::create('coupon_categories', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('coupon_id');
            $t->unsignedBigInteger('category_id');
            $t->timestamps();

            $t->unique(['coupon_id','category_id']);
            $t->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
            $t->foreign('category_id')->references('id')->on('categories')->cascadeOnDelete();
        });


        Schema::create('coupon_vendors', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('coupon_id');
            $t->unsignedBigInteger('vendor_id');
            $t->timestamps();

            $t->unique(['coupon_id','vendor_id']);
            $t->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
            $t->foreign('vendor_id')->references('id')->on('vendors')->cascadeOnDelete();
        });
    }
    public function down(): void {
        Schema::dropIfExists('coupon_vendors');
        Schema::dropIfExists('coupon_categories');
        Schema::dropIfExists('coupon_products');
    }
};
