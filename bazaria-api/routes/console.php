<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Order;
/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Artisan::command('orders:finish-to-paid {--dry-run}', function () {
    $dry = (bool) $this->option('dry-run');

    $orders = Order::whereNotIn('payment_status', ['paid','authorized'])
        ->whereDoesntHave('sellerOrders', function ($q) {
            $q->whereNotIn('status', ['delivered','canceled']);
        })
        ->get(['id','order_number','payment_status','paid_at']);

    $this->info("Will update {$orders->count()} order(s).");

    foreach ($orders as $o) {
        if ($dry) {
            $this->line("DRY → #{$o->id} {$o->order_number}");
            continue;
        }
        $o->payment_status = 'paid';
        $o->paid_at = $o->paid_at ?: now();
        $o->save();
    }

    if (!$dry) $this->info('Done.');
});