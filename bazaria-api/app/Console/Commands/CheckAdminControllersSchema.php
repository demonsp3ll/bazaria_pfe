<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class CheckAdminControllersSchema extends Command
{
    protected $signature = 'db:check-admin-controllers';
    protected $description = 'Verify columns required by Admin ThreadController & UserController';

    public function handle()
    {
        $ok = true;

        $checks = [
            'conversations' => [
                'required' => ['id','subject','status','vendor_id','escalated','escalated_at','created_at','updated_at'],
                'optional' => ['assigned_admin_id','last_message_at'],
            ],
            'order_items' => [
                'required' => ['id','order_id','conversation_id','product_id','variant_id','total_price'],
            ],
            'orders' => [
                'required' => ['id','user_id','order_number','currency','created_at'],
                'one_of'   => [['total_amount','total']],
                'optional' => ['status','paid_at'],
            ],
            'vendors' => [
                'required' => ['id','user_id','shop_name'],
            ],
            'users' => [
                'required' => ['id','email','first_name','last_name','phone','role','status','created_at','updated_at'],
                'optional' => ['email_verified_at','last_login_at'],
            ],
            'messages' => [
                'required' => ['id','conversation_id','sender_id','message','type','attachments','is_read','read_at','created_at','updated_at'],
            ],
            'products' => [
                'optional' => ['id','vendor_id','deleted_at'],
            ],
            'refund_requests' => [
                'optional' => ['id','buyer_id'],
            ],
        ];

        $rows = [];
        foreach ($checks as $table => $spec) {
            if (!Schema::hasTable($table)) {
                $rows[] = [$table, 'MISSING_TABLE', '-', '-'];
                $ok = false;
                continue;
            }

            $missing = [];
            foreach (($spec['required'] ?? []) as $col) {
                if (!Schema::hasColumn($table, $col)) $missing[] = $col;
            }

            $oneOfIssues = [];
            foreach (($spec['one_of'] ?? []) as $group) {
                $hasAny = false;
                foreach ($group as $col) {
                    if (Schema::hasColumn($table, $col)) { $hasAny = true; break; }
                }
                if (!$hasAny) { $oneOfIssues[] = 'one_of: '.implode('|', $group); $ok = false; }
            }

            $presentOpt = array_values(array_filter(($spec['optional'] ?? []), fn($c) => Schema::hasColumn($table, $c)));
            $status = (empty($missing) && empty($oneOfIssues)) ? 'OK' : 'INCOMPLETE';

            if ($status !== 'OK') $ok = false;

            $rows[] = [
                $table,
                $status,
                implode(',', array_merge($missing, $oneOfIssues)) ?: '-',
                $presentOpt ? implode(',', $presentOpt) : '-',
            ];
        }

        $this->table(['table','status','missing_required / one_of','present_optional'], $rows);

        if (!$ok) {
            $this->warn('Some requirements are missing.');
            return 1;
        }

        $this->info('All good ✅');
        return 0;
    }
}
