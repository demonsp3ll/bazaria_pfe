<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('product_views', function (Blueprint $table) {

            $table->index(['product_id', 'created_at'], 'pv_product_created_idx');

            $table->index('created_at', 'pv_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('product_views', function (Blueprint $table) {
            $table->dropIndex('pv_product_created_idx');
            $table->dropIndex('pv_created_idx');
        });
    }
};
