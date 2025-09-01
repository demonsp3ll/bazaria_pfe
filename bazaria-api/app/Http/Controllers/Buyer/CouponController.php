<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Support\CouponEvaluator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CouponController extends Controller
{
    public function preview(Request $r, CouponEvaluator $evaluator)
    {
        $r->validate([
            'code' => ['required','string','max:64'],
        ]);
        $user = $r->user();

        $code = mb_strtoupper($r->code);
        $coupon = Coupon::usableNow()->where('code', $code)->first();
        if (!$coupon) {
            return response()->json(['valid' => false, 'discount' => 0, 'reason' => 'Invalid code'], 200);
        }

        
        $cart = DB::table('carts')->where('user_id', $user->id)->first();
        if (!$cart) {
            return response()->json(['valid' => false, 'discount' => 0, 'reason' => 'Cart empty'], 200);
        }

        $items = DB::table('cart_items')
            ->join('products', 'products.id', '=', 'cart_items.product_id')
            ->selectRaw('cart_items.id as id, cart_items.product_id, cart_items.vendor_id, products.category_id, cart_items.quantity as qty, cart_items.unit_price')
            ->where('cart_items.cart_id', $cart->id)
            ->get()
            ->map(fn($row) => (array) $row)
            ->all();

        if (!$items) {
            return response()->json(['valid' => false, 'discount' => 0, 'reason' => 'Cart empty'], 200);
        }

        $orderSubtotal = array_sum(array_map(fn($it) => $it['qty'] * $it['unit_price'], $items));
        $currency = 'MAD'; 
        if (property_exists($cart, 'currency') && $cart->currency) {
            $currency = $cart->currency;
        }

        $result = $evaluator->evaluateForCart($coupon, $user->id, $currency, $items, $orderSubtotal);

        return response()->json([
            'valid'     => $result['valid'],
            'discount'  => $result['discount'],
            'currency'  => $result['currency'],
            'breakdown' => $result['breakdown'],
            'reason'    => $result['reason'],
            'code'      => $code,
        ]);
    }
}
