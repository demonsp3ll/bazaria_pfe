<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('seller_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('seller_orders', 'order_id')) {
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete()->after('id');
            }
            if (!Schema::hasColumn('seller_orders', 'vendor_id')) {
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete()->after('order_id');
            }
            if (!Schema::hasColumn('seller_orders', 'seller_order_number')) {
                $table->string('seller_order_number')->after('vendor_id');
            }
            if (!Schema::hasColumn('seller_orders', 'subtotal')) {
                $table->decimal('subtotal', 12, 2)->default(0)->after('seller_order_number');
            } else {
                $table->decimal('subtotal', 12, 2)->default(0)->change();
            }
            if (!Schema::hasColumn('seller_orders', 'total_amount')) {
                $table->decimal('total_amount', 12, 2)->default(0)->after('subtotal');
            } else {
                $table->decimal('total_amount', 12, 2)->default(0)->change();
            }
            if (!Schema::hasColumn('seller_orders', 'status')) {
                $table->string('status')->default('pending')->after('total_amount');
            }

            $table->unique('seller_order_number', 'seller_orders_number_unique');
            $table->index(['order_id','vendor_id'], 'seller_orders_order_vendor_idx');
        });
    }

    public function down(): void {
        Schema::table('seller_orders', function (Blueprint $table) {
            $table->dropUnique('seller_orders_number_unique');
            $table->dropIndex('seller_orders_order_vendor_idx');
            if (Schema::hasColumn('seller_orders', 'order_id')) $table->dropConstrainedForeignId('order_id');
            if (Schema::hasColumn('seller_orders', 'vendor_id')) $table->dropConstrainedForeignId('vendor_id');
        });
    }
};
