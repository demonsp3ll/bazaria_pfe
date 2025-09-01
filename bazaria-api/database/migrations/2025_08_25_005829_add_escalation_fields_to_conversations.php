<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('conversations', function (Blueprint $t) {
            if (!Schema::hasColumn('conversations', 'escalated')) {
                $t->boolean('escalated')->default(false)->after('status')->index();
            }
            if (!Schema::hasColumn('conversations', 'escalated_at')) {
                $t->timestamp('escalated_at')->nullable()->after('escalated')->index();
            }
            if (!Schema::hasColumn('conversations', 'assigned_admin_id')) {
                $t->unsignedBigInteger('assigned_admin_id')->nullable()->after('escalated_at')->index();


            }
        });
    }

    public function down(): void {
        Schema::table('conversations', function (Blueprint $t) {
            if (Schema::hasColumn('conversations', 'assigned_admin_id')) {

                $t->dropColumn('assigned_admin_id');
            }
            if (Schema::hasColumn('conversations', 'escalated_at')) {
                $t->dropColumn('escalated_at');
            }
            if (Schema::hasColumn('conversations', 'escalated')) {
                $t->dropColumn('escalated');
            }
        });
    }
};
