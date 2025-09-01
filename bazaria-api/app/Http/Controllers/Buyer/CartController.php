<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;

class CartController extends Controller
{
    /** Return the current buyer cart with items + subtotal */
    public function index(Request $request)
    {
        $user = $request->user();

        $cart = Cart::firstOrCreate(
            ['user_id' => $user->id],
            ['currency' => 'MAD']
        )->load('items');

        return response()->json([
            'cart' => [
                'id'       => $cart->id,
                'currency' => $cart->currency,
                'subtotal' => number_format($cart->subtotal, 2, '.', ''),
                'items'    => $cart->items,
            ],
        ]);
    }

    /** Add or increase a variant in cart (upsert) */
    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'variant_id' => ['required','integer','exists:product_variants,id'],
            'quantity'   => ['required','integer','min:1'],
        ]);

        return DB::transaction(function () use ($user, $data) {
            $cart = Cart::firstOrCreate(
                ['user_id' => $user->id],
                ['currency' => 'MAD']
            );

            $variant = ProductVariant::with(['product:id,vendor_id,name,slug'])
                ->lockForUpdate()
                ->findOrFail($data['variant_id']);

            if (!$variant->is_active) {
                return response()->json(['message' => 'Variant is inactive.'], 422);
            }
            if ((int) $variant->stock_quantity <= 0) {
                return response()->json(['message' => 'Variant out of stock.'], 422);
            }

            
            $item = CartItem::where('cart_id', $cart->id)
                ->where('variant_id', $variant->id)
                ->first();

            $requested = (int) $data['quantity'];
            $current   = (int) ($item?->quantity ?? 0);
            $available = (int) $variant->stock_quantity;

            $newQty = min($current + $requested, $available);
            if ($newQty <= 0) {
                return response()->json(['message' => 'Quantity invalid.'], 422);
            }

            $unit = (float) $variant->price;
            $total = round($unit * $newQty, 2);

            if ($item) {
                $item->quantity    = $newQty;
                $item->unit_price  = $unit;  
                $item->total_price = $total;
                $item->save();
            } else {
                $product = $variant->product;
                CartItem::create([
                    'cart_id'            => $cart->id,
                    'product_id'         => $variant->product_id,
                    'variant_id'         => $variant->id,
                    'vendor_id'          => $product->vendor_id,
                    'product_name'       => $product->name,
                    'product_sku'        => $product->slug ?? ('product-'.$product->id),
                    'variant_sku'        => $variant->sku,
                    'product_attributes' => $variant->attributes ?? null,
                    'quantity'           => $newQty,
                    'unit_price'         => $unit,
                    'total_price'        => $total,
                ]);
            }

            $cart->load('items');
            return response()->json([
                'message' => 'Added to cart',
                'cart' => [
                    'id'       => $cart->id,
                    'currency' => $cart->currency,
                    'subtotal' => number_format($cart->subtotal, 2, '.', ''),
                    'items'    => $cart->items,
                ],
            ], 201);
        });
    }

    /** Update quantity for a cart item (set) */
    public function updateItem(Request $request, int $id)
    {
        $user = $request->user();

        $data = $request->validate([
            'quantity' => ['required','integer'],
        ]);

        return DB::transaction(function () use ($user, $id, $data) {
            $cart = Cart::firstOrCreate(
                ['user_id' => $user->id],
                ['currency' => 'MAD']
            );

            $item = CartItem::where('cart_id', $cart->id)->lockForUpdate()->findOrFail($id);

            if ($data['quantity'] <= 0) {
                $item->delete();
            } else {
                
                $available = $item->variant_id
                    ? (int) (ProductVariant::find($item->variant_id)?->stock_quantity ?? 0)
                    : PHP_INT_MAX;

                $newQty = min((int)$data['quantity'], max(0, $available));

                if ($newQty <= 0) {
                    $item->delete();
                } else {
                    $item->quantity    = $newQty;
                    $item->total_price = round(((float)$item->unit_price) * $newQty, 2);
                    $item->save();
                }
            }

            $cart->load('items');
            return response()->json([
                'message' => 'Cart updated',
                'cart' => [
                    'id'       => $cart->id,
                    'currency' => $cart->currency,
                    'subtotal' => number_format($cart->subtotal, 2, '.', ''),
                    'items'    => $cart->items,
                ],
            ]);
        });
    }

    /** Remove a single cart item */
    public function destroyItem(Request $request, int $id)
    {
        $user = $request->user();

        $cart = Cart::firstOrCreate(
            ['user_id' => $user->id],
            ['currency' => 'MAD']
        );

        CartItem::where('cart_id', $cart->id)->where('id', $id)->delete();

        $cart->load('items');
        return response()->json([
            'message' => 'Item removed',
            'cart' => [
                'id'       => $cart->id,
                'currency' => $cart->currency,
                'subtotal' => number_format($cart->subtotal, 2, '.', ''),
                'items'    => $cart->items,
            ],
        ]);
    }

    /** Clear entire cart */
    public function clear(Request $request)
    {
        $user = $request->user();

        $cart = Cart::firstOrCreate(
            ['user_id' => $user->id],
            ['currency' => 'MAD']
        );

        CartItem::where('cart_id', $cart->id)->delete();

        $cart->load('items');
        return response()->json([
            'message' => 'Cart cleared',
            'cart' => [
                'id'       => $cart->id,
                'currency' => $cart->currency,
                'subtotal' => number_format($cart->subtotal, 2, '.', ''),
                'items'    => $cart->items,
            ],
        ]);
    }
}
