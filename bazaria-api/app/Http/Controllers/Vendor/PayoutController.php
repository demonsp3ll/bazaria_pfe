<?php


namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\VendorPayout;

class PayoutController extends Controller
{
    /** Vendor: list my payouts */
    public function index(Request $request)
    {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Vendor profile not found'], 403);

        $perPage      = min(100, max(1, (int)$request->query('per_page', 15)));
        $status       = trim((string) $request->query('status', ''));       
        $statementId  = (int) $request->query('statement_id', 0);

        $q = VendorPayout::query()
            ->where('vendor_id', $vendor->id)
            ->when($status !== '', fn($qq) => $qq->where('status', $status))
            ->when($statementId > 0, fn($qq) => $qq->where('statement_id', $statementId))
            ->orderByDesc('created_at');

        return response()->json($q->paginate($perPage));
    }

    /** Vendor: show one payout */
    public function show(Request $request, int $id)
    {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Vendor profile not found'], 403);

        $row = VendorPayout::with('statement')
            ->where('vendor_id', $vendor->id)
            ->where('id', $id)
            ->first();

        if (!$row) return response()->json(['message' => 'Payout not found'], 404);

        return response()->json($row);
    }
}
