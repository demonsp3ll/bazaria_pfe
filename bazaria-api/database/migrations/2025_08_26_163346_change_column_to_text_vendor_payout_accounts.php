<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vendor_payout_accounts', function (Blueprint $t) {

            $t->text('account_holder')->change();
            $t->text('bank_address')->nullable()->change();
            $t->text('swift_code')->nullable()->change();
            $t->text('iban')->nullable()->change();

        });
    }

    public function down(): void
    {
        Schema::table('vendor_payout_accounts', function (Blueprint $t) {
            $t->string('account_holder', 255)->change();
            $t->string('bank_address', 255)->nullable()->change();
            $t->string('swift_code', 11)->nullable()->change();
            $t->string('iban', 34)->nullable()->change();
        });
    }
};
