<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductView;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductViewController extends Controller
{
    public function index()
    {
        $views = ProductView::with(['product:id,name', 'product.vendor:id,user_id'])
            ->orderByDesc('created_at')
            ->paginate(30);

        return response()->json($views);
    }

    public function statsByDate()
    {
        $views = ProductView::selectRaw('DATE(created_at) as date, COUNT(*) as views')
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->limit(30)
            ->get();

        return response()->json($views);
    }

    public function topProducts()
    {
        $products = Product::withCount('views')
            ->orderByDesc('views_count')
            ->limit(20)
            ->get(['id', 'name']);

        return response()->json($products);
    }
}
