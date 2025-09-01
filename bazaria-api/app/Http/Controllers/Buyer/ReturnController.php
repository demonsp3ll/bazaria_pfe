<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Order;
use App\Models\OrderItem;

class ReturnController extends Controller
{
    /** POST /buyer/orders/{order}/returns */
    public function store(Request $request, $orderId)
    {
        $data = $request->validate([
            'order_item_id' => ['required','integer'],
            'reason'        => ['required','string','max:255'],
        ]);

        $order = $request->user()
            ->orders()
            ->with(['items', 'sellerOrders'])
            ->findOrFail($orderId);

        /** @var OrderItem $item */
        $item = $order->items->firstWhere('id', (int)$data['order_item_id']);
        if (!$item) return response()->json(['message' => 'Item does not belong to this order.'], 404);

        if ($item->status === OrderItem::STATUS_CANCELED) {
            return response()->json(['message' => 'Canceled item cannot be returned.'], 422);
        }
        if ($item->return_status && $item->return_status !== 'none') {
            return response()->json([
                'item' => [
                    'id'                 => $item->id,
                    'return_status'      => $item->return_status,
                    'return_reason'      => $item->return_reason,
                    'conversation_id'    => $item->conversation_id,
                    'already_requested'  => true,
                ]
            ], 200);
        }

        
        $seller       = $order->sellerOrders->firstWhere('id', $item->seller_order_id);
        $deliveredAt  = $seller?->delivered_at;
        if (!$deliveredAt) return response()->json(['message' => 'Item not delivered yet. Return not allowed.'], 422);

        $windowDays = (int)($order->return_window_days ?? 14);
        if (now()->diffInDays($deliveredAt) > $windowDays) {
            return response()->json(['message' => 'Return window expired.'], 422);
        }

        DB::transaction(function () use ($request, $order, $item, $data) {
            $item->return_status       = 'requested';
            $item->return_requested_at = now();
            $item->return_reason       = $data['reason'];
            $item->save();

            $convId = $this->ensureConversation(
                $order, $item,
                'Return '.$order->order_number.' (item #'.$item->id.')'
            );

            $now = now();
            $payload = [
                'conversation_id' => $convId,
                'sender_id'       => (int)$request->user()->id,
                'message'         => 'Return requested: '.$data['reason'],
                'attachments'     => null,
                'is_read'         => 0,
                'read_at'         => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
            if (Schema::hasColumn('messages', 'type'))       $payload['type'] = 'user';
            if (Schema::hasColumn('messages', 'visibility')) $payload['visibility'] = 'public';

            DB::table('messages')->insert($payload);

            if (Schema::hasColumn('conversations', 'last_message_at')) {
                DB::table('conversations')->where('id', $convId)->update(['last_message_at' => $now, 'updated_at' => $now]);
            }

            if (!$item->conversation_id) {
                $item->conversation_id = $convId;
                $item->save();
            }
        });

        $item->refresh();

        return response()->json([
            'item' => [
                'id'                  => $item->id,
                'return_status'       => $item->return_status,
                'return_reason'       => $item->return_reason,
                'return_requested_at' => optional($item->return_requested_at)->toISOString(),
                'conversation_id'     => $item->conversation_id,
            ],
        ], 201);
    }

    /** GET /buyer/returns/{orderItemId} */
    public function show(Request $request, $orderItemId)
    {
        $userId = $request->user()->id;

        $q = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('seller_orders', 'seller_orders.id', '=', 'order_items.seller_order_id')
            ->where('orders.user_id', $userId)
            ->where('order_items.id', (int)$orderItemId)
            ->select([
                'order_items.*',
                'orders.order_number',
                'orders.currency',
                'orders.return_window_days',
                'seller_orders.vendor_id',
                'seller_orders.status as seller_status',
                'seller_orders.delivered_at',
            ]);

        $item = $q->first();
        if (!$item) abort(404);

        return response()->json($item);
    }

    /** POST /buyer/returns/{orderItemId}/cancel */
    public function cancel(Request $request, $orderItemId)
    {
        $data = $request->validate([
            'reason' => ['nullable','string','max:255'],
        ]);

        $userId = $request->user()->id;

        $item = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.user_id', $userId)
            ->where('order_items.id', (int)$orderItemId)
            ->select('order_items.*')
            ->firstOrFail();

        if ($item->return_status !== 'requested') {
            return response()->json(['message' => 'Only a requested return can be canceled by the buyer.'], 422);
        }

        DB::transaction(function () use ($item, $data, $userId) {
            $item->return_status        = 'none';
            $item->return_requested_at  = null;
            $item->return_approved_at   = null;
            $item->return_received_at   = null;
            $item->return_refunded_at   = null;
            $item->return_reason        = null;
            $item->save();

            if ($item->conversation_id) {
                $now = now();
                $payload = [
                    'conversation_id' => (int)$item->conversation_id,
                    'sender_id'       => (int)$userId,
                    'message'         => 'Buyer canceled the return request'.(!empty($data['reason']) ? (': '.$data['reason']) : ''),
                    'attachments'     => null,
                    'is_read'         => 0,
                    'read_at'         => null,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
                if (Schema::hasColumn('messages', 'type'))       $payload['type'] = 'system';
                if (Schema::hasColumn('messages', 'visibility')) $payload['visibility'] = 'public';

                DB::table('messages')->insert($payload);

                if (Schema::hasColumn('conversations', 'last_message_at')) {
                    DB::table('conversations')->where('id', $item->conversation_id)->update(['last_message_at' => $now, 'updated_at' => $now]);
                }
            }
        });

        return response()->json([
            'item' => [
                'id'            => $item->id,
                'return_status' => 'none',
            ],
        ]);
    }

    /** POST /buyer/returns/{orderItemId}/messages */
    public function message(Request $request, $orderItemId)
    {
        $data = $request->validate([
            'message'      => ['required','string','max:5000'],
            'attachments'  => ['nullable','array'],
            'attachments.*'=> ['string'],
        ]);

        $user = $request->user();

        $item = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.user_id', $user->id)
            ->where('order_items.id', (int)$orderItemId)
            ->select('order_items.*', 'orders.id as _order_id')
            ->firstOrFail();

        if ($item->return_status === 'none') {
            return response()->json(['message' => 'No active return. Open one first.'], 422);
        }

        if (empty($item->conversation_id)) {
            $order = Order::findOrFail($item->_order_id);
            $convId = $this->ensureConversation($order, $item, 'Return '.$order->order_number.' (item #'.$item->id.')');
            $item->conversation_id = $convId;
            $item->save();
        } else {
            $convId = (int)$item->conversation_id;
        }

        $now = now();
        $payload = [
            'conversation_id' => $convId,
            'sender_id'       => $user->id,
            'message'         => $data['message'],
            'attachments'     => isset($data['attachments']) ? json_encode($data['attachments'], JSON_UNESCAPED_SLASHES) : null,
            'is_read'         => 0,
            'read_at'         => null,
            'created_at'      => $now,
            'updated_at'      => $now,
        ];
        if (Schema::hasColumn('messages', 'type'))       $payload['type'] = 'user';
        if (Schema::hasColumn('messages', 'visibility')) $payload['visibility'] = 'public';

        $msgId = DB::table('messages')->insertGetId($payload);

        if (Schema::hasColumn('conversations', 'last_message_at')) {
            DB::table('conversations')->where('id', $convId)->update(['last_message_at' => $now, 'updated_at' => $now]);
        }

        return response()->json([
            'message' => [
                'id'              => $msgId,
                'conversation_id' => $convId,
                'sender_id'       => $user->id,
                'text'            => $data['message'],
                'attachments'     => $data['attachments'] ?? null,
                'created_at'      => $now->toISOString(),
            ],
        ], 201);
    }

    /** GET /buyer/returns/{orderItemId}/messages */
    public function messages(Request $request, $orderItemId)
    {
        $userId = $request->user()->id;

        $item = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.user_id', $userId)
            ->where('order_items.id', (int)$orderItemId)
            ->select('order_items.*')
            ->firstOrFail();

        if (empty($item->conversation_id)) {
            return response()->json([
                'conversation_id' => null,
                'messages'        => [],
            ]);
        }

        $perPage = min(100, max(1, (int)$request->query('per_page', 50)));

        $msgs = DB::table('messages')
            ->where('conversation_id', (int)$item->conversation_id)
            ->when(Schema::hasColumn('messages', 'visibility'), function ($q) {
                $q->where('visibility', 'public');
            })
            ->orderBy('id')
            ->simplePaginate($perPage);

        return response()->json([
            'conversation_id' => (int)$item->conversation_id,
            'messages'        => $msgs->items(),
            'next_page_url'   => $msgs->nextPageUrl(),
            'prev_page_url'   => $msgs->previousPageUrl(),
        ]);
    }

    
    private function ensureConversation(Order $order, OrderItem $item, string $subject): int
    {
        if ($item->conversation_id) return (int)$item->conversation_id;

        $now = now();
        $payload = [
            'buyer_id'       => $order->user_id,
            'vendor_id'      => $item->vendor_id,
            'subject'        => $subject,
            'status'         => 'open',
            'created_at'     => $now,
            'updated_at'     => $now,
        ];
        if (Schema::hasColumn('conversations', 'product_id'))      $payload['product_id']      = $item->product_id;
        if (Schema::hasColumn('conversations', 'last_message_at')) $payload['last_message_at'] = $now;
        if (Schema::hasColumn('conversations', 'escalated'))       $payload['escalated']       = false;
        if (Schema::hasColumn('conversations', 'escalated_at'))    $payload['escalated_at']    = null;
        if (Schema::hasColumn('conversations', 'assigned_admin_id')) $payload['assigned_admin_id'] = null;

        return (int) DB::table('conversations')->insertGetId($payload);
    }
}
