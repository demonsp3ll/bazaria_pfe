<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Tag;
class ProductController extends Controller
{
  public function index(Request $request)
{
    $perPage = max(1, min((int) $request->get('per_page', 12), 48));

    $query = Product::query()
        ->withMin(['variants as min_variant_price' => function ($q) {
            $q->where('is_active', 1)->whereNull('deleted_at');
        }], 'price')
        ->where('products.status', 'active')
        ->whereNull('products.deleted_at')
        ->whereNotNull('products.published_at')
        ->with([
            'category',
            'vendor.user:id,first_name,last_name,email',
            'tags',
            'variants',
            'images' => fn($q) => $q->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id'),
        ]);

    
    if ($request->filled('q')) {
        $q = trim((string) $request->q);
        $query->where(function ($qq) use ($q) {
            $qq->where('products.name', 'like', "%{$q}%")
               ->orWhere('products.slug', 'like', "%{$q}%")
               ->orWhere('products.short_description', 'like', "%{$q}%")
               ->orWhere('products.description', 'like', "%{$q}%");
        });
    }

    
    $rawCategory = $request->filled('category') ? trim((string) $request->input('category')) : null;
    $categoryIdParam = $request->filled('category_id') ? (int) $request->input('category_id') : null;

    $categoryId = null;
    $categoryProvided = $request->filled('category_id') || $request->filled('category');

    if ($categoryIdParam) {
        $categoryId = $categoryIdParam;
    } elseif ($rawCategory !== null && $rawCategory !== '') {
        if (ctype_digit($rawCategory)) {
            $categoryId = (int) $rawCategory;
        } else {
            $categoryId = Category::where('slug', $rawCategory)->value('id');
        }
    }

    if ($categoryProvided) {
        if (!$categoryId || !Category::whereKey($categoryId)->exists()) {
            return response()->json(['message' => 'Category not found'], 404);
        }
        $query->where('products.category_id', $categoryId);
    }

    
    if ($request->filled('tags')) {
        $tags = $request->input('tags');
        $slugs = is_array($tags)
            ? array_values(array_filter(array_map('strval', $tags)))
            : array_values(array_filter(array_map('trim', explode(',', (string) $tags))));
        if ($slugs) {
            $tagIds = Tag::whereIn('slug', $slugs)->pluck('id');
            if ($tagIds->count()) {
                $query->whereHas('tags', fn($q) => $q->whereIn('tags.id', $tagIds));
            }
        }
    }

    
    $min = $request->filled('min_price') ? (float) $request->min_price : null;
    $max = $request->filled('max_price') ? (float) $request->max_price : null;
    if ($min !== null || $max !== null) {
        $query->whereHas('variants', function ($q) use ($min, $max) {
            $q->where('is_active', 1)->whereNull('deleted_at');
            if ($min !== null) $q->where('price', '>=', $min);
            if ($max !== null) $q->where('price', '<=', $max);
        });
    }

    
    $sort = trim((string) $request->get('sort', ''));
    if ($sort === 'popular') {
        $query->withCount([
                
                'views as views_30d' => fn($q) => $q->where('created_at', '>=', now()->subDays(30)),
            ])
            ->orderByDesc('views_30d')
            ->orderByDesc('products.published_at')
            ->orderByDesc('products.id');
    } else {
        $query->orderByDesc('products.published_at')
              ->orderByDesc('products.id');
    }

    return response()->json(
        $query->paginate($perPage)->appends($request->query())
    );
}



    public function show(string $idOrSlug)
    {
        $product = Product::query()
            ->where(function ($q) use ($idOrSlug) {
                $q->where('id', $idOrSlug)->orWhere('slug', $idOrSlug);
            })
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->whereNotNull('published_at')
            ->first();

        if (!$product) {
            return response()->json(['message' => 'Product not available.'], 404);
        }

        $product->load([
            'images' => function ($q) {
                $q->orderByDesc('is_primary')
                  ->orderBy('sort_order')
                  ->orderBy('id');
            },
            'variants',
            'category',
            'vendor.user:id,first_name,last_name,email',
            'tags',
        ]);

        return response()->json($product);
    }

public function topSellers(Request $request)
{
    $days     = max(1, min((int) $request->query('days', 7), 90));
    $limit    = max(1, min((int) $request->query('limit', 12), 50));
    $category = $request->query('category_id');

    
    $snapshot = OrderItem::query()
        ->selectRaw('product_id,
                     SUM(quantity) AS units_sold,
                     SUM(order_items.quantity * order_items.unit_price) AS revenue')
        ->whereHas('order', function ($q) use ($days) {
            $q->whereNotIn('status', ['canceled','cancelled','refunded'])
              ->whereRaw('COALESCE(paid_at, created_at) >= ?', [now()->subDays($days)]);
        })
        ->whereNotNull('product_id')
        ->groupBy('product_id')
        ->orderByDesc('units_sold')
        ->limit($limit * 2)
        ->get();

    if ($snapshot->isEmpty()) {
        return response()->json([]);
    }

    
    $products = Product::query()
        ->whereIn('id', $snapshot->pluck('product_id'))
        ->whereNotNull('published_at')
        ->whereNull('deleted_at')
        ->where('status', 'active')
        ->when($category, fn ($q) => $q->where('category_id', $category))
        ->with([
            'primaryImage' => fn ($q) => $q
                ->orderByDesc('is_primary')
                ->orderBy('sort_order')
                ->orderBy('id'),
            'images' => fn ($q) => $q
                ->orderByDesc('is_primary')
                ->orderBy('sort_order')
                ->orderBy('id'),
            
            'variants:id,product_id,price,stock_quantity,is_active,sort_order',
        ])
        
        ->withMin('variants', 'price')
        ->get()
        ->keyBy('id');

    
    $out = [];
    foreach ($snapshot as $row) {
        $p = $products->get($row->product_id);
        if (!$p) continue;

        
        if ($p->relationLoaded('primaryImage') && $p->primaryImage) {
            $p->primaryImage->image_url = $p->primaryImage->image_url;
        }
        if ($p->relationLoaded('images')) {
            $p->images->each(fn ($img) => $img->image_url = $img->image_url);
        }

        
        $p->setAttribute('min_variant_price', (float) ($p->variants_min_price ?? 0));

        $p->setAttribute('units_sold', (int) $row->units_sold);
        $p->setAttribute('revenue', (float) $row->revenue);

        $out[] = $p;
        if (count($out) >= $limit) break;
    }

    return response()->json($out);
}


}
