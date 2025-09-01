<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('vendors', function (Blueprint $t) {

            $t->json('theme')->nullable()->after('shop_banner');

            $t->json('social_links')->nullable()->after('theme');
            $t->text('shipping_policy')->nullable()->after('social_links');
            $t->text('return_policy')->nullable()->after('shipping_policy');

            $t->string('seo_title', 70)->nullable()->after('return_policy');
            $t->string('seo_description', 160)->nullable()->after('seo_title');

            $t->unsignedInteger('followers_count')->default(0)->after('seo_description');
            $t->boolean('is_vacation')->default(false)->after('followers_count');
            $t->text('vacation_message')->nullable()->after('is_vacation');
        });
    }
    public function down(): void {
        Schema::table('vendors', function (Blueprint $t) {
            $t->dropColumn([
                'theme','social_links','shipping_policy','return_policy',
                'seo_title','seo_description','followers_count',
                'is_vacation','vacation_message'
            ]);
        });
    }
};
