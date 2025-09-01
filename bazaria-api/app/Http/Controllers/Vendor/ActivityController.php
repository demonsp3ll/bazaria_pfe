<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ActivityController extends Controller
{
    public function index(Request $req)
    {
        $user = $req->user();
        $vendor = $user?->vendor;
        if (!$vendor) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $page = max(1, (int) $req->input('page', 1));
        $per  = min(50, max(1, (int) $req->input('per_page', 20)));

        $events = [];

        
        $productsQuery = method_exists($vendor, 'products')
            ? $vendor->products()
            : (class_exists(\App\Models\Product::class)
                ? \App\Models\Product::query()->where('vendor_id', $vendor->id)
                : null);

        
        if ($productsQuery) {
            $products = (clone $productsQuery)
                ->select('id','name','slug','status','created_at','updated_at')
                ->latest('updated_at')->take(100)->get();

            foreach ($products as $p) {
                $events[] = [
                    'type'       => 'product.updated',
                    'message'    => "Updated product: {$p->name}",
                    'created_at' => $p->updated_at,
                    'meta'       => [
                        'product_id' => $p->id,
                        'slug'       => $p->slug,
                        'status'     => $p->status ?? null,
                    ],
                ];
            }

            
            $created = (clone $productsQuery)
                ->select('id','name','slug','status','created_at')
                ->latest('created_at')->take(50)->get();

            foreach ($created as $p) {
                $events[] = [
                    'type'       => 'product.created',
                    'message'    => "Created product: {$p->name}",
                    'created_at' => $p->created_at,
                    'meta'       => [
                        'product_id' => $p->id,
                        'slug'       => $p->slug,
                        'status'     => $p->status ?? null,
                    ],
                ];
            }
        }

        
        try {
            if (class_exists(\App\Models\OrderItem::class)) {
                $orders = \App\Models\OrderItem::query()
                    ->where('vendor_id', $vendor->id)
                    ->with(['order:id,number,created_at', 'product:id,name'])
                    ->latest('created_at')->take(100)->get();

                foreach ($orders as $oi) {
                    $events[] = [
                        'type'       => 'order.placed',
                        'message'    => 'Order item purchased: '.($oi->product->name ?? ('#'.$oi->product_id)),
                        'created_at' => $oi->created_at,
                        'meta'       => [
                            'order_id'     => $oi->order_id ?? null,
                            'order_number' => $oi->order->number ?? null,
                            'quantity'     => $oi->quantity ?? null,
                            'status'       => $oi->status ?? null,
                        ],
                    ];
                }
            }
        } catch (\Throwable $e) {
            
        }

        
        try {
            if ($productsQuery && class_exists(\App\Models\ProductView::class)) {
                $productIds = (clone $productsQuery)->pluck('id');
                if ($productIds->count()) {
                    $views = \App\Models\ProductView::query()
                        ->whereIn('product_id', $productIds)
                        ->latest('created_at')->take(100)->get();

                    foreach ($views as $v) {
                        $events[] = [
                            'type'       => 'product.view',
                            'message'    => "Product viewed (ID {$v->product_id})",
                            'created_at' => $v->created_at,
                            'meta'       => [
                                'product_id'  => $v->product_id,
                                'referer_url' => $v->referer_url ?? null,
                            ],
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            
        }

        
        usort($events, fn ($a, $b) =>
            strtotime($b['created_at'] ?? '1970-01-01') <=> strtotime($a['created_at'] ?? '1970-01-01')
        );

        
        $total = count($events);
        $slice = array_slice($events, ($page - 1) * $per, $per);
        $paginator = new LengthAwarePaginator($slice, $total, $per, $page, [
            'path'  => $req->url(),
            'query' => $req->query(),
        ]);

        return response()->json($paginator);
    }
}
