<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\ProductView;
use App\Models\Product;
use App\Models\OrderItem;
use App\Models\SellerOrder;

class DashboardController extends Controller
{
   public function referrerStats(Request $request)
{
    try {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

        $referrers = ProductView::selectRaw('COALESCE(referer_url, "Direct / app") as referer_url, COUNT(*) as views')
            ->whereHas('product', fn($q) => $q->where('vendor_id', $vendor->id))
            ->groupByRaw('COALESCE(referer_url, "Direct / app")')
            ->orderByDesc('views')
            ->limit(10)
            ->get();

        return response()->json($referrers);
    } catch (\Exception $e) {
        \Log::error('referrerStats error: '.$e->getMessage());
        return response()->json(['error' => 'Internal server error'], 500);
    }
}


   public function viewsVsPurchases(Request $request)
{
    try {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

        $products = Product::query()
            ->where('vendor_id', $vendor->id)
            ->withCount('views') 
            ->addSelect([
                'orders_distinct' => OrderItem::selectRaw('COUNT(DISTINCT order_id)')
                    ->whereColumn('order_items.product_id', 'products.id')
                    ->where('order_items.vendor_id', $vendor->id),
            ])
            ->get(['id','name']);

        $stats = $products->map(function ($p) {
            $views  = (int) $p->views_count;
            $orders = (int) $p->orders_distinct;
            return [
                'product_id'      => $p->id,
                'name'            => $p->name,
                'views'           => $views,
                'orders'          => $orders,
                'conversion_rate' => $views > 0 ? round(($orders / $views) * 100, 2) : 0,
            ];
        });

        return response()->json($stats);
    } catch (\Exception $e) {
        \Log::error('viewsVsPurchases error: '.$e->getMessage());
        return response()->json(['error' => 'Internal server error'], 500);
    }
}


    public function lowViewedProducts(Request $request)
    {
        try {
            $vendor = $request->user()->vendor;
            if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

            $thresholdDate = now()->subDays(14);

            $products = Product::where('vendor_id', $vendor->id)
                ->whereDoesntHave('views', fn($q) => $q->where('created_at', '>=', $thresholdDate))
                ->get(['id','name','slug','status']);

            return response()->json($products);
        } catch (\Exception $e) {
            Log::error('lowViewedProducts error: '.$e->getMessage());
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    public function viewsByDay(Request $request)
    {
        try {
            $vendor = $request->user()->vendor;
            if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

            $days = (int) $request->query('days', 7);

            $views = ProductView::selectRaw('DATE(created_at) as date, COUNT(*) as views')
    ->whereHas('product', fn($q) => $q->where('vendor_id', $vendor->id))
    ->where('created_at', '>=', now()->subDays($days))
    ->groupByRaw('DATE(created_at)')
    ->orderBy('date', 'asc')
    ->get()
    ->map(fn($view) => [
        'date'  => $view->date,  
        'views' => (int) $view->views,
    ]);


            return response()->json($views);
        } catch (\Exception $e) {
            Log::error('viewsByDay error: '.$e->getMessage());
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

  public function mostViewedProducts(Request $request)
{
    try {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

        $products = Product::where('vendor_id', $vendor->id)
            ->withCount('views')             
            ->orderByDesc('views_count')
            ->limit(10)
            ->get(['id','name']);           

        return response()->json($products);
    } catch (\Exception $e) {
        \Log::error('mostViewedProducts error: '.$e->getMessage());
        return response()->json(['error' => 'Internal server error'], 500);
    }
}

public function orderStats(Request $request)
{
    try {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

        
        $totalOrders = SellerOrder::where('vendor_id', $vendor->id)->count();
        $pendingOrders = SellerOrder::where('vendor_id', $vendor->id)
            ->whereIn('status', ['pending', 'processing'])  
            ->count();
        $shippedOrders = SellerOrder::where('vendor_id', $vendor->id)->where('status', 'shipped')->count();
        $deliveredOrders = SellerOrder::where('vendor_id', $vendor->id)->where('status', 'delivered')->count();
        $canceledOrders = SellerOrder::where('vendor_id', $vendor->id)->where('status', 'canceled')->count();

        
        $totalRevenue = (float) OrderItem::whereIn('order_id', function($query) use ($vendor) {
            $query->select('id')
                  ->from('seller_orders')
                  ->where('vendor_id', $vendor->id)
                  ->whereIn('status', ['shipped', 'delivered', 'processing']); 
        })->sum('total_price');

        
        return response()->json([
            'total_orders'     => $totalOrders,
            'pending_orders'   => $pendingOrders,
            'shipped_orders'   => $shippedOrders,
            'delivered_orders' => $deliveredOrders,
            'canceled_orders'  => $canceledOrders,
            'total_revenue'    => $totalRevenue,
        ]);
    } catch (\Exception $e) {
        Log::error('orderStats error: '.$e->getMessage());
        return response()->json(['error' => 'Internal server error'], 500);
    }
}



    public function salesByDay(Request $request)
    {
        try {
            $vendor = $request->user()->vendor;
            if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

            $days = (int) $request->query('days', 30);
            $sales = OrderItem::selectRaw('DATE(created_at) as date, COUNT(*) as items, SUM(total_price) as revenue')
                ->where('vendor_id', $vendor->id)
                ->where('created_at', '>=', now()->subDays($days))
                ->groupByRaw('DATE(created_at)')
                ->orderBy('date', 'asc')
                ->get()
                ->map(fn($row) => [
                    'date'    => $row->date,
                    'orders'  => (int) $row->items,
                    'revenue' => (float) $row->revenue,
                ]);

            return response()->json($sales);
        } catch (\Exception $e) {
            Log::error('salesByDay error: '.$e->getMessage());
            return response()->json(['error'=>'Internal server error'], 500);
        }
    }

    public function topSellingProducts(Request $request)
    {
        try {
            $vendor = $request->user()->vendor;
            if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

            $products = OrderItem::select('product_id', 'product_name')
                ->selectRaw('COUNT(*) as total_orders, SUM(quantity) as total_quantity, SUM(total_price) as total_revenue')
                ->where('vendor_id', $vendor->id)
                ->groupBy('product_id', 'product_name')
                ->orderByDesc(DB::raw('SUM(quantity)'))
                ->limit(10)
                ->get()
                ->map(fn($p) => [
                    'product_id'     => $p->product_id,
                    'product_name'   => $p->product_name,
                    'total_orders'   => (int) $p->total_orders,
                    'total_quantity' => (int) $p->total_quantity,
                    'total_revenue'  => (float) $p->total_revenue,
                ]);

            return response()->json($products);
        } catch (\Exception $e) {
            Log::error('topSellingProducts error: '.$e->getMessage());
            return response()->json(['error'=>'Internal server error'], 500);
        }
    }
    public function ordersByDay(Request $request)
{
    try {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

        $days = (int) $request->query('days', 30); 

        
        $orders = SellerOrder::selectRaw('DATE(created_at) as date, COUNT(*) as orders')
            ->where('vendor_id', $vendor->id)
            ->where('created_at', '>=', now()->subDays($days)) 
            ->groupByRaw('DATE(created_at)')
            ->orderBy('date', 'asc')
            ->get()
            ->map(fn($order) => [
                'date'   => $order->date,
                'orders' => (int) $order->orders, 
            ]);

        return response()->json($orders);
    } catch (\Exception $e) {
        Log::error('ordersByDay error: '.$e->getMessage());
        return response()->json(['error' => 'Internal server error'], 500);
    }
}

}
