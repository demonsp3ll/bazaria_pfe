<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
   public function up(): void
{
    $has = fn(string $name) =>
        collect(DB::select("SHOW INDEX FROM `orders`"))->pluck('Key_name')->contains($name);

    Schema::table('orders', function (Blueprint $table) use ($has) {
        if ($has('orders_order_number_index')) {
            $table->dropIndex('orders_order_number_index');
        }
        if ($has('orders_status_idx')) {
            $table->dropIndex('orders_status_idx');
        }
    });
}


    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index('order_number', 'orders_order_number_index');
            $table->index('status', 'orders_status_idx');
        });
    }
};
