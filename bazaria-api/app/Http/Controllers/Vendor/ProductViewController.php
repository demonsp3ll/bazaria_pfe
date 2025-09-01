<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonPeriod;
use App\Models\Product;
use App\Models\ProductView;

class ProductViewController extends Controller
{
    public function index(Request $request, Product $product)
    {
        $user = $request->user();

        if (!$user || !$user->vendor || $user->vendor->id !== $product->vendor_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $views = ProductView::where('product_id', $product->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json($views);
    }

    public function topViewed(Request $request)
    {
        $vendor = $request->user()->vendor;

        if (!$vendor) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $limit = max(1, (int) $request->query('limit', 10));

        $products = Product::withCount('views')
            ->where('vendor_id', $vendor->id)
            ->orderByDesc('views_count')
            ->take($limit)
            ->get();

        return response()->json($products);
    }


    public function viewsChart(Request $request)
    {
        $vendor = $request->user()->vendor;

        if (!$vendor) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $days  = max(1, min(90, (int) $request->query('days', 7)));
        $since = now()->subDays($days)->startOfDay();

        $productId = $request->query('product_id');
        if ($productId) {
            $owns = Product::where('vendor_id', $vendor->id)->where('id', $productId)->exists();
            if (!$owns) return response()->json(['message' => 'Unauthorized'], 403);
        }

        $q = ProductView::selectRaw('DATE(created_at) AS date, COUNT(*) AS views')
            ->where('created_at', '>=', $since);

        if ($productId) {
            $q->where('product_id', $productId);
        } else {
            $q->whereHas('product', fn ($qq) => $qq->where('vendor_id', $vendor->id));
        }

        $rows = $q->groupBy('date')->orderBy('date')->get()->keyBy('date');

        $series = [];
        foreach (CarbonPeriod::create($since, now()->startOfDay()) as $day) {
            $d = $day->toDateString();
            $series[] = ['date' => $d, 'views' => (int) ($rows[$d]->views ?? 0)];
        }

        return response()->json($series);
    }


    public function insights(Request $request, Product $product)
    {
        $user = $request->user();
        if (!$user || !$user->vendor || $user->vendor->id !== $product->vendor_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $days  = max(1, min(90, (int) $request->query('days', 30)));
        $since = now()->subDays($days)->startOfDay();
        $vendorId = $user->vendor->id;

        $viewsTotal = ProductView::where('product_id', $product->id)
            ->where('created_at', '>=', $since)
            ->count();

        $viewRows = ProductView::selectRaw('DATE(created_at) as date, COUNT(*) as views')
            ->where('product_id', $product->id)
            ->where('created_at', '>=', $since)
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $viewsByDay = [];
        foreach (CarbonPeriod::create($since, now()->startOfDay()) as $day) {
            $d = $day->toDateString();
            $viewsByDay[] = ['date' => $d, 'views' => (int) ($viewRows[$d]->views ?? 0)];
        }

        $orderBase = DB::table('order_items')
            ->join('seller_orders', 'seller_orders.id', '=', 'order_items.seller_order_id')
            ->where('seller_orders.vendor_id', $vendorId)
            ->where('order_items.product_id', $product->id)
            ->where('order_items.created_at', '>=', $since);

        $ordersCount = (clone $orderBase)
            ->distinct('seller_orders.id')
            ->count('seller_orders.id');

         $revenueSum = (clone $orderBase)
           ->selectRaw('SUM(COALESCE(order_items.total_price, order_items.quantity * order_items.unit_price, 0)) AS revenue')
          ->value('revenue');

        return response()->json([
            'views'        => (int) $viewsTotal,
            'orders'       => (int) $ordersCount,
            'revenue'      => number_format((float) $revenueSum, 2, '.', ''),
            'days'         => $days,
            'views_by_day' => $viewsByDay,
        ]);
    }
}
