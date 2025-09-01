<?php


namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\VendorStatement;

class StatementController extends Controller
{
    /** Vendor: list my statements */
    public function index(Request $request)
    {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Vendor profile not found'], 403);

        $perPage = min(100, max(1, (int) $request->query('per_page', 15)));
        $status  = trim((string) $request->query('status', '')); 

        $q = VendorStatement::query()
            ->where('vendor_id', $vendor->id)
            ->when($status !== '', fn($qq) => $qq->where('status', $status))
            ->orderByDesc('period_start');

        $page = $q->paginate($perPage);

        
        $page->getCollection()->transform(function ($s) {
            $itemsTotal = (float) $s->items()->sum('amount'); 
            $paidSoFar  = (float) $s->payouts()->whereIn('status', ['processing','paid'])->sum('amount');
            $remaining  = (float) $s->payout_due - $paidSoFar;

            $s->setAttribute('items_total', number_format($itemsTotal, 2, '.', ''));
            $s->setAttribute('remaining_due', number_format($remaining, 2, '.', ''));
            return $s;
        });

        return response()->json($page);
    }

    /** Vendor: show one statement (with items & payouts) */
    public function show(Request $request, int $id)
    {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Vendor profile not found'], 403);

        $stmt = VendorStatement::with([
                'items'   => fn($q) => $q->orderBy('occurred_at'),
                'payouts' => fn($q) => $q->orderByDesc('created_at'),
            ])
            ->where('vendor_id', $vendor->id)
            ->where('id', $id)
            ->first();

        if (!$stmt) return response()->json(['message' => 'Statement not found'], 404);

        $itemsTotal = (float) $stmt->items->sum('amount');
        $paidSoFar  = (float) $stmt->payouts->whereIn('status', ['processing','paid'])->sum('amount');
        $remaining  = (float) $stmt->payout_due - $paidSoFar;

        $payload = $stmt->toArray();
        $payload['items_total']   = number_format($itemsTotal, 2, '.', '');
        $payload['remaining_due'] = number_format($remaining, 2, '.', '');

        return response()->json($payload);
    }
}
