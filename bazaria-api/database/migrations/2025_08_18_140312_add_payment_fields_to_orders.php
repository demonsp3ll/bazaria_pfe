<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status', 32)->default('unpaid')->after('status');
            }
            if (!Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('payment_status');
            }
        });


        DB::table('orders')->where('status', 'paid')->update(['payment_status' => 'paid']);


        Schema::table('orders', function (Blueprint $table) {
            if (!self::indexExists('orders', 'orders_payment_status_idx')) {
                $table->index('payment_status', 'orders_payment_status_idx');
            }
            if (!self::indexExists('orders', 'orders_paid_at_idx')) {
                $table->index('paid_at', 'orders_paid_at_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (self::indexExists('orders', 'orders_payment_status_idx')) {
                $table->dropIndex('orders_payment_status_idx');
            }
            if (self::indexExists('orders', 'orders_paid_at_idx')) {
                $table->dropIndex('orders_paid_at_idx');
            }
            if (Schema::hasColumn('orders', 'paid_at')) {
                $table->dropColumn('paid_at');
            }
            if (Schema::hasColumn('orders', 'payment_status')) {
                $table->dropColumn('payment_status');
            }
        });
    }

    private static function indexExists(string $table, string $name): bool
    {
        return collect(DB::select("SHOW INDEX FROM `$table`"))->pluck('Key_name')->contains($name);
    }
};
