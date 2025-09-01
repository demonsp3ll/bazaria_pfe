<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorStatement;
use App\Models\VendorPayout;
use App\Support\StatementBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Notifications\StatementClosed;
use App\Notifications\PayoutMarkedPaid;

class VendorStatementController extends Controller
{
    /** GET /api/admin/vendor-statements */


public function index(Request $request)
{
    $perPage  = min(100, max(1, (int) $request->query('per_page', 15)));
    $vendorId = (int) $request->query('vendor_id', 0);
    $status   = (string) $request->query('status', '');
    $from     = (string) $request->query('from', '');
    $to       = (string) $request->query('to', '');

    $q            = trim((string) ($request->query('q', $request->query('search', ''))));
    $vendorName   = trim((string) $request->query('vendor_name', ''));
    $currency     = trim((string) $request->query('currency', ''));
    $minDue       = $request->query('min_due',  $request->query('min_amount', null));
    $maxDue       = $request->query('max_due',  $request->query('max_amount', null));
    $processedFrom= (string) $request->query('processed_from', '');
    $processedTo  = (string) $request->query('processed_to', '');
    $sortBy       = (string) $request->query('sortBy', 'period_desc');

    $qBuilder = VendorStatement::query()
        ->with('vendor:id,shop_name,commission_rate')
        ->when($vendorId > 0, fn ($qq) => $qq->where('vendor_id', $vendorId))
        ->when($status !== '', fn ($qq) => $qq->where('status', $status))
        ->when($from !== '',  fn ($qq) => $qq->whereDate('period_start', '>=', $from))
        ->when($to !== '',    fn ($qq) => $qq->whereDate('period_end',   '<=', $to))
        ->when($currency !== '', fn ($qq) => $qq->where('currency', strtoupper($currency)))
        ->when($minDue !== null && $minDue !== '', fn ($qq) => $qq->where('payout_due', '>=', (float)$minDue))
        ->when($maxDue !== null && $maxDue !== '', fn ($qq) => $qq->where('payout_due', '<=', (float)$maxDue))
        ->when($processedFrom !== '', fn ($qq) => $qq->whereDate('updated_at', '>=', $processedFrom))
        ->when($processedTo   !== '', fn ($qq) => $qq->whereDate('updated_at', '<=', $processedTo))
        ->when($vendorName !== '', function ($qq) use ($vendorName) {
            $qq->whereHas('vendor', function ($v) use ($vendorName) {
                $v->where('shop_name', 'like', '%'.$vendorName.'%');
            });
        })
        ->when($q !== '', function ($qq) use ($q) {
            $qq->where(function ($sub) use ($q) {
                if (is_numeric($q)) {
                    $num = (int) $q;
                    $sub->orWhere('id', $num)
                        ->orWhere('vendor_id', $num);
                }
                $sub->orWhereHas('vendor', function ($v) use ($q) {
                    $v->where('shop_name', 'like', '%'.$q.'%');
                });
            });
        });

    switch ($sortBy) {
        case 'period_asc':   $qBuilder->orderBy('period_start', 'asc'); break;
        case 'created_desc': $qBuilder->orderBy('created_at', 'desc');  break;
        case 'created_asc':  $qBuilder->orderBy('created_at', 'asc');   break;
        case 'amount_desc':  $qBuilder->orderBy('payout_due', 'desc');  break;
        case 'amount_asc':   $qBuilder->orderBy('payout_due', 'asc');   break;
        case 'status':       $qBuilder->orderBy('status')->orderBy('period_start','desc'); break;
        case 'period_desc':
        default:             $qBuilder->orderBy('period_start', 'desc'); break;
    }

    return response()->json($qBuilder->paginate($perPage));
}

    /** GET /api/admin/vendor-statements/{id} */
    public function show(int $id)
    {
        $stmt = VendorStatement::with([
            'vendor:id,shop_name,commission_rate',
            'items'   => function ($q) { $q->orderBy('occurred_at'); },
            'payouts' => function ($q) { $q->orderByDesc('created_at'); },
        ])->find($id);

        if (!$stmt) {
            return response()->json(['message' => 'Statement not found'], 404);
        }

        $itemsTotal = (float) $stmt->items->sum('amount');
        $paidSoFar  = (float) $stmt->payouts->whereIn('status', ['pending', 'processing', 'paid'])->sum('amount');
        $remaining  = (float) $stmt->payout_due - $paidSoFar;

        $payload = $stmt->toArray();
        $payload['items_total']   = number_format($itemsTotal, 2, '.', '');
        $payload['remaining_due'] = number_format($remaining, 2, '.', '');

        return response()->json($payload);
    }

    /** POST /api/admin/vendor-statements/{id}/recompute */
    public function recompute(int $id, StatementBuilder $builder)
    {
        $stmt = VendorStatement::with('vendor:id,commission_rate')->find($id);
        if (!$stmt) {
            return response()->json(['message' => 'Statement not found'], 404);
        }
        if ($stmt->status !== 'open') {
            return response()->json(['message' => 'Only open statements can be recomputed'], 409);
        }

        $builder->recompute($stmt);

        return response()->json([
            'message'   => 'Recomputed',
            'statement' => $stmt->fresh(['vendor', 'items', 'payouts']),
        ]);
    }

    /** POST /api/admin/vendor-statements/{id}/close */
    public function close(int $id, StatementBuilder $builder)
    {
        return DB::transaction(function () use ($id, $builder) {
            $stmt = VendorStatement::whereKey($id)
                ->lockForUpdate()
                ->with(['payouts', 'items', 'vendor.user'])
                ->first();

            if (!$stmt) {
                return response()->json(['message' => 'Statement not found'], 404);
            }
            if ($stmt->status !== 'open') {
                return response()->json(['message' => 'Only open statements can be closed'], 409);
            }

            
            $builder->recompute($stmt);
            $stmt->status = 'closed';
            $stmt->save();

            
            if ($stmt->vendor && $stmt->vendor->user) {
                $stmt->vendor->user->notify(new StatementClosed(
                    $stmt->id,
                    $stmt->period_start,
                    $stmt->period_end,
                    $stmt->payout_due,
                    $stmt->currency
                ));
            }

            return response()->json([
                'message'   => 'Statement closed',
                'statement' => $stmt->fresh(['vendor', 'items', 'payouts']),
            ]);
        });
    }

    /**
     * POST /api/admin/vendor-statements/{id}/payouts
     * NOTE: your DB enforces ONE payout per statement (unique vendor_id+statement_id).
     */
    public function createPayout(int $id, Request $request)
    {
        $data = $request->validate([
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'method'       => ['nullable', 'string', 'max:255'],
            'reference'    => ['nullable', 'string', 'max:255'],
            'notes'        => ['nullable', 'string'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        return DB::transaction(function () use ($id, $data) {
            $stmt = VendorStatement::whereKey($id)
                ->lockForUpdate()
                ->with('payouts')
                ->first();

            if (!$stmt) {
                return response()->json(['message' => 'Statement not found'], 404);
            }
            if ($stmt->status !== 'closed') {
                return response()->json(['message' => 'Payouts allowed only on closed statements'], 409);
            }

            
            $existing = VendorPayout::where('statement_id', $stmt->id)
                ->whereIn('status', ['pending', 'processing', 'paid'])
                ->first();
            if ($existing) {
                return response()->json(['message' => 'A payout already exists for this statement'], 409);
            }

            
            $remaining = (float) $stmt->payout_due;
            if (abs(((float)$data['amount']) - $remaining) > 0.01) {
                return response()->json([
                    'message'        => 'Amount must match remaining due for this statement.',
                    'required_amount'=> number_format($remaining, 2, '.', ''),
                ], 422);
            }

            $payout = VendorPayout::create([
                'vendor_id'    => $stmt->vendor_id,
                'statement_id' => $stmt->id,
                'amount'       => $remaining,
                'currency'     => $stmt->currency,
                'status'       => 'pending',
                'method'       => $data['method'] ?? null,
                'reference'    => $data['reference'] ?: ('stmt-' . $stmt->id . '-' . time()),
                'requested_at' => now(),
                'scheduled_at' => $data['scheduled_at'] ?? null,
                'paid_at'      => null,
                'notes'        => $data['notes'] ?? null,
            ]);

            return response()->json([
                'message' => 'Payout created',
                'payout'  => $payout,
            ], 201);
        });
    }

    /** POST /api/admin/vendor-statements/{id}/payouts/{payoutId}/mark-paid */
    public function payPayout(int $id, int $payoutId)
    {
        return DB::transaction(function () use ($id, $payoutId) {
            $stmt = VendorStatement::whereKey($id)->lockForUpdate()->with('vendor.user')->first();
            if (!$stmt) return response()->json(['message' => 'Statement not found'], 404);
            if ($stmt->status !== 'closed') {
                return response()->json(['message' => 'Only closed statements can be paid'], 409);
            }

            $payout = VendorPayout::whereKey($payoutId)->lockForUpdate()->first();
            if (!$payout || (int)$payout->statement_id !== (int)$stmt->id) {
                return response()->json(['message' => 'Payout not found for this statement'], 404);
            }
            if (!in_array($payout->status, ['pending', 'processing'], true)) {
                return response()->json(['message' => 'Only pending/processing payouts can be marked paid'], 409);
            }

            $payout->status  = 'paid';
            $payout->paid_at = now();
            $payout->save();

            
            $stmt->status = 'paid';
            $stmt->save();

            
            if ($stmt->vendor && $stmt->vendor->user) {
                $stmt->vendor->user->notify(new PayoutMarkedPaid(
                    $payout->id,
                    $stmt->id,
                    $payout->amount,
                    $payout->currency
                ));
            }

            return response()->json([
                'message'   => 'Payout marked as paid',
                'statement' => $stmt->fresh(['payouts']),
            ]);
        });
    }
}
