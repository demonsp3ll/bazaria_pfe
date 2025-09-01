<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('return_recommendations', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('order_id');
            $t->unsignedBigInteger('order_item_id')->index();
            $t->unsignedBigInteger('vendor_id')->index();
            $t->decimal('amount', 12, 2);
            $t->string('currency', 3)->default('MAD');
            $t->enum('status', ['pending','approved','denied'])->default('pending');
            $t->timestamps();

            $t->unique(['order_item_id', 'vendor_id'], 'uniq_item_vendor');
        });
    }
    public function down(): void {
        Schema::dropIfExists('return_recommendations');
    }
};
