<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('vendor_payout_accounts')) {
            return;
        }


        $existingIndexNames = [];
        try {
            $sm = Schema::getConnection()->getDoctrineSchemaManager();
            foreach ($sm->listTableIndexes('vendor_payout_accounts') as $name => $index) {
                $existingIndexNames[] = strtolower($name);
            }
        } catch (\Throwable $e) {


        }

        Schema::table('vendor_payout_accounts', function (Blueprint $table) use ($existingIndexNames) {

            $table->string('country', 2)->change();
            $table->string('currency', 3)->change();
            $table->string('swift_code', 11)->change();
            $table->string('iban', 34)->change();
            $table->string('bank_name', 255)->change();
            $table->string('bank_address', 255)->change();
            $table->string('account_holder', 255)->change();


            $uniqueName = 'vendor_payout_accounts_vendor_id_unique';
            if (!in_array(strtolower($uniqueName), $existingIndexNames, true)) {
                $table->unique('vendor_id', $uniqueName);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('vendor_payout_accounts')) {
            return;
        }

        Schema::table('vendor_payout_accounts', function (Blueprint $table) {

            $table->dropUnique('vendor_payout_accounts_vendor_id_unique');
        });
    }
};
