<?php

namespace App\Http\Controllers\Buyer;



use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Wishlist;
use App\Models\Product;

class WishlistController extends Controller
{
    /**
     * GET /wishlist
     * Optional: ?with_products=1 to include minimal product cards (with 1 cover image).
     * Response:
     *  { ids: [..], products?: [...] }
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $ids = Wishlist::where('user_id', $user->id)
            ->orderByDesc('id')
            ->pluck('product_id');

        if ($request->boolean('with_products')) {
            $products = Product::query()
                ->with(['images' => function ($q) {
                    $q->orderByDesc('is_primary')
                      ->orderBy('sort_order')
                      ->orderBy('id');
                }])
                ->whereIn('id', $ids)
                ->get();

            return response()->json([
                'ids'      => $ids->values(),
                'products' => $products,
            ]);
        }

        return response()->json([
            'ids' => $ids->values(),
        ]);
    }

    /**
     * POST /wishlist/{product}
     * Adds (idempotent). Returns { ok: true, product_id }
     */
    public function store(Request $request, Product $product)
    {
        $user = $request->user();

        Wishlist::firstOrCreate([
            'user_id'    => $user->id,
            'product_id' => $product->id,
        ]);

        return response()->json([
            'ok'         => true,
            'product_id' => $product->id,
        ], 201);
    }

    /**
     * DELETE /wishlist/{product}
     * Removes if exists. Returns { ok: true, product_id }
     */
    public function destroy(Request $request, Product $product)
    {
        $user = $request->user();

        Wishlist::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->delete();

        return response()->json([
            'ok'         => true,
            'product_id' => $product->id,
        ]);
    }
}
