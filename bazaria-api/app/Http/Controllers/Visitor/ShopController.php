<?php


namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Vendor;
use App\Models\VendorSlugRedirect;
use App\Models\Product;

class ShopController extends Controller
{
    
    public function index(Request $req)
    {
        $q    = trim((string) $req->query('q', ''));
        $sort = $req->query('sort', 'recent');
        $per  = max(1, min((int) $req->query('per_page', 12), 48)); 

        $vendors = Vendor::query()
            ->approved()
            ->when($q, fn ($qq) => $qq->search($q))
            ->select([
                'id','shop_name','shop_slug','shop_logo','shop_banner',
                'seo_title','seo_description','followers_count','status','approved_at',
            ])
            ->when(
                $sort === 'followers',
                fn ($qq) => $qq->orderByDesc('followers_count')->orderByDesc('id'),
                fn ($qq) => $qq->latest('id')
            )
            ->paginate($per);

        
        $vendors->getCollection()->transform(function ($v) {
            $arr = $v->toArray();
            $arr['logo_url']    = $v->logo_url ?? null;
            $arr['banner_url']  = $v->banner_url ?? null;
            $arr['public_url']  = '/shop/'.$v->shop_slug;
            $arr['is_approved'] = strtolower((string) ($v->status ?? '')) === 'approved';
            return $arr;
        });

        return response()->json($vendors);
    }

    
    public function show(Request $req, string $slug)
    {
        
        $redir = VendorSlugRedirect::where('old_slug', $slug)->latest('id')->first();
        if ($redir && $redir->vendor && $redir->vendor->is_approved) {
            $vendor = Vendor::approved()
                ->where('id', $redir->vendor_id)
                ->select([
                    'id','user_id','shop_name','shop_slug','shop_description',
                    'shop_logo','shop_banner','theme','social_links',
                    'shipping_policy','return_policy',
                    'seo_title','seo_description',
                    'followers_count','is_vacation','vacation_message',
                    'created_at','status','approved_at',
                ])->first();
            return response()->json($this->serializePublic($vendor) + [
                'canonical_slug' => $vendor?->shop_slug, 
            ]);
        }

        $vendor = Vendor::approved()
            ->where('shop_slug', $slug)
            ->select([
                'id','user_id','shop_name','shop_slug','shop_description',
                'shop_logo','shop_banner','theme','social_links',
                'shipping_policy','return_policy',
                'seo_title','seo_description',
                'followers_count','is_vacation','vacation_message',
                'created_at','status','approved_at',
            ])
            ->first();

        if (!$vendor) {
            return response()->json(['message' => 'Shop not found'], 404);
        }

        return response()->json($this->serializePublic($vendor));
    }

    
    public function products(Request $req, string $slug)
{
    $vendor = Vendor::approved()->where('shop_slug', $slug)->first();
    if (!$vendor) return response()->json(['message' => 'Shop not found'], 404);

    $sort       = $req->query('sort', 'latest');
    $per        = max(1, min((int) $req->query('per_page', 12), 48));
    $inStock    = (int) $req->query('in_stock', 0);
    $categoryId = $req->query('category_id');
    $categoryId = is_null($categoryId) || $categoryId === '' || !is_numeric($categoryId)
        ? null
        : (int) $categoryId;

    $q = Product::query()
        ->where('vendor_id', $vendor->id)
        ->where('status', 'active')
        ->with([
            'images' => fn ($iq) => $iq->where('media_type', 'image')
                ->orderByDesc('is_primary')
                ->orderBy('sort_order'),
        ])
        ->select([
            'products.id','products.vendor_id','products.category_id','products.name',
            'products.slug','products.short_description',
        ])
        ->selectRaw('(
            SELECT pv.price
            FROM product_variants pv
            WHERE pv.product_id = products.id
              AND pv.is_active = 1
              AND pv.deleted_at IS NULL
              AND pv.price > 0
            ORDER BY pv.price ASC
            LIMIT 1
        ) AS min_variant_price')
        ->when($inStock, function ($qq) {
            $qq->whereExists(function ($sq) {
                $sq->from('product_variants as pv')
                    ->whereColumn('pv.product_id', 'products.id')
                    ->where('pv.is_active', 1)
                    ->whereNull('pv.deleted_at')
                    ->where('pv.stock_quantity', '>', 0);
            });
        })
        ->when($categoryId, fn ($qq) => $qq->where('category_id', $categoryId));

    switch ($sort) {
        case 'price_asc':
            $q->orderBy('min_variant_price')->orderByDesc('products.id');
            break;
        case 'price_desc':
            $q->orderByDesc('min_variant_price')->orderByDesc('products.id');
            break;
        case 'popular':
            if (Schema::hasTable('product_views')) {
                $q->selectSub(
                    DB::table('product_views')
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('product_views.product_id', 'products.id'),
                    'views_count'
                )->orderByDesc('views_count')->orderByDesc('products.id');
            } else {
                $q->orderByDesc('products.id');
            }
            break;
        default:
            $q->latest('products.id');
    }

    return response()->json($q->paginate($per));
}


    

    private function serializePublic($vendor): array
    {
        if (!$vendor) return [];

        $base = $vendor->only([
            'id','user_id','shop_name','shop_slug','shop_description',
            'shop_logo','shop_banner','theme','social_links',
            'shipping_policy','return_policy',
            'seo_title','seo_description',
            'followers_count','is_vacation','vacation_message',
            'created_at','status','approved_at',
        ]);

        return $base + [
            'logo_url'    => $vendor->logo_url ?? null,
            'banner_url'  => $vendor->banner_url ?? null,
            'public_url'  => '/shop/'.$vendor->shop_slug,
            'is_approved' => strtolower((string) ($vendor->status ?? '')) === 'approved',
        ];
    }
}
