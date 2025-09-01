<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('product_views', function (Blueprint $table) {

            $table->date('view_date')->after('product_id')->nullable();



            try {
                $table->dropUnique('unique_view');
            } catch (\Throwable $e) {

            }


            $table->unique(['product_id', 'view_date', 'user_id', 'ip_address'], 'unique_view_daily');


            $table->index(['product_id', 'view_date'], 'pv_product_date_idx');
        });


        DB::table('product_views')
            ->whereNull('view_date')
            ->update(['view_date' => DB::raw('DATE(created_at)')]);
    }

    public function down(): void
    {
        Schema::table('product_views', function (Blueprint $table) {
            try {
                $table->dropUnique('unique_view_daily');
            } catch (\Throwable $e) {}

            try {
                $table->dropIndex('pv_product_date_idx');
            } catch (\Throwable $e) {}


            $table->unique(['product_id', 'user_id', 'ip_address'], 'unique_view');

            $table->dropColumn('view_date');
        });
    }
};
