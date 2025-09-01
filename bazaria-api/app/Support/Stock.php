<?php

namespace App\Support;

use App\Models\StockMovement;
use App\Models\ProductVariant;

class Stock
{
    public static function move(ProductVariant $variant, int $delta, string $action, array $ctx = []): StockMovement
    {

        $balanceAfter = $ctx['balance_after'] ?? ($variant->stock_quantity + $delta);

        return StockMovement::create([
            'variant_id'      => $variant->id,
            'product_id'      => $variant->product_id,
            'vendor_id'       => $variant->product->vendor_id ?? null,
            'delta'           => $delta,
            'balance_after'   => $balanceAfter,
            'order_id'        => $ctx['order_id']        ?? null,
            'seller_order_id' => $ctx['seller_order_id'] ?? null,
            'order_item_id'   => $ctx['order_item_id']   ?? null,
            'action'          => $action,
            'reason'          => $ctx['reason']          ?? null,
            'caused_by'       => $ctx['caused_by']       ?? null,
        ]);
    }
}
