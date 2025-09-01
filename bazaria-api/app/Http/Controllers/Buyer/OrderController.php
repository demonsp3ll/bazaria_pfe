<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SellerOrder;
use App\Models\ProductVariant;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Support\Stock;
use Stripe\StripeClient;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->with(['items.product:id,name'])
            ->latest()
            ->paginate(10);

        return response()->json($orders);
    }

    public function show(Request $request, $id)
    {
        $order = $request->user()
            ->orders()
            ->with([
                'items.product:id,name',
                'sellerOrders:id,order_id,vendor_id,status,shipping_tracking_number,shipped_at,delivered_at'
            ])
            ->findOrFail($id);

        return response()->json($order);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'items'                 => ['required','array','min:1'],
            'items.*.variant_id'    => ['required','integer','exists:product_variants,id'],
            'items.*.quantity'      => ['required','integer','min:1'],
            'items.*.product_id'    => ['nullable','integer'],

            'billing_address'       => ['nullable','array'],
            'shipping_address'      => ['nullable','array'],
            'notes'                 => ['nullable','string'],

            'payment_method'        => ['required','in:stripe'],
            'stripe_payment_intent' => ['required','string'],

            'discount_code'         => ['nullable','string','max:64'],
        ]);

        $paymentMethod = $data['payment_method']; 
        $discountCode  = $request->input('discount_code');

        
        $pi = null;
        if ($paymentMethod === 'stripe') {
            $stripe = new \Stripe\StripeClient(config('services.stripe.secret'));
            try {
                $pi = $stripe->paymentIntents->retrieve($data['stripe_payment_intent']);
            } catch (\Throwable $e) {
                return response()->json(['message' => 'Invalid stripe_payment_intent'], 422);
            }
            if (($pi->status ?? '') !== 'succeeded') {
                return response()->json(['message' => "Payment not completed (status: {$pi->status})"], 422);
            }
        }

        $orderPaymentStatus = 'paid';
        $initialOrderStatus = 'paid';

        $requested = collect($data['items'])
            ->groupBy('variant_id')
            ->map(fn ($rows) => (int) collect($rows)->sum('quantity'));

        $variantIds = $requested->keys()->all();

        return DB::transaction(function () use ($user, $requested, $variantIds, $orderPaymentStatus, $initialOrderStatus, $data, $pi, $discountCode) {
            $variants = ProductVariant::query()
                ->with(['product:id,vendor_id,name,slug'])
                ->whereIn('id', $variantIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];
            foreach ($requested as $vid => $qty) {
                $v = $variants->get($vid);
                if (!$v) { $errors[] = "Variant {$vid} not found."; continue; }
                if (!$v->is_active) { $errors[] = "Variant {$vid} is inactive."; }
                if ((int) $v->stock_quantity < $qty) {
                    $errors[] = "Variant {$vid} has only {$v->stock_quantity} left.";
                }
            }
            if ($errors) {
                return response()->json(['message' => 'Validation error', 'errors' => $errors], 422);
            }

            $order = $this->createOrderWithNumber([
                'user_id'          => $user->id,
                'status'           => $initialOrderStatus,
                'payment_status'   => $orderPaymentStatus,
                'billing_address'  => $data['billing_address']  ?? [],
                'shipping_address' => $data['shipping_address'] ?? null,
                'notes'            => $data['notes'] ?? null,
            ]);

            
            $byVendor = [];
            foreach ($requested as $vid => $qty) {
                $v = $variants[$vid];
                $vendorId = (int) $v->product->vendor_id;
                $byVendor[$vendorId][] = [$v, $qty];
            }

            foreach ($byVendor as $vendorId => $rows) {
                $sellerOrder = $this->createSellerOrderWithNumber($order->id, $vendorId, 'pending');

                foreach ($rows as [$v, $qty]) {
                    $unit      = (float) $v->price;
                    $lineTotal = round($unit * $qty, 2);

                    $item = OrderItem::create([
                        'order_id'           => $order->id,
                        'seller_order_id'    => $sellerOrder->id,
                        'product_id'         => $v->product_id,
                        'variant_id'         => $v->id,
                        'vendor_id'          => $vendorId,
                        'product_name'       => $v->product?->name ?? 'Product '.$v->product_id,
                        'product_sku'        => $v->product?->slug ?? ('product-'.$v->product_id),
                        'variant_sku'        => $v->sku,
                        'product_attributes' => $v->attributes ?? null,
                        'quantity'           => (int) $qty,
                        'unit_price'         => $unit,
                        'total_price'        => $lineTotal,
                    ]);

                    $before = (int) $v->stock_quantity;
                    $v->decrement('stock_quantity', (int)$qty);
                    $after  = $before - (int)$qty;

                    Stock::move($v, - (int)$qty, 'order', [
                        'order_id'        => $order->id,
                        'seller_order_id' => $sellerOrder->id,
                        'order_item_id'   => $item->id,
                        'balance_after'   => $after,
                        'reason'          => 'checkout',
                        'caused_by'       => $user->id,
                    ]);
                }
            }

            $subtotal = (float) OrderItem::where('order_id', $order->id)->sum('total_price');
            $orderCurrency = strtoupper($pi->currency ?? ($order->currency ?: 'MAD'));
            $discount = 0.0;
            $discountBreakdown = [];
            $coupon = null;

            if ($discountCode) {
                $coupon = Coupon::usableNow()
                    ->where('code', mb_strtoupper($discountCode))
                    ->first();

                if ($coupon) {
                    $itemsForEval = OrderItem::where('order_id', $order->id)
                        ->get(['product_id','vendor_id','quantity','unit_price'])
                        ->map(fn($it) => [
                            'id'          => null,
                            'product_id'  => $it->product_id,
                            'vendor_id'   => $it->vendor_id,
                            'category_id' => Product::whereKey($it->product_id)->value('category_id'),
                            'qty'         => (int) $it->quantity,
                            'unit_price'  => (float) $it->unit_price,
                        ])->all();

                    /** @var \App\Services\CouponEvaluator $evaluator */
                    $evaluator = app(\App\Services\CouponEvaluator::class);

                    $result = $evaluator->evaluateForCart(
                        $coupon,
                        $user->id,
                        $orderCurrency,
                        $itemsForEval,
                        $subtotal
                    );

                    if (!empty($result['valid'])) {
                        $discount          = round((float) $result['discount'], 2);
                        $discountBreakdown = $result['breakdown'] ?? [];
                    }
                }
            }

            $order->subtotal        = $subtotal;
            $order->tax_amount      = $order->tax_amount ?? 0;
            $order->shipping_amount = $order->shipping_amount ?? 0;
            $order->discount_amount = $discount;
            $order->currency        = $orderCurrency;
            $order->total_amount    = max(0, ($subtotal - (float) $order->discount_amount)
                + (float) $order->shipping_amount
                + (float) $order->tax_amount);
            $order->save();

            if ($discount > 0 && $coupon) {
                CouponRedemption::create([
                    'coupon_id'       => $coupon->id,
                    'order_id'        => $order->id,
                    'user_id'         => $user->id,
                    'code'            => $coupon->code,
                    'discount_amount' => $discount,
                    'currency'        => $orderCurrency,
                    'breakdown'       => $discountBreakdown,
                ]);
            }

            $order->loadMissing('sellerOrders');
            foreach ($order->sellerOrders as $so) {
                $soSubtotal = (float) OrderItem::where('seller_order_id', $so->id)->sum('total_price');
                $so->subtotal        = $soSubtotal;
                $so->tax_amount      = $so->tax_amount ?? 0;
                $so->shipping_amount = $so->shipping_amount ?? 0;
                $so->discount_amount = $so->discount_amount ?? 0;
                $so->total_amount    = ($soSubtotal - (float)$so->discount_amount)
                                     + (float)$so->shipping_amount
                                     + (float)$so->tax_amount;
                $so->save();
            }

            
            if ($pi) {
                $amountMajor = round(($pi->amount / 100), 2);
                $currency    = strtoupper($pi->currency ?? 'MAD');
                $chargeId    = $pi->latest_charge ?: null;

                Payment::updateOrCreate(
                    ['order_id' => $order->id, 'payment_method' => 'stripe'],
                    [
                        'payment_id'      => $pi->id,
                        'status'          => 'completed',
                        'amount'          => $amountMajor,
                        'currency'        => $currency,
                        'transaction_id'  => $chargeId,
                        'processed_at'    => now(),
                        'payment_details' => [
                            'intent' => [
                                'id'            => $pi->id,
                                'status'        => $pi->status,
                                'amount'        => $pi->amount,
                                'currency'      => $pi->currency,
                                'latest_charge' => $chargeId,
                                'metadata'      => (array)($pi->metadata ?? []),
                            ],
                            'source' => 'order.store',
                        ],
                    ]
                );

                $order->payment_status = 'paid';
                $order->paid_at        = now();
                $order->status         = 'paid';
                $order->save();

                try {
                    $stripe = new \Stripe\StripeClient(config('services.stripe.secret'));
                    $stripe->paymentIntents->update($pi->id, [
                        'metadata' => array_merge((array)$pi->metadata, ['order_id' => (string)$order->id]),
                    ]);
                } catch (\Throwable $e) {
                    
                }
            }

            return response()->json([
                'order' => [
                    'id'             => $order->id,
                    'order_number'   => $order->order_number,
                    'status'         => $order->status,
                    'payment_status' => $order->payment_status,
                ],
            ], 201);
        });
    }

    public function cancelItem(Request $request, $orderId, $itemId)
    {
        $user = $request->user();

        /** @var Order $order */
        $order = $user->orders()
            ->with(['sellerOrders:id,order_id,vendor_id,status,shipped_at,delivered_at', 'items'])
            ->findOrFail($orderId);

        /** @var OrderItem $item */
        $item = $order->items()->whereKey($itemId)->firstOrFail();

        if (in_array($item->status, ['canceled','refunded'], true)) {
            return response()->json(['message' => 'Item already canceled.'], 422);
        }

        
        $so = SellerOrder::find($item->seller_order_id);
        if ($so && (
            in_array($so->status, ['shipped','delivered','completed'], true)
            || !is_null($so->shipped_at)
            || !is_null($so->delivered_at)
        )) {
            return response()->json(['message' => 'Item cannot be canceled after shipment. Open a return instead.'], 422);
        }

        
        $origSubtotal = (float) ($order->subtotal ?? 0);
        $origDiscount = (float) ($order->discount_amount ?? 0);
        $itemGross    = (float) $item->total_price;

        DB::transaction(function () use ($order, $item, $so) {
            $now = now();
            $reason = 'Buyer canceled item';

            
            $item->update([
                'status'          => 'canceled',
                'canceled_at'     => $now,
                'canceled_reason' => $reason,
            ]);

            
            if ($item->variant_id && $item->quantity > 0) {
                $variant = ProductVariant::with('product:id,vendor_id')
                    ->lockForUpdate()->find($item->variant_id);

                if ($variant) {
                    $before = (int) $variant->stock_quantity;
                    $variant->increment('stock_quantity', (int)$item->quantity);
                    $after = $before + (int)$item->quantity;

                    Stock::move($variant, + (int)$item->quantity, 'cancel_item', [
                        'order_id'        => $order->id,
                        'seller_order_id' => $item->seller_order_id,
                        'order_item_id'   => $item->id,
                        'balance_after'   => $after,
                        'reason'          => 'buyer_canceled_item',
                        'caused_by'       => $order->user_id,
                    ]);
                }
            }

            
            if ($so) {
                $active = OrderItem::where('seller_order_id', $so->id)
                    ->whereNotIn('status', ['canceled','refunded'])
                    ->get();

                if ($active->isEmpty()) {
                    $so->status          = 'canceled';
                    $so->canceled_at     = $now;
                    $so->canceled_reason = $so->canceled_reason ?: $reason;
                    $so->save();
                } else {
                    $soSubtotal = (float) $active->sum('total_price');
                    $so->subtotal        = $soSubtotal;
                    $so->tax_amount      = $so->tax_amount ?? 0;
                    $so->shipping_amount = $so->shipping_amount ?? 0;
                    $so->discount_amount = $so->discount_amount ?? 0;
                    $so->total_amount    = ($soSubtotal - (float)$so->discount_amount)
                                         + (float)$so->shipping_amount
                                         + (float)$so->tax_amount;
                    $so->save();
                }
            }

            
            $activeItems = OrderItem::where('order_id', $order->id)
                ->whereNotIn('status', ['canceled','refunded'])
                ->get();

            if ($activeItems->isEmpty()) {
                $order->status          = 'canceled';
                $order->canceled_at     = $now;
                $order->canceled_reason = $order->canceled_reason ?: 'All items canceled by buyer';
                $order->save();
            } else {
                $newSubtotal = (float) $activeItems->sum('total_price');
                $order->subtotal        = $newSubtotal;
                $order->tax_amount      = $order->tax_amount ?? 0;
                $order->shipping_amount = $order->shipping_amount ?? 0;
                
                $order->discount_amount = min((float)($order->discount_amount ?? 0), $newSubtotal);
                $order->total_amount = max(0, ($newSubtotal - (float)$order->discount_amount)
                    + (float)$order->shipping_amount
                    + (float)$order->tax_amount);
                $order->save();
            }
        });

        
        $order->refresh();
        $refunded = false;
        $refundAmount = 0.0;

        if (in_array($order->payment_status, ['paid','partially_refunded'], true)) {
            
            $charge = Payment::where('order_id', $order->id)
                ->where('payment_method', 'stripe')
                ->where('payment_id', 'like', 'pi_%')
                ->orderBy('id') 
                ->first();

            if ($charge) {
                
                $refundedSoFar = (float) Payment::where('order_id', $order->id)
                    ->where('payment_method','stripe')
                    ->where('payment_id','like','re_%')
                    ->sum('amount');

                
                $share         = ($origSubtotal > 0) ? ($itemGross / $origSubtotal) : 0.0;
                $itemDiscShare = $origDiscount > 0 ? round($origDiscount * $share, 2) : 0.0;
                $refundAmount  = max(0.0, round($itemGross - $itemDiscShare, 2));

                try {
                    $stripe = new StripeClient(config('services.stripe.secret'));
                    $refund = $stripe->refunds->create([
                        'payment_intent' => $charge->payment_id,
                        'amount'         => (int) round($refundAmount * 100),
                        'metadata'       => [
                            'order_id'      => (string) $order->id,
                            'order_item_id' => (string) $item->id,
                            'reason'        => 'buyer_cancel_item',
                        ],
                    ], [
                        'idempotency_key' => 'refund_item_'.$item->id.'_'.(string)($item->updated_at ?? now()),
                    ]);

                    
                    Payment::create([
                        'order_id'        => $order->id,
                        'payment_method'  => 'stripe',
                        'status'          => 'refunded',
                        'amount'          => $refundAmount,
                        'currency'        => strtoupper($charge->currency ?: $order->currency ?: 'MAD'),
                        'payment_id'      => $refund->id,
                        'transaction_id'  => $refund->id,
                        'processed_at'    => now(),
                        'payment_details' => ['refund' => $refund, 'order_item' => ['id' => $item->id]],
                    ]);

                    $refunded = true;

                    
                    $activeLeft = OrderItem::where('order_id', $order->id)
                        ->whereNotIn('status', ['canceled','refunded'])
                        ->count();

                    $alreadyRefunded = $refundedSoFar + $refundAmount;
                    if ($activeLeft === 0) {
                        $delta = max(0.0, round((float)$charge->amount - $alreadyRefunded, 2));
                        if ($delta > 0.0) {
                            $extra = $stripe->refunds->create([
                                'payment_intent' => $charge->payment_id,
                                'amount'         => (int) round($delta * 100),
                                'metadata'       => ['order_id' => (string)$order->id, 'reason' => 'catch_up_full_refund'],
                            ]);
                            Payment::create([
                                'order_id'        => $order->id,
                                'payment_method'  => 'stripe',
                                'status'          => 'refunded',
                                'amount'          => $delta,
                                'currency'        => strtoupper($charge->currency ?: $order->currency ?: 'MAD'),
                                'payment_id'      => $extra->id,
                                'transaction_id'  => $extra->id,
                                'processed_at'    => now(),
                                'payment_details' => ['refund' => $extra],
                            ]);
                        }
                    }

                    
                    $order->refresh();
                    $isFullyRefunded = $order->total_amount <= 0.01
                                     || OrderItem::where('order_id',$order->id)->whereNotIn('status',['canceled','refunded'])->count() === 0;

                    $order->payment_status = $isFullyRefunded ? 'refunded' : 'partially_refunded';
                    if ($isFullyRefunded && $order->status !== 'canceled') {
                        $order->status = 'canceled';
                    }
                    $order->save();

                    $charge->status = $isFullyRefunded ? 'refunded' : 'partially_refunded';
                    $charge->processed_at = now();
                    $charge->save();
                } catch (\Throwable $e) {
                    \Log::warning('Stripe partial refund failed', [
                        'order_id' => $order->id,
                        'item_id'  => $item->id,
                        'err'      => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json([
            'message'       => 'Item canceled' . ($refunded ? ' and refunded' : ''),
            'refund_amount' => $refunded ? $refundAmount : 0,
            'order'         => $order->only(['id','status','payment_status','subtotal','discount_amount','total_amount']),
            'item'          => $item->only(['id','status','canceled_at','canceled_reason']),
        ]);
    }

    public function cancel(Request $request, $id)
    {
        $user = $request->user();

        /** @var Order $order */
        $order = $user->orders()
            ->with(['sellerOrders:id,order_id,status,shipped_at,delivered_at', 'items:id,order_id,variant_id,quantity,seller_order_id'])
            ->findOrFail($id);

        if (in_array($order->status, ['canceled','refunded'], true)) {
            return response()->json(['message' => 'Order already canceled.'], 422);
        }

        $inTransit = $order->sellerOrders->first(function ($so) {
            return in_array($so->status, ['shipped','delivered','completed'], true)
                || !is_null($so->shipped_at) || !is_null($so->delivered_at);
        });
        if ($inTransit) {
            return response()->json([
                'message' => 'Order cannot be canceled after shipment. Open a return instead.'
            ], 422);
        }

        DB::transaction(function () use ($order) {
            $now = now();
            $reason = 'Buyer canceled';

            
            $order->update([
                'status'           => 'canceled',
                'canceled_at'      => $now,
                'canceled_reason'  => $order->canceled_reason ?: $reason,
            ]);

            SellerOrder::where('order_id', $order->id)
                ->update(['status' => 'canceled', 'canceled_at' => $now, 'canceled_reason' => $reason]);

            OrderItem::where('order_id', $order->id)
                ->update(['status' => 'canceled', 'canceled_at' => $now, 'canceled_reason' => $reason]);

            
            $items = OrderItem::where('order_id', $order->id)
                ->get(['id','variant_id','quantity','seller_order_id']);

            $variantIds = $items->pluck('variant_id')->filter()->unique()->values()->all();
            if ($variantIds) {
                $variants = ProductVariant::with('product:id,vendor_id')
                    ->whereIn('id', $variantIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($items as $it) {
                    if (!$it->variant_id) continue;
                    $v = $variants->get($it->variant_id);
                    if (!$v) continue;

                    $qty = (int) $it->quantity;
                    if ($qty <= 0) continue;

                    $before = (int) $v->stock_quantity;
                    $v->increment('stock_quantity', $qty);
                    $after = $before + $qty;

                    Stock::move($v, +$qty, 'cancel', [
                        'order_id'        => $order->id,
                        'seller_order_id' => $it->seller_order_id,
                        'order_item_id'   => $it->id,
                        'balance_after'   => $after,
                        'reason'          => 'buyer_canceled',
                        'caused_by'       => $order->user_id,
                    ]);
                }
            }
        });

        
        if (in_array($order->payment_status, ['paid','partially_refunded'], true)) {
            $payment = Payment::where('order_id', $order->id)
                ->where('payment_method', 'stripe')
                ->where('payment_id', 'like', 'pi_%')
                ->orderBy('id')
                ->first();

            if ($payment) {
                try {
                    $stripe = new StripeClient(config('services.stripe.secret'));
                    $refund = $stripe->refunds->create(['payment_intent' => $payment->payment_id]);

                    
                    Payment::create([
                        'order_id'        => $order->id,
                        'payment_method'  => 'stripe',
                        'status'          => 'refunded',
                        'amount'          => (float) $payment->amount,
                        'currency'        => strtoupper($payment->currency ?: $order->currency ?: 'MAD'),
                        'payment_id'      => $refund->id,
                        'transaction_id'  => $refund->id,
                        'processed_at'    => now(),
                        'payment_details' => ['refund' => $refund],
                    ]);

                    $payment->status = 'refunded';
                    $payment->processed_at = now();
                    $payment->save();

                    $order->payment_status = 'refunded';
                    $order->save();
                } catch (\Throwable $e) {
                    \Log::warning('Stripe refund failed on cancel', [
                        'order_id'   => $order->id,
                        'payment_id' => $payment->payment_id,
                        'err'        => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json(['message' => 'Order canceled']);
    }

    

    private function createOrderWithNumber(array $attrs): Order
    {
        $attempts = 0;
        do {
            $attempts++;
            $attrs['order_number'] = $this->makeOrderNumber();
            try {
                return Order::create($attrs);
            } catch (QueryException $e) {
                if ($e->getCode() === '23000' && $attempts < 5) {
                    continue;
                }
                throw $e;
            }
        } while (true);
    }

    private function createSellerOrderWithNumber(int $orderId, int $vendorId, string $status): SellerOrder
    {
        $attempts = 0;
        do {
            $attempts++;
            $num = $this->makeSellerOrderNumber($vendorId);
            try {
                return SellerOrder::create([
                    'order_id'            => $orderId,
                    'vendor_id'           => $vendorId,
                    'status'              => $status,
                    'seller_order_number' => $num,
                ]);
            } catch (QueryException $e) {
                if ($e->getCode() === '23000' && $attempts < 5) {
                    continue;
                }
                throw $e;
            }
        } while (true);
    }

    private function makeOrderNumber(): string
    {
        return 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
    }

    private function makeSellerOrderNumber(int $vendorId): string
    {
        return 'SO-' . now()->format('Ymd') . '-V' . $vendorId . '-' . strtoupper(Str::random(6));
    }
}
