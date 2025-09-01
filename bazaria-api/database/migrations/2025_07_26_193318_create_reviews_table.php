<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
public function up()
{
    Schema::create('reviews', function (Blueprint $table) {
        $table->id();
        $table->foreignId('product_id')->constrained()->onDelete('cascade');
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->foreignId('order_item_id')->constrained()->onDelete('cascade');

        $table->unsignedTinyInteger('rating');
        $table->string('title')->nullable();
        $table->text('comment')->nullable();
        $table->json('images')->nullable();
        $table->boolean('is_verified_purchase')->default(true);
        $table->enum('status', ['pending', 'approved', 'rejected'])->default('approved');
        $table->unsignedInteger('helpful_count')->default(0);

        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('reviews');
    }
};
