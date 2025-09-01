<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Payment;
use App\Models\Order;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $secret = config('services.stripe.webhook_secret');
        if (!$secret) return response('Webhook secret not configured', 500);

        $payload   = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (\UnexpectedValueException $e) {
            return response('Invalid payload', 400);
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            return response('Invalid signature', 400);
        }

        switch ($event->type) {
            
            case 'payment_intent.succeeded':
            case 'payment_intent.processing':
            case 'payment_intent.payment_failed':
            case 'payment_intent.canceled':
            {
                $pi = $event->data->object; 
                $this->syncPaymentIntent($pi, $event->type);
                break;
            }

            
            case 'charge.refunded':            
            case 'charge.refund.updated':      
            case 'refund.created':             
            case 'refund.updated':             
            {
                $obj = $event->data->object;
                $this->handleRefund($obj);
                break;
            }

            default:
                
                break;
        }

        return response()->json(['received' => true]);
    }

    protected function syncPaymentIntent($pi, string $type): void
    {
        
        $map = [
            'succeeded'               => 'completed',
            'processing'              => 'processing',
            'requires_payment_method' => 'failed',
            'requires_action'         => 'pending',
            'canceled'                => 'cancelled',
        ];

        $status = $map[$pi->status] ?? 'pending';
        $latestChargeId = $pi->latest_charge ?: null;
        $orderId = null;

        if (!empty($pi->metadata)) {
            $meta = (array) $pi->metadata;
            if (isset($meta['order_id']) && is_numeric($meta['order_id'])) {
                $orderId = (int) $meta['order_id'];
            }
        }

        $payment = Payment::where('payment_id', $pi->id)->first();
        if (!$payment && $orderId) {
            $payment = Payment::where('order_id', $orderId)
                ->where('payment_method', 'stripe')
                ->whereIn('status', ['pending','processing'])
                ->latest('id')
                ->first();

            if ($payment) $payment->payment_id = $pi->id;
        }

        if (!$payment) {
            Log::warning('Stripe webhook: payment row not found for PI; skipping insert', [
                'pi' => $pi->id,
                'pi_status' => $pi->status,
                'meta_order_id' => $orderId,
            ]);
            
            if ($orderId) $this->maybeTouchOrderFromPI($orderId, $pi);
            return;
        }

        $payment->status   = $status;
        $payment->currency = strtoupper($pi->currency ?? $payment->currency ?? 'MAD');

        if (isset($pi->amount)) $payment->amount = round(($pi->amount / 100), 2);
        if ($latestChargeId)   $payment->transaction_id = $latestChargeId;

        $payment->payment_details = [
            'intent' => [
                'id'            => $pi->id,
                'status'        => $pi->status,
                'amount'        => $pi->amount ?? null,
                'currency'      => $pi->currency ?? null,
                'latest_charge' => $latestChargeId,
                'metadata'      => isset($meta) ? $meta : new \stdClass(),
            ],
            'event_type' => $type,
        ];

        if ($status === 'completed' && !$payment->processed_at) {
            $payment->processed_at = now();
        }

        $payment->save();

        
        if ($payment->order_id) {
            $this->maybeTouchOrderFromPI((int)$payment->order_id, $pi);
        }
    }

    protected function maybeTouchOrderFromPI(int $orderId, $pi): void
    {
        $order = Order::find($orderId);
        if (!$order) return;

        $s = (string) ($pi->status ?? '');
        if ($s === 'succeeded') {
            $order->payment_status = 'paid';
            $order->paid_at = $order->paid_at ?? now();
            $order->status = 'paid';
        } elseif ($s === 'canceled' || $s === 'requires_payment_method') {
            $order->payment_status = 'unpaid';
            $order->paid_at = null;
            if ($order->status === 'paid') {
                
            }
        }
        
        $order->save();
    }

    /**
     * Handle both refund objects and charge objects that include refunds.
     * - Updates Payment->payment_details['refunds'] (array of refund entries)
     * - Sets Payment.status to 'refunded' or 'partially_refunded'
     * - Sets Order.payment_status accordingly; optionally flips Order.status to 'refunded' if fully refunded & was delivered.
     *
     * @param array|\Stripe\Refund|\Stripe\Charge $obj
     */
    protected function handleRefund($obj): void
    {
        
        $obj = is_object($obj) ? $obj->toArray() : (array) $obj;

        $isRefund = (($obj['object'] ?? null) === 'refund');
        $refund   = $isRefund ? $obj : null;
        $chargeId = $refund['charge'] ?? ($obj['id'] ?? null);
        if (!$chargeId) return;

        /** @var Payment|null $payment */
        $payment = Payment::where('payment_method','stripe')
            ->where('transaction_id', $chargeId)
            ->first();

        if (!$payment) {
            
            Log::info('Refund event for unknown charge; will skip', ['charge' => $chargeId]);
            return;
        }

        
        $details = (array) ($payment->payment_details ?? []);
        $list    = $details['refunds'] ?? [];

        if ($refund) {
            
            $idx = null;
            foreach ($list as $i => $r) {
                if (($r['id'] ?? null) === ($refund['id'] ?? null)) { $idx = $i; break; }
            }
            $entry = [
                'id'         => $refund['id'] ?? null,
                'amount'     => isset($refund['amount']) ? ($refund['amount'] / 100.0) : null,
                'currency'   => isset($refund['currency']) ? strtoupper($refund['currency']) : null,
                'status'     => $refund['status'] ?? null,
                'order_item' => $refund['metadata']['order_item_id'] ?? null,
                'raw'        => $refund,
            ];
            if ($idx === null) $list[] = $entry; else $list[$idx] = $entry;

        } elseif (($obj['object'] ?? '') === 'charge' && !empty($obj['refunds']['data'])) {
            
            $list = array_map(function ($r) {
                return [
                    'id'         => $r['id'] ?? null,
                    'amount'     => isset($r['amount']) ? ($r['amount'] / 100.0) : null,
                    'currency'   => isset($r['currency']) ? strtoupper($r['currency']) : null,
                    'status'     => $r['status'] ?? null,
                    'order_item' => $r['metadata']['order_item_id'] ?? null,
                    'raw'        => $r,
                ];
            }, $obj['refunds']['data']);
        }

        $details['refunds'] = array_values($list);
        $payment->payment_details = $details;

        
        $totalRefunded = collect($details['refunds'])->sum('amount');
        $captured      = (float) ($payment->amount ?? 0);

        if ($captured > 0 && $totalRefunded >= $captured - 0.01) {
            
            $payment->status = 'refunded';
            $payment->processed_at = $payment->processed_at ?: now();
            $payment->save();

            $order = Order::find($payment->order_id);
            if ($order) {
                $order->payment_status = 'refunded';
                
                if ($order->status === 'delivered') {
                    $order->status = 'refunded';
                }
                $order->save();
            }
        } else {
            
            $payment->status = 'partially_refunded';
            $payment->save();

            $order = Order::find($payment->order_id);
            if ($order && $order->payment_status !== 'refunded') {
                $order->payment_status = 'partially_refunded';
                $order->save();
            }
        }
    }

    /**
     * Legacy helper kept for reference — no longer used now that handleRefund
     * covers both refund & charge events with granular tracking.
     */
    protected function markRefundedFromCharge($ch): void
    {
        $piId = $ch->payment_intent ?? null;
        $payment = $piId
            ? Payment::where('payment_id', $piId)->first()
            : Payment::where('transaction_id', $ch->id)->first();

        if (!$payment) return;

        $payment->status = 'refunded';
        $payment->payment_details = array_merge($payment->payment_details ?? [], [
            'refund' => [
                'charge_id' => $ch->id,
                'amount'    => $ch->amount_refunded ?? null,
                'currency'  => $ch->currency ?? null,
            ],
        ]);
        $payment->save();

        if ($payment->order_id) {
            $order = Order::find($payment->order_id);
            if ($order) {
                $refAmt   = (int) ($ch->amount_refunded ?? 0);
                $chargeAmt= (int) ($ch->amount ?? 0);
                $order->payment_status = ($refAmt > 0 && $chargeAmt > 0 && $refAmt < $chargeAmt)
                    ? 'partially_refunded'
                    : 'refunded';
                $order->save();
            }
        }
    }
}
