<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RefundRequest;
use App\Models\Payment;
use App\Models\Vendor;
use App\Notifications\RefundRequestUpdated;

class RefundRequestController extends Controller
{
    /** POST /buyer/refund-requests */
    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'order_id'      => ['required','integer'],
            'order_item_id' => ['required','integer'],
            'amount'        => ['nullable','numeric','min:0.01'],
            'reason'        => ['nullable','string','max:255'],
        ]);

        
        $order = Order::where('id', (int)$data['order_id'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        if (strtolower((string)$order->payment_status) !== 'paid') {
            return response()->json([
                'message' => 'Order is not paid. Refund requests are only allowed for paid orders.'
            ], 422);
        }

        
        $item = OrderItem::query()
            ->join('seller_orders','seller_orders.id','=','order_items.seller_order_id')
            ->where('order_items.id', (int)$data['order_item_id'])
            ->where('order_items.order_id', $order->id)
            ->select('order_items.*','seller_orders.vendor_id')
            ->firstOrFail();

        
        $existing = RefundRequest::where('order_id', $order->id)
            ->where('order_item_id', $item->id)
            ->where('buyer_id', $user->id)
            ->whereIn('status', ['pending','processing','approved'])
            ->first();

        if ($existing) {
            return response()->json([
                'request' => [
                    'id'            => (int)$existing->id,
                    'status'        => $existing->status,
                    'order_id'      => (int)$existing->order_id,
                    'order_item_id' => (int)$existing->order_item_id,
                    'amount'        => (float)$existing->amount,
                    'currency'      => $existing->currency,
                    'reason'        => $existing->reason,
                    'created_at'    => $existing->created_at?->toISOString(),
                ],
                'message' => 'A refund request for this item is already pending/approved.',
            ], 200);
        }

        
        $alreadyRefunded = $this->sumRefundedForItem($order->id, $item->id);
        $refundableBase  = max(0.0, (float)$item->total_price - (float)$alreadyRefunded);
        $requested       = isset($data['amount']) ? (float)$data['amount'] : $refundableBase;

        if ($requested - $refundableBase > 0.0001) {
            return response()->json([
                'message' => sprintf(
                    'Shipping isn’t refundable. Max refundable for this item is %.2f %s.',
                    $refundableBase, strtoupper($order->currency ?? 'MAD')
                ),
                'max_refundable' => $refundableBase,
            ], 422);
        }

        $amount = round(min($requested, $refundableBase), 2);
        if ($amount <= 0) {
            return response()->json(['message' => 'Nothing left to refund for this item.'], 422);
        }

        $req = RefundRequest::create([
            'order_id'      => $order->id,
            'order_item_id' => $item->id,
            'vendor_id'     => (int)$item->vendor_id,
            'buyer_id'      => (int)$user->id,
            'amount'        => $amount,
            'currency'      => strtoupper($order->currency ?? 'MAD'),
            'status'        => 'pending',
            'reason'        => $data['reason'] ?? null,
        ]);

        
        if (!empty($item->conversation_id)) {
            $now = now();
            DB::table('messages')->insert([
                'conversation_id' => (int)$item->conversation_id,
                'sender_id'       => (int)$user->id,
                'message'         => sprintf(
                    'Buyer requested a refund of %.2f %s for item #%d. Request #%d is pending admin review.%s',
                    $amount, strtoupper($order->currency ?? 'MAD'), (int)$item->id, (int)$req->id,
                    !empty($data['reason']) ? ' Reason: '.$data['reason'] : ''
                ),
                'type'            => 'user',
                'attachments'     => null,
                'is_read'         => 0,
                'read_at'         => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            if (Schema::hasColumn('conversations','last_message_at')) {
                DB::table('conversations')->where('id',$item->conversation_id)->update([
                    'last_message_at' => $now,
                    'updated_at'      => $now,
                ]);
            }
        }

        
        $vendor = Vendor::with('user')->find((int)$item->vendor_id);
        if ($vendor && $vendor->user) {
            $vendor->user->notify(new RefundRequestUpdated(
                $req->id,
                'pending',
                null,
                '/vendor/returns'
            ));
        }

        return response()->json([
            'request' => [
                'id'            => (int)$req->id,
                'status'        => $req->status,
                'order_id'      => (int)$req->order_id,
                'order_item_id' => (int)$req->order_item_id,
                'amount'        => $req->amount,
                'currency'      => $req->currency,
                'reason'        => $req->reason,
                'created_at'    => $req->created_at?->toISOString(),
            ],
            'message' => 'Refund request submitted. Admins will review and process if approved.',
        ], 201);
    }

    private function sumRefundedForItem(int $orderId, int $orderItemId): float
    {
        $payment = Payment::where('order_id', $orderId)
            ->where('payment_method', 'stripe')
            ->first();

        if (!$payment) return 0.0;

        $details = (array) ($payment->payment_details ?? []);
        $refunds = (array) ($details['refunds'] ?? []);
        $sum = 0.0;
        foreach ($refunds as $r) {
            if ((int)($r['order_item'] ?? 0) === $orderItemId && isset($r['amount'])) {
                $sum += (float)$r['amount'];
            }
        }
        return $sum;
    }

    /** GET /buyer/refund-requests */
    public function index(Request $request)
    {
        $user = $request->user();
        $perPage = min(50, max(1, (int)$request->query('per_page', 20)));

        $q = RefundRequest::query()
            ->where('refund_requests.buyer_id', $user->id)
            ->leftJoin('orders', 'orders.id', '=', 'refund_requests.order_id')
            ->leftJoin('order_items', 'order_items.id', '=', 'refund_requests.order_item_id');

        if ($request->filled('order_id')) {
            $q->where('refund_requests.order_id', (int)$request->query('order_id'));
        }

        $rows = $q->orderByDesc('refund_requests.id')
            ->paginate($perPage, [
                'refund_requests.id        as request_id',
                'refund_requests.order_id  as order_id',
                'orders.order_number       as order_number',
                'refund_requests.order_item_id',
                'order_items.product_id',
                'order_items.product_name',
                'refund_requests.amount',
                'refund_requests.currency',
                'refund_requests.status',
                'refund_requests.reason',
                'refund_requests.decision_note',
                'refund_requests.created_at',
                'refund_requests.processed_at',
            ]);

        return response()->json($rows);
    }
}
