<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProductView;
use App\Models\Product;
use Illuminate\Support\Str;

class ProductViewController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id'  => ['required','integer','exists:products,id'],
            'referer_url' => ['nullable','string'],
        ]);

        $userId   = optional($request->user())->id;
        $ip       = $request->ip();
        $ua       = (string) $request->userAgent();
        $viewDate = now()->toDateString();

        
        $ref = $data['referer_url'] ?? $request->headers->get('referer');
        
        $ref = $ref ? Str::limit($ref, 512, '') : null;

        
        $view = ProductView::firstOrCreate(
            [
                'product_id' => $data['product_id'],
                'view_date'  => $viewDate,
                'user_id'    => $userId,
                'ip_address' => $ip,
            ],
            [
                'user_agent'  => $ua,
                'referer_url' => $ref,
            ]
        );

        return response()->json([
            'created' => $view->wasRecentlyCreated,
        ], 201);
    }

    public function topViewed(Request $request)
{
    $days       = max(1, min((int) $request->query('days', 7), 90));
    $limit      = max(1, min((int) $request->query('limit', 12), 50));
    $categoryId = $request->query('category_id');

    $query = Product::query()
        ->whereNotNull('published_at')
        ->whereNull('deleted_at')
        ->where('status', 'active');

    if ($categoryId) {
        $query->where('category_id', $categoryId);
    }

    
    $query->withCount(['views as views_count' => function ($q) use ($days) {
        $q->where('created_at', '>=', now()->subDays($days));
    }]);

    
    $query->with([
        'images' => function ($q) {
            $q->orderByDesc('is_primary')
              ->orderBy('sort_order')
              ->orderBy('id');
        },
        'variants:id,product_id,price,stock_quantity,is_active,sort_order',
    ])->withMin('variants', 'price');

    $products = $query
        ->orderByDesc('views_count')
        ->limit($limit)
        ->get();

    
    $products->transform(function ($p) {
        $p->min_variant_price = $p->variants_min_price; 
        $p->primary_image = optional($p->images)->first(); 
        return $p;
    });

    return response()->json($products);
}


    public function viewsChart(Request $request)
    {
        $days = max(1, min((int) $request->query('days', 7), 90));

        $rows = ProductView::query()
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as views')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json($rows);
    }
}
