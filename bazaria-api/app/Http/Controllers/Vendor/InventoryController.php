<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\ProductVariant;
use App\Models\Vendor;
use App\Support\Stock;

class InventoryController extends Controller
{
    public function restock(Request $request, ProductVariant $variant)
    {
        $user = $request->user();
        $vendorId = $user->vendor_id ?? Vendor::where('user_id', $user->id)->value('id');
        if (!$vendorId || ($user->role ?? null) !== 'vendor') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validate(['qty' => ['required','integer','min:1']]);

        
        $variant->loadMissing('product:id,vendor_id');
        if ((int)($variant->product->vendor_id ?? 0) !== (int)$vendorId) {
            return response()->json(['message' => 'Variant not found'], 404);
        }

        $after = DB::transaction(function () use ($variant, $data, $user) {
            $v = ProductVariant::whereKey($variant->id)->lockForUpdate()->firstOrFail();
            $before = (int) $v->stock_quantity;
            $qty    = (int) $data['qty'];

            $v->increment('stock_quantity', $qty);
            $after = $before + $qty;

            Stock::move($v, +$qty, 'restock', [
                'balance_after' => $after,
                'reason'        => 'manual_restock',
                'caused_by'     => $user->id,
            ]);

            return $after;
        });

        return response()->json([
            'variant_id'     => $variant->id,
            'new_quantity'   => $after,
            'message'        => 'Restocked',
        ], 200);
    }
}
