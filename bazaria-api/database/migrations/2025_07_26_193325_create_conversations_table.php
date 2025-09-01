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
    Schema::create('conversations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
        $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
        $table->foreignId('product_id')->constrained()->onDelete('cascade');

        $table->string('subject')->nullable();
        $table->enum('status', ['open', 'closed'])->default('open');
        $table->timestamp('last_message_at')->nullable();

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
        Schema::dropIfExists('conversations');
    }
};
