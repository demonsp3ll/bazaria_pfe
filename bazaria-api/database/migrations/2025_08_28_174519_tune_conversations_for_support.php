<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {

            $table->dropForeign('conversations_product_id_foreign');
        });


        DB::statement('ALTER TABLE conversations MODIFY product_id BIGINT UNSIGNED NULL');

        Schema::table('conversations', function (Blueprint $table) {

            $table->foreign('product_id')
                  ->references('id')->on('products')
                  ->nullOnDelete();


            $table->foreign('assigned_admin_id')
                  ->references('id')->on('users')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {

            $table->dropForeign(['product_id']);
            $table->dropForeign(['assigned_admin_id']);
        });



        DB::statement('ALTER TABLE conversations MODIFY product_id BIGINT UNSIGNED NOT NULL');

        Schema::table('conversations', function (Blueprint $table) {

            $table->foreign('product_id')
                  ->references('id')->on('products')
                  ->cascadeOnDelete();
        });
    }
};
