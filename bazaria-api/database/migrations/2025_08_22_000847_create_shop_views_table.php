<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('shop_views', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->char('ip_hash', 64)->nullable();
            $t->char('ua_hash', 64)->nullable();
            $t->timestamp('created_at')->useCurrent();

            $t->index(['vendor_id','created_at']);
            $t->index(['vendor_id','user_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('shop_views');
    }
};
