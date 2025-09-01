<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CouponEvaluator
{
    /**
     * Evaluate a coupon against a cart-like list of items.
     *
     * @param Coupon $coupon
     * @param int $userId
     * @param string $currency      Cart/order currency (e.g. 'MAD')
     * @param array<int,array> $items Each: ['id'=>int|null,'product_id'=>int,'vendor_id'=>int,'category_id'=>int|null,'qty'=>int,'unit_price'=>float]
     * @param float $orderSubtotal
     * @return array{valid:bool,discount:float,currency:string,breakdown:array,reason:?string}
     */
    public function evaluateForCart(Coupon $coupon, int $userId, string $currency, array $items, float $orderSubtotal): array
    {

        $now = now();
        if ($coupon->status !== 'active') {
            return $this->fail('Coupon inactive');
        }
        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            return $this->fail('Coupon not started');
        }
        if ($coupon->ends_at && $coupon->ends_at->isPast()) {
            return $this->fail('Coupon expired');
        }


        if ($coupon->usage_limit) {
            $totalUses = CouponRedemption::where('coupon_id', $coupon->id)->count();
            if ($totalUses >= $coupon->usage_limit) {
                return $this->fail('Usage limit reached');
            }
        }
        if ($coupon->usage_limit_per_user) {
            $userUses = CouponRedemption::where('coupon_id', $coupon->id)->where('user_id', $userId)->count();
            if ($userUses >= $coupon->usage_limit_per_user) {
                return $this->fail('Per-user limit reached');
            }
        }


        if ($coupon->type === 'fixed' && $coupon->currency && mb_strtoupper($coupon->currency) !== mb_strtoupper($currency)) {
            return $this->fail('Currency mismatch');
        }


        if ($coupon->min_order_amount && $orderSubtotal < $coupon->min_order_amount) {
            return $this->fail('Minimum order not met');
        }


        $eligible = $this->filterEligibleItems($coupon, $items);
        if ($eligible->isEmpty()) {
            return $this->fail('No eligible items');
        }

        $eligibleSubtotal = (float) $eligible->sum(fn ($it) => $it['qty'] * $it['unit_price']);


        $discount = 0.0;
        if ($coupon->type === 'percent') {
            $discount = $eligibleSubtotal * ($coupon->value / 100);
            if ($coupon->max_discount_amount) {
                $discount = min($discount, $coupon->max_discount_amount);
            }
        } else {
            $discount = min($coupon->value, $eligibleSubtotal);
        }


        $breakdown = [];
        if ($discount > 0.0 && $eligibleSubtotal > 0.0) {
            foreach ($eligible as $it) {
                $line = $it['qty'] * $it['unit_price'];
                $share = $line > 0 ? ($line / $eligibleSubtotal) : 0;
                $breakdown[] = [
                    'cart_item_id' => $it['id'] ?? null,
                    'product_id'   => $it['product_id'],
                    'amount'       => round($discount * $share, 2),
                ];
            }

            $delta = round($discount - array_sum(array_column($breakdown, 'amount')), 2);
            if ($delta !== 0.0 && isset($breakdown[0])) {
                $breakdown[0]['amount'] = round($breakdown[0]['amount'] + $delta, 2);
            }
        }

        return [
            'valid'     => $discount > 0.0,
            'discount'  => round($discount, 2),
            'currency'  => $coupon->type === 'fixed' && $coupon->currency ? $coupon->currency : $currency,
            'breakdown' => $breakdown,
            'reason'    => $discount > 0.0 ? null : 'No discount',
        ];
    }

    /** @param array<int,array> $items */
    protected function filterEligibleItems(Coupon $coupon, array $items): Collection
    {
        $col = collect($items);

        return match ($coupon->applies_to) {
            'product' => $col->filter(function ($it) use ($coupon) {
                static $productIds;
                $productIds ??= $coupon->products()->pluck('products.id')->all();
                return in_array($it['product_id'], $productIds, true);
            }),
            'category' => $col->filter(function ($it) use ($coupon) {
                static $categoryIds;
                $categoryIds ??= $coupon->categories()->pluck('categories.id')->all();
                return $it['category_id'] && in_array($it['category_id'], $categoryIds, true);
            }),
            'vendor' => $col->filter(function ($it) use ($coupon) {
                static $vendorIds;
                $vendorIds ??= $coupon->vendors()->pluck('vendors.id')->all();
                return in_array($it['vendor_id'], $vendorIds, true);
            }),
            default => $col,
        };
    }

    private function fail(string $reason): array
    {
        return ['valid' => false, 'discount' => 0.0, 'currency' => '', 'breakdown' => [], 'reason' => $reason];
    }
}
