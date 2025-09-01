<?php

namespace App\Support;

use App\Models\Vendor;
use App\Models\VendorStatement;
use Illuminate\Support\Facades\DB;

class StatementBuilder
{
    /** Ensure a statement exists for vendor + period (no heavy aggregation here). */
    public function ensure(int $vendorId, string $startDate, string $endDate, string $currency = 'MAD'): VendorStatement
    {
        return DB::transaction(function () use ($vendorId, $startDate, $endDate, $currency) {
            $vendor = Vendor::find($vendorId);
            $rate   = $vendor?->commission_rate ?? 10.00;

            $stmt = VendorStatement::firstOrCreate(
                [
                    'vendor_id'    => $vendorId,
                    'period_start' => $startDate,
                    'period_end'   => $endDate,
                ],
                [
                    'currency'          => strtoupper($currency),
                    'gross_sales'       => 0,
                    'refunds'           => 0,
                    'net_sales'         => 0,
                    'commission_rate'   => $rate,
                    'commission_amount' => 0,
                    'adjustments'       => 0,
                    'payout_due'        => 0,
                    'status'            => 'open',
                    'generated_at'      => now(),
                ]
            );

            return $stmt->fresh(['items','payouts']);
        });
    }

    public function recompute(VendorStatement $stmt, float $commissionRate = null): VendorStatement
    {
        $gross   = (float) $stmt->items()->where('type','sale')->sum('amount');
        $refunds = (float) $stmt->items()->where('type','refund')->sum('amount');
        $net     = $gross + $refunds;

        $rate        = $commissionRate ?? (float) ($stmt->commission_rate ?? 0);
        $commission  = round($net * $rate / 100, 2);
        $payoutDue   = round($net - $commission + (float)$stmt->adjustments, 2);

        $stmt->update([
            'gross_sales'       => $gross,
            'refunds'           => $refunds,
            'net_sales'         => $net,
            'commission_rate'   => $rate,
            'commission_amount' => $commission,
            'payout_due'        => $payoutDue,
        ]);

        return $stmt->fresh(['items','payouts']);
    }



     public function ensureForOccurrence(int $vendorId, \DateTimeInterface|string $when, string $currency='MAD'): VendorStatement
    {
        $dt    = $when instanceof \DateTimeInterface ? Carbon::instance($when) : Carbon::parse($when);
        $start = $dt->copy()->startOfMonth()->toDateString();
        $end   = $dt->copy()->endOfMonth()->toDateString();

        return $this->ensure($vendorId, $start, $end, $currency);
    }
}
