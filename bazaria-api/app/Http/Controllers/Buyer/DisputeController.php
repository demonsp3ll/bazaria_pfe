<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

use App\Models\Order;
use App\Models\OrderItem;

class DisputeController extends Controller
{
    /**
     * GET /buyer/disputes
     * List all disputed items for the current buyer.
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $items = OrderItem::query()
            ->select([
                'order_items.*',
                'seller_orders.vendor_id',
                'seller_orders.status as seller_status',
                'seller_orders.shipped_at',
                'seller_orders.delivered_at',
                'orders.order_number',
                'orders.payment_status',
                'orders.currency',
                'orders.return_window_days',
                
                DB::raw('conversations.escalated as is_escalated'),
                DB::raw('conversations.escalated_at as escalated_at'),
            ])
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('seller_orders', 'seller_orders.id', '=', 'order_items.seller_order_id')
            ->leftJoin('conversations', 'conversations.id', '=', 'order_items.conversation_id')
            ->where('orders.user_id', $userId)
            ->where('order_items.dispute_status', '!=', 'none')
            ->latest('order_items.updated_at')
            ->paginate(10);

        return response()->json($items);
    }

    /**
     * POST /buyer/orders/{order}/disputes
     * Open a dispute against a specific order item that belongs to this order & buyer.
     * Body: { order_item_id: int, reason: string }
     */
    public function store(Request $request, $orderId)
    {
        $data = $request->validate([
            'order_item_id' => ['required', 'integer'],
            'reason'        => ['required', 'string', 'max:255'],
        ]);

        $order = $request->user()
            ->orders()
            ->with(['items', 'sellerOrders'])
            ->findOrFail($orderId);

        /** @var OrderItem $item */
        $item = $order->items->firstWhere('id', (int)$data['order_item_id']);
        if (!$item) {
            return response()->json(['message' => 'Item does not belong to this order.'], 404);
        }

        
        if ($item->status === OrderItem::STATUS_CANCELED) {
            return response()->json(['message' => 'This item was canceled. No dispute allowed.'], 422);
        }
        if ($order->payment_status === 'refunded') {
            return response()->json(['message' => 'Order is fully refunded. Nothing to dispute.'], 422);
        }
        if ($item->dispute_status && $item->dispute_status !== 'none') {
            
            return response()->json([
                'item' => [
                    'id'              => $item->id,
                    'dispute_status'  => $item->dispute_status,
                    'dispute_reason'  => $item->dispute_reason,
                    'conversation_id' => $item->conversation_id,
                    'already_open'    => true,
                ]
            ], 200);
        }

        
        $seller      = $order->sellerOrders->firstWhere('id', $item->seller_order_id);
        $deliveredAt = $seller?->delivered_at;
        $windowDays  = (int)($order->return_window_days ?? 14);

        $allowed = true;
        if ($deliveredAt) {
            $allowed = now()->diffInDays($deliveredAt) <= $windowDays;
        }
        if (!$allowed) {
            return response()->json(['message' => 'Dispute window expired for this item.'], 422);
        }

        
        DB::transaction(function () use ($request, $order, $item, $data) {
            $item->dispute_status = 'open';
            $item->dispute_reason = $data['reason'];
            $item->save();

            
            $order->dispute_status = 'open';
            $order->save();

            
            $convId = $this->ensureDisputeConversation($order, $item);

            $now = now();
            $payload = [
                'conversation_id' => $convId,
                'sender_id'       => (int)$request->user()->id,
                'message'         => 'Dispute opened: '.$data['reason'],
                'attachments'     => null,
                'is_read'         => 0,
                'read_at'         => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
            if (Schema::hasColumn('messages', 'type'))       { $payload['type'] = 'user'; }
            if (Schema::hasColumn('messages', 'visibility')) { $payload['visibility'] = 'public'; }

            DB::table('messages')->insert($payload);

            if (Schema::hasColumn('conversations', 'last_message_at')) {
                DB::table('conversations')->where('id', $convId)->update([
                    'last_message_at' => $now,
                    'updated_at'      => $now,
                ]);
            }

            if (!$item->conversation_id) {
                $item->conversation_id = $convId;
                $item->save();
            }
        });

        $item->refresh();

        return response()->json([
            'item' => [
                'id'              => $item->id,
                'dispute_status'  => $item->dispute_status,
                'dispute_reason'  => $item->dispute_reason,
                'conversation_id' => $item->conversation_id,
            ],
            'order' => [
                'id'             => $order->id,
                'order_number'   => $order->order_number,
                'dispute_status' => 'open',
            ],
        ], 201);
    }

    /**
     * GET /buyer/disputes/{orderItemId}
     * Show one disputed item (ensures ownership).
     */
    public function show(Request $request, $orderItemId)
    {
        $userId = $request->user()->id;

        $item = OrderItem::query()
            ->select([
                'order_items.*',
                'orders.order_number',
                'orders.user_id',
                'orders.payment_status',
                'orders.currency',
                'orders.return_window_days',
                'seller_orders.vendor_id',
                'seller_orders.status as seller_status',
                'seller_orders.shipped_at',
                'seller_orders.delivered_at',
            ])
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('seller_orders', 'seller_orders.id', '=', 'order_items.seller_order_id')
            ->where('orders.user_id', $userId)
            ->where('order_items.id', (int)$orderItemId)
            ->firstOrFail();

        return response()->json($item);
    }

    /**
     * POST /buyer/disputes/{orderItemId}/close
     * Buyer marks the dispute resolved (no refund logic here).
     * Body: { reason?: string }
     */
    public function close(Request $request, $orderItemId)
    {
        $data = $request->validate([
            'reason' => ['nullable','string','max:255'],
        ]);

        $userId = $request->user()->id;

        /** @var OrderItem $item */
        $item = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.user_id', $userId)
            ->where('order_items.id', (int)$orderItemId)
            ->select('order_items.*')
            ->firstOrFail();

        if ($item->dispute_status === 'none') {
            return response()->json(['message' => 'No active dispute on this item.'], 422);
        }

        DB::transaction(function () use ($item, $data, $userId) {
            
            $item->dispute_status = 'resolved_buyer';
            if (!empty($data['reason'])) {
                $item->dispute_reason = trim(($item->dispute_reason ? $item->dispute_reason.' | ' : '') . 'buyer closed: '.$data['reason']);
            }
            $item->save();

            
            if ($item->conversation_id) {
                $now = now();
                $payload = [
                    'conversation_id' => (int)$item->conversation_id,
                    'sender_id'       => (int)$userId,
                    'message'         => 'Buyer closed the dispute.'.(!empty($data['reason']) ? ' Reason: '.$data['reason'] : ''),
                    'attachments'     => null,
                    'is_read'         => 0,
                    'read_at'         => null,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
                if (Schema::hasColumn('messages', 'type'))       { $payload['type'] = 'system'; }
                if (Schema::hasColumn('messages', 'visibility')) { $payload['visibility'] = 'public'; }

                DB::table('messages')->insert($payload);

                if (Schema::hasColumn('conversations', 'status')) {
                    DB::table('conversations')->where('id', $item->conversation_id)->update(['status' => 'closed', 'updated_at' => $now]);
                }
                if (Schema::hasColumn('conversations', 'last_message_at')) {
                    DB::table('conversations')->where('id', $item->conversation_id)->update(['last_message_at' => $now]);
                }
            }

            
            $order = Order::find($item->order_id);
            if ($order) {
                $hasOpen = OrderItem::where('order_id', $order->id)
                    ->where('dispute_status', 'open')
                    ->exists();
                $order->dispute_status = $hasOpen ? 'open' : 'none';
                $order->save();
            }
        });

        return response()->json([
            'item' => [
                'id'              => $item->id,
                'dispute_status'  => 'resolved_buyer',
                'dispute_reason'  => $item->fresh()->dispute_reason,
                'conversation_id' => $item->conversation_id,
            ],
        ]);
    }

    /**
     * POST /buyer/disputes/{orderItemId}/messages
     * Body: { message:string, attachments?: string[] }
     */
    public function message(Request $request, $orderItemId)
    {
        $data = $request->validate([
            'message'       => ['required','string','max:5000'],
            'attachments'   => ['nullable','array'],
            'attachments.*' => ['string'], 
        ]);

        $user = $request->user();

        
        $item = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.user_id', $user->id)
            ->where('order_items.id', (int)$orderItemId)
            ->select('order_items.*', 'orders.id as _order_id', 'orders.order_number as _order_number')
            ->firstOrFail();

        if ($item->dispute_status === 'none') {
            return response()->json(['message' => 'No active dispute on this item. Open one first.'], 422);
        }

        
        if (empty($item->conversation_id)) {
            $order = Order::findOrFail($item->_order_id);
            $convId = $this->ensureDisputeConversation($order, $item);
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
        if (Schema::hasColumn('messages', 'type'))       { $payload['type'] = 'user'; }
        if (Schema::hasColumn('messages', 'visibility')) { $payload['visibility'] = 'public'; }

        $msgId = DB::table('messages')->insertGetId($payload);

        if (Schema::hasColumn('conversations', 'last_message_at')) {
            DB::table('conversations')->where('id', $convId)->update([
                'last_message_at' => $now,
                'updated_at'      => $now,
            ]);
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

    /**
     * GET /buyer/disputes/{orderItemId}/messages
     */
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

    /**
     * POST /buyer/disputes/{orderItemId}/escalate
     * Body: { reason?: string }
     */
    public function escalate(Request $request, $orderItemId)
    {
        $data = $request->validate([
            'reason' => ['nullable','string','max:5000'],
        ]);

        $user = $request->user();

        /** @var OrderItem $item */
        $item = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.user_id', $user->id)
            ->where('order_items.id', (int)$orderItemId)
            ->select('order_items.*', 'orders.id as _order_id', 'orders.order_number')
            ->firstOrFail();

        
        if (empty($item->conversation_id)) {
            $convId = $this->ensureDisputeConversation(Order::findOrFail($item->_order_id), $item);
            $item->conversation_id = $convId;
            $item->save();
        } else {
            $convId = (int) $item->conversation_id;
        }

        
        $now = now();
        $update = ['updated_at' => $now];
        if (Schema::hasColumn('conversations','escalated'))        { $update['escalated'] = true; }
        if (Schema::hasColumn('conversations','escalated_at'))     { $update['escalated_at'] = $now; }
        
        DB::table('conversations')->where('id', $convId)->update($update);

        
        $payload = [
            'conversation_id' => $convId,
            'sender_id'       => $user->id,
            'message'         => 'Buyer escalated this thread to support.'.(!empty($data['reason']) ? ' Reason: '.$data['reason'] : ''),
            'attachments'     => null,
            'is_read'         => 0,
            'read_at'         => null,
            'created_at'      => $now,
            'updated_at'      => $now,
        ];
        if (Schema::hasColumn('messages','type'))       { $payload['type'] = 'system'; }
        if (Schema::hasColumn('messages','visibility')) { $payload['visibility'] = 'public'; }

        DB::table('messages')->insert($payload);

        if (Schema::hasColumn('conversations','last_message_at')) {
            DB::table('conversations')->where('id',$convId)->update(['last_message_at' => $now]);
        }

        return response()->json([
            'message'      => 'Thread escalated to support.',
            'conversation' => ['id' => $convId, 'escalated' => true, 'escalated_at' => $now->toISOString()],
            'item_id'      => $item->id,
        ], 201);
    }

    
    private function ensureDisputeConversation(Order $order, OrderItem $item): int
    {
        if ($item->conversation_id) {
            
            if (Schema::hasColumn('conversations','updated_at')) {
                DB::table('conversations')->where('id', (int)$item->conversation_id)->update(['updated_at' => now()]);
            }
            return (int) $item->conversation_id;
        }

        $now = now();
        $payload = [
            'buyer_id'   => $order->user_id,
            'vendor_id'  => $item->vendor_id,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (Schema::hasColumn('conversations', 'product_id'))        { $payload['product_id'] = $item->product_id; }
        if (Schema::hasColumn('conversations', 'subject'))           { $payload['subject'] = 'Dispute '.$order->order_number.' (item #'.$item->id.')'; }
        if (Schema::hasColumn('conversations', 'status'))            { $payload['status'] = 'open'; }
        if (Schema::hasColumn('conversations', 'last_message_at'))   { $payload['last_message_at'] = $now; }
        if (Schema::hasColumn('conversations', 'assigned_admin_id')) { $payload['assigned_admin_id'] = null; }
        if (Schema::hasColumn('conversations', 'escalated'))         { $payload['escalated'] = false; }
        if (Schema::hasColumn('conversations', 'escalated_at'))      { $payload['escalated_at'] = null; }

        return (int) DB::table('conversations')->insertGetId($payload);
    }
}
