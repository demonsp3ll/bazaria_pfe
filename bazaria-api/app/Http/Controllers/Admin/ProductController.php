<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\User;
use App\Notifications\SimpleDbNotification;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $perPage  = min(100, max(1, (int)$request->query('per_page', 20)));
        $qText    = trim((string)$request->query('q', ''));
        $vendorId = (int)$request->query('vendor_id', 0);
        $status   = trim((string)$request->query('status', ''));
        $from     = trim((string)$request->query('from', ''));
        $to       = trim((string)$request->query('to', ''));
        $include  = strtolower((string)$request->query('include', ''));

        $q = Product::query()
            ->withoutGlobalScopes()
            ->with(['vendor:id,shop_name,user_id', 'vendor.user:id,first_name,last_name,email'])
            ->withMin('variants as price', 'price');

        if ($include === 'trashed') {
            $q->onlyTrashed();
        } elseif ($include === 'all') {
            $q->withTrashed();
        }

        if ($qText !== '') {
            $like = '%'.$qText.'%';
            $q->where(function ($w) use ($like) {
                $w->where('products.name', 'like', $like)
                  ->orWhere('products.slug', 'like', $like)
                  ->orWhereHas('variants', fn($v) => $v->where('sku', 'like', $like));
            });
        }

        if ($vendorId > 0) $q->where('vendor_id', $vendorId);
        if ($status !== '') $q->where('status', $status);
        if ($from !== '') $q->whereDate('products.created_at', '>=', $from);
        if ($to   !== '') $q->whereDate('products.created_at', '<=', $to);

        $q->orderByDesc('products.created_at');

        $paginated = $q->paginate($perPage)->through(function ($p) {
            $person = $p->vendor?->user;
            $full   = trim(($person?->first_name ?? '').' '.($person?->last_name ?? ''));
            return [
                'id'          => $p->id,
                'vendor_id'   => $p->vendor_id,
                'name'        => $p->name,
                'slug'        => $p->slug,
                'status'      => $p->status,
                'created_at'  => $p->created_at,
                'vendor_name' => $full !== '' ? $full : ($person?->email ?? null),
                'shop_name'   => $p->vendor?->shop_name,
                'price'       => $p->price,
            ];
        });

        return response()->json($paginated);
    }

    public function show(string $idOrSlug)
    {
        $product = Product::withoutGlobalScopes()
            ->withTrashed()
            ->where(function ($w) use ($idOrSlug) {
                $w->where('products.id', $idOrSlug)
                  ->orWhere('products.slug', $idOrSlug);
            })
            ->withCount([
                'items as orders_count' => fn ($q) =>
                    $q->whereHas('order', fn ($oq) => $oq->where('payment_status', 'paid')),
            ])->withSum([
  'items as revenue_amount' => fn ($q) =>
      $q->whereHas('order', fn ($oq) => $oq->whereNotNull('paid_at')),
], 'total_price')


            ->with([
                'images' => fn($q) => $q->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id'),
                'variants',
                'category',
                'tags',
                'vendor.user:id,first_name,last_name,email',
            ])
            ->first();

        if (!$product) return response()->json(['message' => 'Product not found'], 404);

        $payload = $product->toArray();
        $payload['vendor'] = [
            'id'        => $product->vendor->id ?? null,
            'shop_name' => $product->vendor->shop_name ?? null,
            'user'      => $product->vendor?->user ? [
                'id'         => $product->vendor->user->id,
                'first_name' => $product->vendor->user->first_name,
                'last_name'  => $product->vendor->user->last_name,
                'email'      => $product->vendor->user->email,
            ] : null,
        ];

        return response()->json($payload);
    }

    public function moderate(int $id, Request $request)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['draft','pending','active','rejected','suspended'])],
            'note'   => ['nullable','string','max:1000'],
        ]);

        $product = Product::find($id);
        if (!$product) return response()->json(['message' => 'Product not found'], 404);

        $old = (string) $product->status;
        $product->status = $data['status'];

        if (Schema::hasColumn('products', 'moderation_note')) $product->moderation_note = $data['note'] ?? null;
        if (Schema::hasColumn('products', 'moderated_by'))   $product->moderated_by   = optional($request->user())->id;
        if (Schema::hasColumn('products', 'moderated_at'))   $product->moderated_at   = now();

        $product->save();

        $vendor = Vendor::select('id','user_id','shop_name')->find($product->vendor_id);
        $vendorUser = $vendor ? User::find($vendor->user_id) : null;
        if ($vendorUser) {
            try {
                $vendorUser->notify(new SimpleDbNotification([
                    'kind'        => 'product.moderated',
                    'title'       => 'Product moderation update',
                    'product_id'  => $product->id,
                    'status'      => $product->status,
                    'note'        => $data['note'] ?? null,
                ]));
            } catch (\Throwable $e) {}
        }

        return response()->json([
            'message' => 'Product status updated',
            'product' => $product,
            'previous_status' => $old,
        ]);
    }

    public function search(Request $request)
    {
        $data = $request->validate([
            'q'            => ['nullable','string','max:255'],
            'vendor_id'    => ['nullable','integer','min:1'],
            'status'       => ['nullable', Rule::in(['draft','pending','active','rejected','suspended'])],
            'category_id'  => ['nullable','integer','min:1'],
            'is_featured'  => ['nullable','in:0,1'],
            'from'         => ['nullable','date_format:Y-m-d'],
            'to'           => ['nullable','date_format:Y-m-d'],
            'views_min'    => ['nullable','integer','min:0'],
            'views_max'    => ['nullable','integer','min:0'],
            'rating_min'   => ['nullable','numeric','min:0','max:5'],
            'price_min'    => ['nullable','numeric','min:0'],
            'price_max'    => ['nullable','numeric','min:0'],
            'per_page'     => ['nullable','integer','min:1','max:100'],
            'page'         => ['nullable','integer','min:1'],
            'include'      => ['nullable','in:all,trashed'],
        ]);

        $perPage    = (int)($data['per_page'] ?? 20);
        $qText      = trim((string)($data['q'] ?? ''));
        $vendorId   = (int)($data['vendor_id'] ?? 0);
        $status     = (string)($data['status'] ?? '');
        $categoryId = (int)($data['category_id'] ?? 0);
        $isFeatured = $data['is_featured'] ?? null;
        $from       = (string)($data['from'] ?? '');
        $to         = (string)($data['to'] ?? '');
        $viewsMin   = isset($data['views_min']) ? (int)$data['views_min'] : null;
        $viewsMax   = isset($data['views_max']) ? (int)$data['views_max'] : null;
        $ratingMin  = isset($data['rating_min']) ? (float)$data['rating_min'] : null;
        $priceMin   = isset($data['price_min']) ? (float)$data['price_min'] : null;
        $priceMax   = isset($data['price_max']) ? (float)$data['price_max'] : null;
        $include    = strtolower((string)($data['include'] ?? ''));

        $hasAnyFilter =
            $qText !== '' || $vendorId > 0 || $status !== '' || $categoryId > 0 ||
            in_array($isFeatured, ['0','1'], true) || $from !== '' || $to !== '' ||
            $viewsMin !== null || $viewsMax !== null || $ratingMin !== null ||
            $priceMin !== null || $priceMax !== null;

        if (!$hasAnyFilter) {
            return response()->json(['message' => 'Provide at least one filter.'], 422);
        }

        $hasViews  = Schema::hasColumn('products','views_count');
        $hasRating = Schema::hasColumn('products','avg_rating');

        $q = Product::query()
            ->withoutGlobalScopes()
            ->with(['vendor:id,shop_name,user_id', 'vendor.user:id,first_name,last_name,email'])
            ->withMin('variants as price', 'price');

        if ($include === 'trashed') {
            $q->onlyTrashed();
        } elseif ($include === 'all') {
            $q->withTrashed();
        }

        if ($qText !== '') {
            $like = '%'.$qText.'%';
            $q->where(function ($w) use ($like) {
                $w->where('products.name', 'like', $like)
                  ->orWhere('products.slug', 'like', $like)
                  ->orWhereHas('variants', fn($v) => $v->where('sku', 'like', $like));
            });
        }

        if ($vendorId > 0) $q->where('vendor_id', $vendorId);
        if ($status !== '') $q->where('status', $status);
        if ($categoryId > 0) $q->where('category_id', $categoryId);
        if (in_array($isFeatured, ['0','1'], true)) $q->where('is_featured', $isFeatured === '1');
        if ($from !== '') $q->whereDate('products.created_at', '>=', $from);
        if ($to   !== '') $q->whereDate('products.created_at', '<=', $to);

        if ($hasViews) {
            if ($viewsMin !== null) $q->where('views_count', '>=', $viewsMin);
            if ($viewsMax !== null) $q->where('views_count', '<=', $viewsMax);
        }
        if ($hasRating && $ratingMin !== null) {
            $q->where('avg_rating', '>=', $ratingMin);
        }

        if ($priceMin !== null || $priceMax !== null) {
            $q->whereHas('variants', function ($v) use ($priceMin, $priceMax) {
                if ($priceMin !== null) $v->where('price', '>=', $priceMin);
                if ($priceMax !== null) $v->where('price', '<=', $priceMax);
            });
        }

        $q->orderByDesc('products.created_at');

        $paginated = $q->paginate($perPage)->through(function ($p) use ($hasViews, $hasRating) {
            $person = $p->vendor?->user;
            $full   = trim(($person?->first_name ?? '').' '.($person?->last_name ?? ''));
            return [
                'id'          => $p->id,
                'vendor_id'   => $p->vendor_id,
                'name'        => $p->name,
                'slug'        => $p->slug,
                'status'      => $p->status,
                'category_id' => $p->category_id,
                'is_featured' => (bool)$p->is_featured,
                'created_at'  => $p->created_at,
                'vendor_name' => $full !== '' ? $full : ($person?->email ?? null),
                'shop_name'   => $p->vendor?->shop_name,
                'price'       => $p->price,
                'views_count' => $hasViews  ? $p->views_count : null,
                'avg_rating'  => $hasRating ? $p->avg_rating : null,
            ];
        });

        return response()->json($paginated);
    }
}
