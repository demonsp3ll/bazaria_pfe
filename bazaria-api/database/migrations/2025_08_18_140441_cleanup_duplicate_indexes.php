<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {

        if (self::indexExists('seller_orders', 'seller_orders_number_unique')) {
            Schema::table('seller_orders', function (Blueprint $table) {
                $table->dropUnique('seller_orders_number_unique');
            });
        }
        if (self::indexExists('seller_orders', 'seller_orders_order_id_vendor_id_index')) {
            Schema::table('seller_orders', function (Blueprint $table) {
                $table->dropIndex('seller_orders_order_id_vendor_id_index');
            });
        }


        if (self::indexExists('order_items', 'order_items_product_id_index')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropIndex('order_items_product_id_index');
            });
        }
    }

    public function down(): void
    {


        if (!self::indexExists('seller_orders', 'seller_orders_number_unique')) {
            Schema::table('seller_orders', function (Blueprint $table) {
                $table->unique('seller_order_number', 'seller_orders_number_unique');
            });
        }
        if (!self::indexExists('seller_orders', 'seller_orders_order_id_vendor_id_index')) {
            Schema::table('seller_orders', function (Blueprint $table) {
                $table->index(['order_id','vendor_id'], 'seller_orders_order_id_vendor_id_index');
            });
        }
        if (!self::indexExists('order_items', 'order_items_product_id_index')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->index('product_id', 'order_items_product_id_index');
            });
        }
    }

    private static function indexExists(string $table, string $name): bool
    {
        return collect(DB::select("SHOW INDEX FROM `$table`"))->pluck('Key_name')->contains($name);
    }
};
