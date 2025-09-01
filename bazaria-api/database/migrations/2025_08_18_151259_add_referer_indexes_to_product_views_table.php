<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {

        DB::statement("ALTER TABLE `product_views` MODIFY `referer_url` VARCHAR(512) NULL");


        $existing = collect(DB::select("SHOW INDEX FROM `product_views`"))->pluck('Key_name');

        Schema::table('product_views', function (Blueprint $table) use ($existing) {

            if (!$existing->contains('pv_product_referer_idx')) {
                $table->index(['product_id', 'referer_url'], 'pv_product_referer_idx');
            }

            if (!$existing->contains('pv_view_date_idx')) {
                $table->index('view_date', 'pv_view_date_idx');
            }
        });
    }

    public function down(): void
    {
        $existing = collect(DB::select("SHOW INDEX FROM `product_views`"))->pluck('Key_name');

        Schema::table('product_views', function (Blueprint $table) use ($existing) {
            if ($existing->contains('pv_product_referer_idx')) {
                $table->dropIndex('pv_product_referer_idx');
            }
            if ($existing->contains('pv_view_date_idx')) {
                $table->dropIndex('pv_view_date_idx');
            }
        });


        DB::statement("ALTER TABLE `product_views` MODIFY `referer_url` TEXT NULL");
    }
};
