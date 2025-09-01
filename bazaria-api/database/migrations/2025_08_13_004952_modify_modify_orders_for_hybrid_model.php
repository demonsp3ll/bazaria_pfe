<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'order_number')) {
                $table->string('order_number')->unique()->after('id');
            }
            foreach (['subtotal','tax_amount','shipping_amount','discount_amount','total_amount'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->decimal($col, 12, 2)->default(0)->change();
                } else {
                    $table->decimal($col, 12, 2)->default(0);
                }
            }
            if (!Schema::hasColumn('orders', 'currency')) {
                $table->string('currency', 3)->default('MAD')->after('total_amount');
            }
            if (!Schema::hasColumn('orders', 'billing_address')) {
                $table->json('billing_address')->nullable()->after('currency');
            }
            if (!Schema::hasColumn('orders', 'shipping_address')) {
                $table->json('shipping_address')->nullable()->after('billing_address');
            }
            if (!Schema::hasColumn('orders', 'notes')) {
                $table->text('notes')->nullable()->after('shipping_address');
            }
            if (!Schema::hasColumn('orders', 'status')) {
                $table->string('status')->default('pending')->after('notes');
            }
        });
    }

    public function down(): void {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'order_number')) {
                $table->dropUnique(['order_number']);
            }


        });
    }
};
