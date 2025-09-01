<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SellerOrder;
use App\Models\ProductVariant;
use App\Support\Stock;
class OrderController extends Controller
{

    public function index(Request $request)
    {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

        $status = $request->query('status');
        $q      = trim((string) $request->query('q', ''));

        $sort = $request->query('sort', 'created_at');
        $dir  = strtolower($request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';


        $allowedSort = ['created_at', 'total_amount', 'gross_amount', 'status', 'seller_order_number'];
        if (!in_array($sort, $allowedSort, true)) $sort = 'created_at';


        $perPage = (int) $request->query('per_page', 10);
        if ($perPage < 1) $perPage = 10;
        if ($perPage > 100) $perPage = 100;

        $rows = SellerOrder::query()
            ->where('vendor_id', $vendor->id)
            ->when($status, fn($q2) => $q2->where('status', $status))
            ->when($q, function ($q2) use ($q) {
                $q2->where(function ($w) use ($q) {
                    $w->where('seller_order_number', 'like', "%{$q}%")
                      ->orWhereHas('order', fn($oq) => $oq->where('order_number', 'like', "%{$q}%"));
                });
            })
            ->with([

                'order:id,order_number,user_id,created_at',
                'order.user:id,first_name,last_name',
            ])
            ->withCount(['items as items_count'])
            ->withSum('items as total_quantity', 'quantity')
            ->withSum('items as gross_amount', 'total_price');


        if ($sort === 'total_amount') {
            $rows->orderBy('gross_amount', $dir);
        } else {
            $rows->orderBy($sort, $dir);
        }


        $rows = $rows->paginate($perPage);

        return response()->json($rows);
    }


    public function show(Request $request, $id)
    {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

        /** @var \App\Models\SellerOrder $so */
        $so = SellerOrder::query()
            ->where('vendor_id', $vendor->id)
            ->with([
                'order:id,order_number,user_id,subtotal,tax_amount,shipping_amount,discount_amount,total_amount,status,created_at,currency,shipping_address,billing_address,notes,payment_status,paid_at',
                'order.user:id,first_name,last_name,email',
                'items' => function ($q) use ($vendor) {
                    $q->where('vendor_id', $vendor->id)
                      ->select(
                          'id','order_id','seller_order_id','product_id','variant_id','vendor_id',
                          'product_name','product_sku','variant_sku','product_attributes',
                          'quantity','unit_price','total_price','status','created_at'
                      );
                },
            ])
            ->findOrFail($id);


        $paymentMethod = $this->detectPaymentMethod($so->order);
        if (!$paymentMethod) {

            $paymentMethod = strtolower($so->order->payment_status ?? 'unpaid') === 'unpaid' ? 'cod' : 'online';
        }

        $data = $so->toArray();
        $data['order']['payment_method'] = $paymentMethod;

        return response()->json($data);
    }


    public function updateItemStatus(Request $request, $id)
    {
        $vendor = $request->user()->vendor;
        if (!$vendor) return response()->json(['message' => 'Unauthorized'], 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(['pending','confirmed','processing','shipped','delivered','canceled','refunded','paid'])],
            'reason' => ['nullable','string','max:2000'],
            'tracking_number' => ['nullable','string','max:255'],
        ]);
        $target = $this->normalizeStatus($data['status']);

        return DB::transaction(function () use ($id, $vendor, $target, $data) {
            /** @var OrderItem $item */
            $item = OrderItem::with(['variant:id,stock_quantity','sellerOrder:id,order_id,vendor_id,status,shipped_at,delivered_at'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ((int)$item->vendor_id !== (int)$vendor->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }


            /** @var Order $order */
            $order = Order::lockForUpdate()->findOrFail($item->order_id);


            if (in_array($target, ['shipped','delivered'], true) && !$this->canFulfill($order)) {
                return response()->json([
                    'message' => 'Payment required before shipping/delivery (non-COD order is unpaid).'
                ], 422);
            }

            $from = $this->normalizeStatus($item->status);
            if (!$this->isAllowedItemTransition($from, $target)) {
                return response()->json(['message' => "Invalid transition {$from} → {$target}"], 422);
            }


            if ($this->isCanceledLike($from) && !$this->isCanceledLike($target)) {

                $variant = ProductVariant::where('id', $item->variant_id)->lockForUpdate()->first();
                $available = $variant ? (int) $variant->stock_quantity : 0;
                $needed = (int) $item->quantity;
                if ($available < $needed) {
                    return response()->json([
                        'message' => "Not enough stock for item {$item->id}",
                        'required' => $needed,
                        'available' => $available,
                    ], 422);
                }
                $variant->decrement('stock_quantity', $needed);
            } elseif (!$this->isCanceledLike($from) && $this->isCanceledLike($target)) {

                if ($item->variant_id) {
                    ProductVariant::where('id', $item->variant_id)
                        ->lockForUpdate()
                        ->increment('stock_quantity', (int)$item->quantity);
                }
            }


            $updates = ['status' => $target];
            if ($target === 'canceled') {
                $updates['canceled_at'] = now();
                if (!empty($data['reason'])) $updates['canceled_reason'] = $data['reason'];
            }
            $item->fill($updates)->save();


            $so = $item->sellerOrder()->lockForUpdate()->first();
            if (!empty($data['tracking_number'])) {
                $so->shipping_tracking_number = $data['tracking_number'];
            }
            if ($target === 'shipped' && !$so->shipped_at)     $so->shipped_at = now();
            if ($target === 'delivered' && !$so->delivered_at) $so->delivered_at = now();
            $so->save();


            $this->recomputeSellerOrderStatus($so->id);
            $this->recomputeOrderStatus($so->order_id);


            if ($target === 'delivered') {
                $this->maybeAutoMarkPaidOnDelivery($order);
            }

            return response()->json(['ok' => true, 'item_id' => $item->id, 'status' => $item->status]);
        });
    }


    public function bulkUpdateItemStatus(Request $request)
    {
        $data = $request->validate([
            'item_ids'   => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer'],
            'status'     => ['required', 'in:pending,confirmed,processing,shipped,delivered,canceled,refunded,paid'],
        ]);

        $vendorId = (int) $request->user()->vendor->id;
        $target   = $this->normalizeStatus($data['status']);

        $requestedIds = collect($data['item_ids'])->map(fn($id) => (int) $id)->unique()->values();

        $updated = [];
        $unchanged = [];
        $notFound = [];
        $invalid = [];
        $stockBlocked = [];
        $paymentBlocked = [];
        $touchedSellerOrderIds = [];

        DB::transaction(function () use (
            $requestedIds, $vendorId, $target,
            &$updated, &$unchanged, &$notFound, &$invalid, &$stockBlocked, &$paymentBlocked, &$touchedSellerOrderIds
        ) {
            $items = OrderItem::query()
                ->whereIn('id', $requestedIds)
                ->where('vendor_id', $vendorId)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $notFound = $requestedIds->diff($items->keys())->values()->all();


            $orders = Order::query()
                ->whereIn('id', $items->pluck('order_id')->unique()->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $itemId => $item) {
                $from = $this->normalizeStatus($item->status);

                if ($from === $target) {
                    $unchanged[] = $itemId;
                    continue;
                }

                if (!$this->isAllowedItemTransition($from, $target)) {
                    $invalid[] = $itemId;
                    continue;
                }


               if (in_array($target, ['shipped','delivered'], true)) {
    $order = $orders->get($item->order_id);
    if (!$order || !$this->canFulfillItem($order, $item)) {
        $paymentBlocked[] = $itemId;
        continue;
    }
}



                if ($this->isCanceledLike($from) && !$this->isCanceledLike($target)) {

                    $variant = ProductVariant::where('id', $item->variant_id)->lockForUpdate()->first();
                    $available = $variant ? (int) $variant->stock_quantity : 0;
                    $needed = (int) $item->quantity;

                    if ($available < $needed) {
                        $stockBlocked[] = [
                            'item_id'   => $itemId,
                            'required'  => $needed,
                            'available' => $available,
                        ];
                        continue;
                    }
                    $variant->decrement('stock_quantity', $needed);
                } elseif (!$this->isCanceledLike($from) && $this->isCanceledLike($target)) {
                    ProductVariant::where('id', $item->variant_id)
                        ->lockForUpdate()
                        ->increment('stock_quantity', (int) $item->quantity);
                }

                $item->update(['status' => $target]);
                $updated[] = $itemId;

                if ($item->seller_order_id) {
                    $touchedSellerOrderIds[] = (int) $item->seller_order_id;
                }


                if ($target === 'delivered') {
                    $order = $orders->get($item->order_id);
                    if ($order) $this->maybeAutoMarkPaidOnDelivery($order);
                }
            }


            if (!empty($touchedSellerOrderIds)) {
                $ids = array_values(array_unique($touchedSellerOrderIds));
                $sos = SellerOrder::query()
                    ->whereIn('id', $ids)
                    ->lockForUpdate()
                    ->get(['id','order_id']);

                foreach ($sos as $so) {
                    $this->recomputeSellerOrderStatus($so->id);
                    $this->recomputeOrderStatus($so->order_id);
                }
            }
        });

        return response()->json([
            'status'           => $target,
            'updated'          => $updated,
            'unchanged'        => $unchanged,
            'invalid'          => $invalid,
            'not_found'        => $notFound,
            'stock_blocked'    => $stockBlocked,
            'payment_blocked'  => $paymentBlocked,
            'counts'           => [
                'requested'       => count($requestedIds),
                'updated'         => count($updated),
                'unchanged'       => count($unchanged),
                'invalid'         => count($invalid),
                'not_found'       => count($notFound),
                'stock_blocked'   => count($stockBlocked),
                'payment_blocked' => count($paymentBlocked),
            ],
        ]);
    }

private function canFulfillItem(Order $order, OrderItem $item): bool
{
    if ($this->isCanceledLike($item->status)) return false;
    $ps = strtolower((string) $order->payment_status);
    return in_array($ps, ['paid','authorized','partially_paid','partially_refunded'], true);
}




    private function normalizeStatus(string $s): string
    {

        $map = [
            'paid'      => 'confirmed',
            'completed' => 'delivered',
        ];
        $s = strtolower($s);
        return $map[$s] ?? $s;
    }

    private function isCanceledLike(string $s): bool
    {
        $s = $this->normalizeStatus($s);
        return in_array($s, ['canceled', 'refunded'], true);
    }


    private function isAllowedItemTransition(string $from, string $to): bool
    {
        $from = $this->normalizeStatus($from);
        $to   = $this->normalizeStatus($to);
        if ($from === $to) return true;

        $forward = [
            'pending'    => ['confirmed','processing','shipped','delivered','canceled'],
            'confirmed'  => ['processing','shipped','delivered','canceled'],
            'processing' => ['shipped','delivered','canceled'],
            'shipped'    => ['delivered'],
            'delivered'  => [],
            'canceled'   => [],
            'refunded'   => [],
        ];
        return in_array($to, $forward[$from] ?? [], true);
    }

    private function recomputeSellerOrderStatus(int $sellerOrderId): void
{
    $so = SellerOrder::with('items:id,seller_order_id,status')
        ->lockForUpdate()
        ->findOrFail($sellerOrderId);

    $counts = $so->items
        ->pluck('status')
        ->map(fn($s) => $this->normalizeStatus($s))
        ->countBy();

    $num       = fn(string $s) => (int) ($counts[$s] ?? 0);
    $total     = (int) $so->items->count();
    $canceled  = $num('canceled') + $num('refunded');
    $active    = max(0, $total - $canceled);

    $delivered = $num('delivered');
    $shipped   = $num('shipped');
    $processing= $num('processing');
    $confirmed = $num('confirmed');

    if ($total === 0) {
        $so->status = 'pending';
    } elseif ($active === 0) {
        $so->status = 'canceled';
    } elseif ($delivered === $active) {
        $so->status = 'delivered';
        $so->delivered_at = $so->delivered_at ?? now();
        $so->shipped_at   = $so->shipped_at   ?? now();
    } elseif (($shipped + $delivered) === $active) {
        $so->status = 'shipped';
        $so->shipped_at = $so->shipped_at ?? now();
    } elseif ($processing > 0) {
        $so->status = 'processing';
    } elseif ($confirmed > 0) {
        $so->status = 'confirmed';
    } else {
        $so->status = 'pending';
    }

    $so->save();
}


    private function recomputeOrderStatus(int $orderId): void
    {
        $order = Order::with('sellerOrders:id,order_id,status,shipped_at,delivered_at')->lockForUpdate()->findOrFail($orderId);
        $counts = $order->sellerOrders->groupBy('status')->map->count();

        $total      = (int) $counts->sum();
        $num        = fn($s) => (int) ($counts[$s] ?? 0);
        $delivered  = $num('delivered');
        $canceled   = $num('canceled') + $num('refunded');

        if ($total > 0 && $canceled === $total) {
            $order->status = 'canceled';
        } elseif ($total > 0 && $delivered === $total) {
            $order->status = 'delivered';
        } elseif ($num('shipped') > 0 || $delivered > 0) {
            $order->status = 'shipped';
        } elseif ($num('processing') > 0) {
            $order->status = 'processing';
        } elseif ($num('confirmed') > 0) {
            $order->status = 'confirmed';
        } else {
            $order->status = 'pending';
        }
        $order->save();
    }





    private function detectPaymentMethod(Order $order): ?string
    {
        $addrShip = $order->shipping_address ?? [];
        $addrBill = $order->billing_address ?? [];

        if (is_string($addrShip)) {
            $decoded = json_decode($addrShip, true);
            if (json_last_error() === JSON_ERROR_NONE) $addrShip = $decoded;
        }
        if (is_string($addrBill)) {
            $decoded = json_decode($addrBill, true);
            if (json_last_error() === JSON_ERROR_NONE) $addrBill = $decoded;
        }

        $fromAddr = strtolower((string) (data_get($addrShip, 'payment_method') ?: data_get($addrBill, 'payment_method') ?: ''));

        $fromNotes = '';
        if (!empty($order->notes)) {
            $decoded = json_decode($order->notes, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $fromNotes = strtolower((string) ($decoded['payment_method'] ?? ''));
            }
        }

        $method = $fromAddr ?: $fromNotes;
        return $method ?: null;
    }

    private function isCOD(Order $order): bool
    {
        $method = $this->detectPaymentMethod($order);
        return in_array($method, ['cod', 'cash_on_delivery', 'cash-on-delivery'], true);
    }


    private function canFulfill(Order $order): bool
    {
        if (in_array(strtolower($order->payment_status), ['paid','partially_refunded','authorized'], true)) {
            return true;
        }
        if ($this->isCOD($order)) {
            return true;
        }
        return false;
    }



    private function maybeAutoMarkPaidOnDelivery(Order $order): void
    {
        if (!$this->isCOD($order)) return;
        if (!config('orders.auto_mark_paid_on_delivery', false)) return;
        if (strtolower($order->payment_status) === 'paid') return;

        $order->payment_status = 'paid';
        $order->paid_at = $order->paid_at ?? now();
        $order->save();
    }
}
