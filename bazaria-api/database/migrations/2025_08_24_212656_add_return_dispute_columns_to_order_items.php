<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('order_items', function (Blueprint $table) {

            $table->string('return_status', 32)->default('none')->after('status')->index();
            $table->timestamp('return_requested_at')->nullable()->after('return_status')->index();
            $table->timestamp('return_approved_at')->nullable()->after('return_requested_at');
            $table->timestamp('return_received_at')->nullable()->after('return_approved_at');
            $table->timestamp('return_refunded_at')->nullable()->after('return_received_at');
            $table->string('return_reason', 255)->nullable()->after('return_refunded_at');


            $table->string('dispute_status', 32)->default('none')->after('return_reason')->index();
            $table->string('dispute_reason', 255)->nullable()->after('dispute_status');
        });
    }

    public function down(): void {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn([
                'return_status',
                'return_requested_at',
                'return_approved_at',
                'return_received_at',
                'return_refunded_at',
                'return_reason',
                'dispute_status',
                'dispute_reason',
            ]);
        });
    }
};
