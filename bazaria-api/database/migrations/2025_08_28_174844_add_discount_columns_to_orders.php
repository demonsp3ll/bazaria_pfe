<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $t) {

            $t->string('discount_code', 64)->nullable()->after('discount_amount');
            $t->json('discount_details')->nullable()->after('discount_code');
            $t->index('discount_code');
        });
    }
    public function down(): void {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropIndex(['discount_code']);
            $t->dropColumn(['discount_code','discount_details']);
        });
    }
};
