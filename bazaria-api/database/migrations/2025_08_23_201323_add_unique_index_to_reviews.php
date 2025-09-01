<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::table('reviews', function (Blueprint $t) {
            $t->unique(['user_id','order_item_id'], 'reviews_user_item_unique');
        });
    }
    public function down() {
        Schema::table('reviews', function (Blueprint $t) {
            $t->dropUnique('reviews_user_item_unique');
        });
    }
};