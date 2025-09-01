<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Carbon\Carbon;
use App\Models\VendorStatement;
use App\Models\VendorStatementItem;
use App\Models\VendorPayout;

class VendorStatementFromExistingDataSeeder extends Seeder
{
    public function run(): void
    {

        $month = env('STATEMENT_SEED_MONTH', now()->format('Y-m'));
        [$y, $m] = array_pad(explode('-', $month), 2, null);
        $start   = Carbon::createFromDate((int)$y, (int)$m, 1)->startOfMonth();
        $end     = (clone $start)->endOfMonth();

        $this->command?->warn("Seeding vendor statements for period: {$start->toDateString()} → {$end->toDateString()}");


        $vendorIds = collect()

            ->merge(
                DB::table('seller_orders')
                    ->whereBetween('delivered_at', [$start, $end])
                    ->pluck('vendor_id')
            )

            ->merge(
                DB::table('seller_orders')
                    ->whereBetween('canceled_at', [$start, $end])
                    ->pluck('vendor_id')
            )

            ->merge(
                DB::table('order_items')
                    ->whereBetween('canceled_at', [$start, $end])
                    ->pluck('vendor_id')
            )

            ->merge(
                DB::table('order_items')
                    ->whereBetween('return_refunded_at', [$start, $end])
                    ->pluck('vendor_id')
            )
            ->unique()
            ->filter();

        if ($vendorIds->isEmpty()) {
            $this->command?->info('No vendor activity found for that period.');
            return;
        }

        foreach ($vendorIds as $vendorId) {
            DB::transaction(function () use ($vendorId, $start, $end) {

                $currency = DB::table('orders')
                    ->join('seller_orders', 'seller_orders.order_id', '=', 'orders.id')
                    ->where('seller_orders.vendor_id', $vendorId)
                    ->whereBetween('orders.created_at', [$start, $end])
                    ->value('currency') ?? 'MAD';


                /** @var VendorStatement $stmt */
                $vendorRate = (float) DB::table('vendors')->where('id', $vendorId)->value('commission_rate');
if ($vendorRate === null) { $vendorRate = 10.0; }
                $stmt = VendorStatement::firstOrCreate(
                    [
                        'vendor_id'    => $vendorId,
                        'period_start' => $start->copy()->startOfDay(),
                        'period_end'   => $end->copy()->endOfDay(),
                    ],
                    [
                        'currency'          => strtoupper($currency),
                        'gross_sales'       => 0,
                        'refunds'           => 0,
                        'net_sales'         => 0,
                        'commission_rate'   => $vendorRate,
                        'commission_amount' => 0,
                        'adjustments'       => 0,
                        'payout_due'        => 0,
                        'status'            => 'open',
                        'generated_at'      => now(),
                    ]
                );


                VendorStatementItem::where('statement_id', $stmt->id)->delete();


                $deliveredItems = DB::table('seller_orders as so')
                    ->join('order_items as oi', 'oi.seller_order_id', '=', 'so.id')
                    ->join('orders as o', 'o.id', '=', 'oi.order_id')
                    ->where('so.vendor_id', $vendorId)
                    ->where('so.status', 'delivered')
                    ->whereBetween('so.delivered_at', [$start, $end])
                    ->select([
                        'oi.id as order_item_id',
                        'oi.order_id',
                        'so.id as seller_order_id',
                        'so.delivered_at as occurred_at',
                        'oi.total_price',
                        'o.currency',
                    ])
                    ->get();

                foreach ($deliveredItems as $row) {
                    VendorStatementItem::create([
                        'statement_id'    => $stmt->id,
                        'vendor_id'       => $vendorId,
                        'type'            => 'sale',
                        'seller_order_id' => $row->seller_order_id,
                        'order_id'        => $row->order_id,
                        'order_item_id'   => $row->order_item_id,
                        'amount'          => (float) $row->total_price,
                        'currency'        => strtoupper($row->currency ?? $stmt->currency),
                        'occurred_at'     => $row->occurred_at,
                        'meta'            => null,
                    ]);
                }


                $canceledItems = DB::table('order_items as oi')
                    ->join('orders as o', 'o.id', '=', 'oi.order_id')
                    ->leftJoin('seller_orders as so', 'so.id', '=', 'oi.seller_order_id')
                    ->where('oi.vendor_id', $vendorId)
                    ->where('oi.status', 'canceled')
                    ->whereBetween('oi.canceled_at', [$start, $end])
                    ->select([
                        'oi.id as order_item_id',
                        'oi.order_id',
                        'oi.seller_order_id',
                        'oi.canceled_at as occurred_at',
                        'oi.total_price',
                        'o.currency',
                    ])
                    ->get();

                foreach ($canceledItems as $row) {
                    VendorStatementItem::create([
                        'statement_id'    => $stmt->id,
                        'vendor_id'       => $vendorId,
                        'type'            => 'refund',
                        'seller_order_id' => $row->seller_order_id,
                        'order_id'        => $row->order_id,
                        'order_item_id'   => $row->order_item_id,
                        'amount'          => -1 * (float) $row->total_price,
                        'currency'        => strtoupper($row->currency ?? $stmt->currency),
                        'occurred_at'     => $row->occurred_at,
                        'meta'            => null,
                    ]);
                }


                $returnRefunds = DB::table('order_items as oi')
                    ->join('orders as o', 'o.id', '=', 'oi.order_id')
                    ->leftJoin('seller_orders as so', 'so.id', '=', 'oi.seller_order_id')
                    ->where('oi.vendor_id', $vendorId)
                    ->whereNotNull('oi.return_refunded_at')
                    ->whereBetween('oi.return_refunded_at', [$start, $end])
                    ->select([
                        'oi.id as order_item_id',
                        'oi.order_id',
                        'oi.seller_order_id',
                        'oi.return_refunded_at as occurred_at',
                        'oi.total_price',
                        'o.currency',
                    ])
                    ->get();

                foreach ($returnRefunds as $row) {
                    VendorStatementItem::create([
                        'statement_id'    => $stmt->id,
                        'vendor_id'       => $vendorId,
                        'type'            => 'refund',
                        'seller_order_id' => $row->seller_order_id,
                        'order_id'        => $row->order_id,
                        'order_item_id'   => $row->order_item_id,
                        'amount'          => -1 * (float) $row->total_price,
                        'currency'        => strtoupper($row->currency ?? $stmt->currency),
                        'occurred_at'     => $row->occurred_at,
                        'meta'            => ['source' => 'return'],
                    ]);
                }


                $gross   = (float) VendorStatementItem::where('statement_id', $stmt->id)->where('type', 'sale')->sum('amount');
                $refunds = (float) VendorStatementItem::where('statement_id', $stmt->id)->where('type', 'refund')->sum('amount');
                $net     = $gross + $refunds;


                $vendorRate = (float) (DB::table('vendors')->where('id', $vendorId)->value('commission_rate') ?? 10.0);
                $commission = round($net * ($vendorRate / 100), 2);
                $payoutDue  = round($net - $commission, 2);

                $stmt->update([
                    'currency'          => $stmt->currency ?: strtoupper($currency),
                    'gross_sales'       => $gross,
                    'refunds'           => $refunds,
                    'net_sales'         => $net,
                    'commission_rate'   => $vendorRate,
                    'commission_amount' => $commission,
                    'adjustments'       => 0,
                    'payout_due'        => $payoutDue,
                ]);


                if ($payoutDue > 0) {
                    VendorPayout::firstOrCreate(
                        [
                            'vendor_id'    => $vendorId,
                            'statement_id' => $stmt->id,
                        ],
                        [
                            'amount'        => $payoutDue,
                            'currency'      => $stmt->currency,
                            'status'        => 'pending',
                            'method'        => null,
                            'reference'     => 'seed-' . $stmt->id,
                            'requested_at'  => now(),
                            'scheduled_at'  => null,
                            'paid_at'       => null,
                            'notes'         => 'Seeded from existing orders/refunds',
                        ]
                    );
                }
            });
        }

        $this->command?->info('Vendor statements seeding complete.');
    }
}
