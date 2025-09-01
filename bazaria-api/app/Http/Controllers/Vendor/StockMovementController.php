<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\StockMovement;
use App\Models\Vendor;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        
        $vendorId = $user->vendor_id ?? Vendor::where('user_id', $user->id)->value('id');
        if (!$vendorId || ($user->role ?? null) !== 'vendor') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        
        $actions = ['order','cancel','restock','return','adjust'];
        $perPage = min(max((int)$request->get('per_page', 20), 1), 100);

        
        $from = $request->input('from', $request->input('date_from'));
        $to   = $request->input('to',   $request->input('date_to'));

        
        $sortMap = [
            'date'          => 'stock_movements.created_at',
            'product'       => 'p.name',
            'delta'         => 'stock_movements.delta',
            'balance_after' => 'stock_movements.balance_after',
            'action'        => 'stock_movements.action',
            'reason'        => 'stock_movements.reason',
        ];
        $sortKey = $sortMap[$request->get('sort', 'date')] ?? $sortMap['date'];
        $dir = strtolower($request->get('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $q = StockMovement::query()
            ->where('stock_movements.vendor_id', $vendorId)
            
            ->leftJoin('product_variants as pv', 'pv.id', '=', 'stock_movements.variant_id')
            ->leftJoin('products as p', 'p.id', '=', 'stock_movements.product_id')
            ->select([
                'stock_movements.*',
                'pv.sku as variant_sku',
                'p.name as product_name',
            ])
            ->when($request->filled('variant_id'), fn($qq) => $qq->where('stock_movements.variant_id', (int)$request->variant_id))
            ->when($request->filled('product_id'), fn($qq) => $qq->where('stock_movements.product_id', (int)$request->product_id))
            ->when($request->filled('action') && in_array($request->action, $actions, true), fn($qq) => $qq->where('stock_movements.action', $request->action))
            
            ->when($request->filled('sku'), fn($qq) => $qq->where('pv.sku', 'like', '%'.$request->sku.'%'))
            
            ->when($from, function ($qq) use ($from) {
                try {
                    $qq->where('stock_movements.created_at', '>=', Carbon::parse($from)->startOfDay());
                } catch (\Throwable $e) {
                    
                }
            })
            ->when($to, function ($qq) use ($to) {
                try {
                    $qq->where('stock_movements.created_at', '<=', Carbon::parse($to)->endOfDay());
                } catch (\Throwable $e) {
                    
                }
            })
            
            ->when($request->filled('q'), function ($qq) use ($request) {
                $term = trim((string)$request->q);
                $qq->where(function ($w) use ($term) {
                    $w->where('stock_movements.reason', 'like', "%{$term}%")
                      ->orWhere('p.name', 'like', "%{$term}%")
                      ->orWhere('pv.sku', 'like', "%{$term}%");

                    if (ctype_digit($term)) {
                        $n = (int) $term;
                        $w->orWhere('stock_movements.order_id', $n)
                          ->orWhere('stock_movements.seller_order_id', $n)
                          ->orWhere('stock_movements.order_item_id', $n)
                          ->orWhere('stock_movements.product_id', $n)
                          ->orWhere('stock_movements.variant_id', $n);
                    }
                });
            })
            ->orderBy($sortKey, $dir)               
            ->orderBy('stock_movements.id', 'desc'); 

        return $q->paginate($perPage)->appends($request->query());
    }
}
