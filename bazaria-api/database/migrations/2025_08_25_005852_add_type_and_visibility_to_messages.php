<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('messages', function (Blueprint $t) {
            if (!Schema::hasColumn('messages', 'type')) {
                $t->string('type', 32)->default('user')->after('message')->index();
            }
            if (!Schema::hasColumn('messages', 'visibility')) {
                $t->string('visibility', 16)->default('public')->after('type')->index();
            }
        });
    }

    public function down(): void {
        Schema::table('messages', function (Blueprint $t) {
            if (Schema::hasColumn('messages', 'visibility')) $t->dropColumn('visibility');
            if (Schema::hasColumn('messages', 'type'))       $t->dropColumn('type');
        });
    }
};
