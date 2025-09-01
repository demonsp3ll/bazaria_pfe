<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');

            $table->string('payment_id')->unique();
            $table->enum('payment_method', ['stripe', 'paypal', 'bank_transfer', 'cash_on_delivery'])->default('bank_transfer');
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'refunded', 'cancelled'])->default('pending');

            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('MAD');

            $table->json('payment_details')->nullable();
            $table->string('transaction_id')->nullable();
            $table->timestamp('processed_at')->nullable();

            $table->timestamps();

            $table->index('order_id');
            $table->index('payment_id');
            $table->index('status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payments');
    }
};
