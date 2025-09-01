<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Stripe\StripeClient;
use App\Models\Payment;

class PaymentController extends Controller
{
    public function createIntent(Request $request)
    {
        $data = $request->validate([
            'order_id' => ['nullable','integer'],
            'amount'   => ['required','numeric','min:0.5'],   
            'currency' => ['sometimes','string','size:3'],
            'metadata' => ['sometimes','array'],
        ]);

        $orderId     = isset($data['order_id']) ? (int) $data['order_id'] : null;
        $amountMajor = (float) $data['amount'];
        $amountMinor = (int) round($amountMajor * 100);
        $currency    = strtolower($data['currency'] ?? config('services.stripe.currency', 'usd'));

        $stripe = new StripeClient(config('services.stripe.secret'));

        $baseMeta = ['env' => app()->environment()];
        if ($orderId) $baseMeta['order_id'] = (string) $orderId;
        $meta = array_merge($baseMeta, $data['metadata'] ?? []);

        
        $existing = null;
        if ($orderId) {
            $existing = Payment::where('order_id', $orderId)
                ->where('payment_method', 'stripe')
                ->whereIn('status', ['pending','processing'])
                ->latest('id')
                ->first();
        }

        if ($existing && $existing->payment_id) {
            $pi = $stripe->paymentIntents->retrieve($existing->payment_id);

            $needsUpdate = ($pi->amount !== $amountMinor) || (strtolower($pi->currency) !== $currency);
            $update = [
                'metadata'       => $meta,
                'capture_method' => 'automatic', 
            ];
            if ($needsUpdate) {
                $update['amount']   = $amountMinor;
                $update['currency'] = $currency;
            }
            $pi = $stripe->paymentIntents->update($pi->id, $update);
        } else {
            $pi = $stripe->paymentIntents->create(
                [
                    'amount'                    => $amountMinor,
                    'currency'                  => $currency,
                    'automatic_payment_methods' => ['enabled' => true, 'allow_redirects' => 'never'],
                    'capture_method'            => 'automatic', 
                    'metadata'                  => $meta,
                    'description'               => $orderId ? ('Order '.$orderId) : 'Bazaria checkout',
                ],
                [
                    'idempotency_key' => $orderId ? ('pi_order_'.$orderId) : null,
                ]
            );

            if ($orderId) {
                Payment::updateOrCreate(
                    ['order_id' => $orderId, 'payment_method' => 'stripe'],
                    [
                        'payment_id'      => $pi->id,
                        'status'          => 'pending',
                        'amount'          => $amountMajor,
                        'currency'        => strtoupper($currency),
                        'payment_details' => ['intent' => ['id' => $pi->id, 'status' => $pi->status]],
                        'transaction_id'  => null,
                        'processed_at'    => null,
                    ]
                );
            }
        }

        return response()->json([
            'payment_intent' => $pi->id,
            'client_secret'  => $pi->client_secret,
        ]);
    }
}
