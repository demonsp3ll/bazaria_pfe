<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('canceled_at')->nullable()->after('paid_at')->index();
            $table->string('canceled_reason', 255)->nullable()->after('canceled_at');
            $table->unsignedSmallInteger('return_window_days')->default(14)->after('canceled_reason');
            $table->string('dispute_status', 32)->default('none')->after('status')->index();
        });
    }

    public function down(): void {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['canceled_at','canceled_reason','return_window_days','dispute_status']);
        });
    }
};
