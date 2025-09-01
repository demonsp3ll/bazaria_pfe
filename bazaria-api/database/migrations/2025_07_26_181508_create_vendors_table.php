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
    Schema::create('vendors', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->string('shop_name')->unique();
        $table->string('shop_slug')->unique();
        $table->text('shop_description')->nullable();
        $table->string('shop_logo')->nullable();
        $table->string('shop_banner')->nullable();
        $table->string('business_email');
        $table->string('business_phone');
        $table->text('business_address')->nullable();
        $table->string('tax_id')->nullable();
        $table->enum('status', ['pending', 'approved', 'suspended', 'rejected'])->default('pending');
        $table->decimal('commission_rate', 5, 2)->default(10.00);
        $table->timestamp('approved_at')->nullable();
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
        Schema::dropIfExists('vendors');
    }
};
