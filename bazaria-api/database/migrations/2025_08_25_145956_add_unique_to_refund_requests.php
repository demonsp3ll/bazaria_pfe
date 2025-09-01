<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('refund_requests', function (Blueprint $table) {

            $table->unique(
                ['order_id','order_item_id','buyer_id','status'],
                'uniq_refreq_order_item_buyer_status'
            );
        });
    }
    public function down(): void
    {
        Schema::table('refund_requests', function (Blueprint $table) {
            $table->dropUnique('uniq_refreq_order_item_buyer_status');
        });
    }
};
