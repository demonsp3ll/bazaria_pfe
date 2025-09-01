<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('coupons', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('code', 64)->unique();
            $t->enum('type', ['percent','fixed']);
            $t->decimal('value', 10, 2);
            $t->char('currency', 3)->nullable();
            $t->enum('applies_to', ['order','product','category','vendor'])->default('order');
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('usage_limit_per_user')->nullable();
            $t->decimal('min_order_amount', 12, 2)->nullable();
            $t->decimal('max_discount_amount', 12, 2)->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->enum('status', ['active','inactive','scheduled','expired'])->default('active');
            $t->json('constraints')->nullable();
            $t->json('metadata')->nullable();

            $t->timestamps();

            $t->index(['status', 'starts_at', 'ends_at']);
            $t->index('created_at');
        });
    }
    public function down(): void {
        Schema::dropIfExists('coupons');
    }
};
