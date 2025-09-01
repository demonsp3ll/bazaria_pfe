<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('coupon_redemptions', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('coupon_id');
            $t->unsignedBigInteger('order_id');
            $t->unsignedBigInteger('user_id');
            $t->string('code', 64);
            $t->decimal('discount_amount', 12, 2)->default(0);
            $t->char('currency', 3)->default('MAD');
            $t->json('breakdown')->nullable();
            $t->timestamps();

            $t->unique(['order_id','coupon_id']);
            $t->index(['user_id','coupon_id']);
            $t->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
            $t->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
    public function down(): void {
        Schema::dropIfExists('coupon_redemptions');
    }
};
