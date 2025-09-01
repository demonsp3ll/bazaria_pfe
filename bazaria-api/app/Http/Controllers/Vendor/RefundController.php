<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\OrderItem;
use App\Models\Order;
use App\Models\Payment;
use Stripe\StripeClient;

class RefundController extends Controller
{
    /** POST /vendor/order-items/{id}/refund
     * Body: { amount?: number }  // defaults to line total
     */
    public function refundItem(Request $request, int $id)
    {
        $vendorId = (int) ($request->user()->vendor->id ?? 0);

        
        if (config('payments.mor', 'platform') === 'platform') {
            return response()->json([
                'message' => 'Refunds are processed by admins on this platform. Please open/continue the dispute or contact support.'
            ], 403);
        }

        /** @var OrderItem $item */
        $item = OrderItem::with(['order'])
            ->where('id', $id)
            ->where('vendor_id', $vendorId)
            ->firstOrFail();

        $request->validate([
            'amount' => ['nullable','numeric','min:0.01'],
        ]);

        
        $order = $item->order()->firstOrFail();
        if (($order->payment_status ?? '') !== 'paid') {
            return response()->json(['message' => 'Order is not paid. Cannot refund.'], 422);
        }

        /** @var Payment $payment */
        $payment = Payment::where('order_id', $order->id)
            ->where('payment_method', 'stripe')
            ->first();

        if (!$payment || !$payment->transaction_id) {
            return response()->json(['message' => 'Stripe charge not found for this order.'], 422);
        }

        $amountMajor = (float) ($request->input('amount') ?: $item->total_price);
        if ($amountMajor <= 0) {
            return response()->json(['message' => 'Invalid refund amount.'], 422);
        }

        $stripe = new StripeClient(config('services.stripe.secret'));
        $amountMinor = (int) round($amountMajor * 100);

        $refund = $stripe->refunds->create([
            'charge'   => $payment->transaction_id,
            'amount'   => $amountMinor,
            'metadata' => [
                'order_id'      => (string)$order->id,
                'order_item_id' => (string)$item->id,
                'initiated_by'  => 'vendor',
                'vendor_id'     => (string)$vendorId,
            ],
        ]);

        
        $details = (array) ($payment->payment_details ?? []);
        $details['refunds'] = array_values(array_merge($details['refunds'] ?? [], [[
            'id'         => $refund->id,
            'amount'     => $refund->amount / 100.0,
            'currency'   => strtoupper($refund->currency),
            'status'     => $refund->status,
            'order_item' => $item->id,
            'created'    => now()->toISOString(),
        ]]));
        $payment->payment_details = $details;
        $payment->save();

        return response()->json([
            'message'  => 'Refund initiated.',
            'refund'   => ['id' => $refund->id, 'status' => $refund->status],
        ], 201);
    }

    public function refundOrder(Request $request, int $order)
    {
        $vendorId = (int) ($request->user()->vendor->id ?? 0);

        
        if (config('payments.mor', 'platform') === 'platform') {
            return response()->json([
                'message' => 'Refunds are processed by admins on this platform. Please open/continue the dispute or contact support.'
            ], 403);
        }

        
        $hasAny = DB::table('seller_orders')
            ->where('order_id', $order)
            ->where('vendor_id', $vendorId)
            ->exists();

        if (!$hasAny) return response()->json(['message' => 'Order not found for this vendor'], 404);

        $o = Order::find($order);
        if (!$o) return response()->json(['message' => 'Order not found'], 404);

        $payment = $this->findStripePaymentForOrder($o->id);
        if (!$payment) return response()->json(['message' => 'No Stripe payment found for this order'], 422);

        $request->validate([
            'amount' => ['nullable','numeric','min:0.01'],
        ]);

        
        $amount = (float) ($request->input('amount', $payment->amount ?? 0));
        $amountCents = (int) round($amount * 100);
        if ($amountCents <= 0) return response()->json(['message' => 'Amount must be > 0'], 422);

        $params = [
            'amount'   => $amountCents,
            'reason'   => 'requested_by_customer',
            'metadata' => [
                'order_id'     => (int)$o->id,
                'order_number' => (string) $o->order_number,
                'by'           => 'vendor',
                'vendor_id'    => $vendorId,
                'scope'        => 'order',
            ],
        ];
        if (!empty($payment->transaction_id)) {
            $params['charge'] = $payment->transaction_id;
        } else {
            $params['payment_intent'] = $payment->payment_id;
        }

        $idempotencyKey = 'refund:order:'.$o->id.':'.md5(json_encode([$amountCents, $payment->id]));
        $stripe = $this->stripe();
        $refund = $stripe->refunds->create($params, ['idempotency_key' => $idempotencyKey]);

        
        $convs = DB::table('order_items as oi')
            ->join('seller_orders as so', 'so.id', '=', 'oi.seller_order_id')
            ->where('oi.order_id', $o->id)
            ->where('so.vendor_id', $vendorId)
            ->whereNotNull('oi.conversation_id')
            ->pluck('oi.conversation_id')
            ->unique()
            ->all();

        if ($convs) {
            $now = now();
            foreach ($convs as $cid) {
                DB::table('messages')->insert([
                    'conversation_id' => (int)$cid,
                    'sender_id'       => (int)$request->user()->id,
                    'message'         => sprintf(
                        'Vendor issued an order-level refund of %.2f %s (Stripe refund %s).',
                        $amount, strtoupper($o->currency ?? $payment->currency ?? 'MAD'), $refund->id
                    ),
                    'attachments'     => null,
                    'is_read'         => 0,
                    'read_at'         => null,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            }
            if (Schema::hasColumn('conversations', 'last_message_at')) {
                DB::table('conversations')->whereIn('id', $convs)->update([
                    'last_message_at' => $now,
                    'updated_at'      => $now,
                ]);
            }
        }

        return response()->json([
            'refund' => [
                'id'       => $refund->id,
                'status'   => $refund->status,
                'amount'   => $amount,
                'currency' => strtoupper($o->currency ?? $payment->currency ?? 'MAD'),
            ],
            'message' => 'Refund created. Stripe webhooks will sync order/payment states.',
        ], 201);
    }
}
