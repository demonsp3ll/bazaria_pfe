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
        Schema::create('vendor_statements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_id');
            $table->datetime('period_start');
            $table->datetime('period_end');
            $table->string('currency', 3)->default('MAD');
            $table->decimal('gross_sales', 15, 2)->default(0);
            $table->decimal('refunds', 15, 2)->default(0);
            $table->decimal('net_sales', 15, 2)->default(0);
            $table->decimal('commission_rate', 5, 2)->default(10.0);
            $table->decimal('commission_amount', 15, 2)->default(0);
            $table->decimal('adjustments', 15, 2)->default(0);
            $table->decimal('payout_due', 15, 2)->default(0);
            $table->enum('status', ['open', 'closed', 'paid'])->default('open');
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();


            $table->index('vendor_id');
            $table->index(['period_start', 'period_end']);
            $table->index('status');


            $table->unique(['vendor_id', 'period_start', 'period_end']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_statements');
    }
};
