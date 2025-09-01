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
        Schema::create('vendor_payouts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_id');
            $table->unsignedBigInteger('statement_id');
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('MAD');
            $table->enum('status', ['pending', 'processing', 'paid', 'failed', 'canceled'])->default('pending');
            $table->string('method')->nullable();
            $table->string('reference')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();


            $table->index('vendor_id');
            $table->index('statement_id');
            $table->index('status');
            $table->index('requested_at');
            $table->index('scheduled_at');


            $table->unique(['vendor_id', 'statement_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_payouts');
    }
};
