<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('vendor_follows', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();

            $t->unique(['user_id','vendor_id']);
            $t->index(['vendor_id','created_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('vendor_follows');
    }
};
