<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('vendor_slug_redirects', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $t->string('old_slug', 255)->index();
            $t->timestamps();

            $t->unique(['vendor_id','old_slug']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('vendor_slug_redirects');
    }
};
