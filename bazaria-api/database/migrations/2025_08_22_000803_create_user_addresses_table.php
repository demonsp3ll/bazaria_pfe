<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('user_addresses', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $t->string('label', 50)->nullable();
            $t->string('full_name', 120);
            $t->string('phone', 32)->nullable();

            $t->string('line1', 255);
            $t->string('line2', 255)->nullable();
            $t->string('city', 120);
            $t->string('region', 120)->nullable();
            $t->string('postal_code', 32)->nullable();
            $t->string('country_code', 2);

            $t->boolean('is_default')->default(false);

            $t->timestamps();

            $t->index(['user_id','is_default']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('user_addresses');
    }
};
