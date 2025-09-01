<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\OrderItem;
use App\Models\Order;
use App\Models\Payment;

class ReturnController extends Controller
{
    public function update(Request $request, int $orderItemId)
    {
        $vendorId = (int) ($request->user()->vendor->id ?? 0);

        $data = $request->validate([
            'action' => ['required','in:approve,reject,mark_received,recommend_refund'],
            'amount' => ['nullable','numeric','min:0.01'], 
            'note'   => ['nullable','string','max:500'],
        ]);

        /** @var OrderItem $item */
        $item = OrderItem::query()
            ->where('id', $orderItemId)
            ->where('vendor_id', $vendorId)
            ->firstOrFail();

        
        if (strtolower($item->return_status) === 'none') {
            return response()->json(['message' => 'No return exists for this item.'], 422);
        }

        $now = now();
        $status = strtolower($item->return_status);

        switch ($data['action']) {
            case 'approve':
                
                if ($status !== 'requested') {
                    return response()->json(['message' => 'Return not in requested state.'], 422);
                }
                $item->return_status = 'approved';
                $item->return_approved_at = $now;
                $item->save();
                $this->dropNote($item, $request->user()->id, 'Vendor approved the return.');
                return response()->json(['return_status' => 'approved', 'message' => 'Return approved.']);

            case 'reject':
                if (!in_array($status, ['requested','approved'], true)) {
                    return response()->json(['message' => 'Cannot reject in the current state.'], 422);
                }
                $item->return_status = 'rejected';
                $item->return_reason = trim(($item->return_reason ? $item->return_reason.' | ' : '').($data['note'] ?? 'Rejected by vendor'));
                $item->save();
                $this->dropNote($item, $request->user()->id, 'Vendor rejected the return.'.($data['note'] ? ' Note: '.$data['note'] : ''));
                return response()->json(['return_status' => 'rejected', 'message' => 'Return rejected.']);

            case 'mark_received':
                if (!in_array($status, ['approved','approved_vendor','requested'], true)) {
                    
                }
                $item->return_status = 'received';
                $item->return_received_at = $now;
                $item->save();
                $this->dropNote($item, $request->user()->id, 'Vendor marked the returned item as received.');

                
                if ($item->variant_id && $item->quantity > 0) {
                    $variant = \App\Models\ProductVariant::find($item->variant_id);
                    if ($variant) {
                        $before = (int) $variant->stock_quantity;
                        $variant->increment('stock_quantity', (int)$item->quantity);
                        $after = $before + (int)$item->quantity;

                        \App\Support\Stock::move($variant, (int)$item->quantity, 'return', [
                            'order_id'        => $item->order_id,
                            'seller_order_id' => $item->seller_order_id,
                            'order_item_id'   => $item->id,
                            'balance_after'   => $after,
                            'reason'          => 'return_received',
                            'caused_by'       => (int)$request->user()->id,
                        ]);
                    }
                }

                return response()->json(['return_status' => 'received', 'message' => 'Marked as received and restocked.']);

            case 'recommend_refund':
                
                $order = Order::findOrFail($item->order_id);
                $cap   = $this->remainingCap($order->id, $item->id, (float)$item->total_price);
                $req   = (float)($data['amount'] ?? $cap);
                if ($req <= 0) {
                    return response()->json(['message' => 'Nothing left to refund for this item.'], 422);
                }
                if ($req - $cap > 0.0001) {
                    return response()->json([
                        'message' => 'Amount exceeds remaining refundable cap.',
                        'max_refundable' => $cap,
                    ], 422);
                }
                
                $item->return_status = 'pending_admin_refund';
                $item->save();

                $note = 'Vendor recommended a refund of '.number_format($req, 2).' '.strtoupper($order->currency ?? 'MAD').'.';
                if (!empty($data['note'])) $note .= ' Note: '.$data['note'];
                $this->dropNote($item, $request->user()->id, $note);

                
                DB::table('return_recommendations')->insertOrIgnore([
                    'order_id'      => $order->id,
                    'order_item_id' => $item->id,
                    'vendor_id'     => $vendorId,
                    'amount'        => $req,
                    'currency'      => strtoupper($order->currency ?? 'MAD'),
                    'status'        => 'pending',   
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);

                return response()->json([
                    'return_status' => 'pending_admin_refund',
                    'recommended'   => ['amount' => $req, 'currency' => strtoupper($order->currency ?? 'MAD')],
                    'message'       => 'Refund recommendation sent to admins.',
                ]);
        }

        return response()->json(['message' => 'Unhandled action'], 422);
    }

    private function remainingCap(int $orderId, int $orderItemId, float $lineTotal): float
    {
        $already = 0.0;
        /** @var Payment|null $payment */
        $payment = Payment::where('order_id', $orderId)->where('payment_method','stripe')->first();
        if ($payment && is_array($payment->payment_details ?? null)) {
            $refunds = (array) ($payment->payment_details['refunds'] ?? []);
            foreach ($refunds as $r) {
                $for = (int)($r['order_item'] ?? $r['order_item_id'] ?? 0);
                if ($for === $orderItemId && isset($r['amount'])) {
                    $already += (float)$r['amount'];
                }
            }
        }
        return max(0.0, round($lineTotal - $already, 2));
    }

    private function dropNote(OrderItem $item, int $senderId, string $text): void
    {
        if (!$item->conversation_id) return;
        $now = now();
        DB::table('messages')->insert([
            'conversation_id' => (int)$item->conversation_id,
            'sender_id'       => (int)$senderId,
            'message'         => $text,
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
}
