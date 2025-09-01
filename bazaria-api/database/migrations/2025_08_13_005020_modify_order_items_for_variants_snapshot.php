<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'variant_id')) {
                $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete()->after('product_id');
            }
            if (!Schema::hasColumn('order_items', 'vendor_id')) {
                $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete()->after('variant_id');
            }
            if (!Schema::hasColumn('order_items', 'product_sku')) {
                $table->string('product_sku')->nullable()->after('product_name');
            }
            if (!Schema::hasColumn('order_items', 'variant_sku')) {
                $table->string('variant_sku')->nullable()->after('product_sku');
            }
            if (!Schema::hasColumn('order_items', 'product_attributes')) {
                $table->json('product_attributes')->nullable()->after('variant_sku');
            }
            if (Schema::hasColumn('order_items', 'unit_price')) {
                $table->decimal('unit_price', 12, 2)->default(0)->change();
            } else {
                $table->decimal('unit_price', 12, 2)->default(0);
            }
            if (Schema::hasColumn('order_items', 'total_price')) {
                $table->decimal('total_price', 12, 2)->default(0)->change();
            } else {
                $table->decimal('total_price', 12, 2)->default(0);
            }


            $table->index('product_id', 'oi_product_id_idx');
            $table->index('variant_id', 'oi_variant_id_idx');
            $table->index('vendor_id', 'oi_vendor_id_idx');
        });
    }

    public function down(): void {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('oi_product_id_idx');
            $table->dropIndex('oi_variant_id_idx');
            $table->dropIndex('oi_vendor_id_idx');
            if (Schema::hasColumn('order_items', 'variant_id')) $table->dropConstrainedForeignId('variant_id');
            if (Schema::hasColumn('order_items', 'vendor_id')) $table->dropConstrainedForeignId('vendor_id');

        });
    }
};
