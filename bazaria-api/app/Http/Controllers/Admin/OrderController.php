<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\Order;

class OrderController extends Controller
{
    protected function baseQuery(Request $request)
    {
        $search        = trim((string)$request->query('search', ''));
        $status        = trim((string)$request->query('status', ''));
        $paymentStatus = trim((string)$request->query('payment_status', ''));
        $disputeStatus = trim((string)$request->query('dispute_status', ''));
        $vendorName    = trim((string)$request->query('vendor_name', ''));
        $minAmount     = $request->query('min_amount', null);
        $maxAmount     = $request->query('max_amount', null);
        $dateFrom      = trim((string)$request->query('date_from', ''));
        $dateTo        = trim((string)$request->query('date_to', ''));
        $sortBy        = trim((string)$request->query('sortBy', 'created_desc'));

        $hasPaymentStatus = Schema::hasColumn('orders', 'payment_status');
        $hasCurrency      = Schema::hasColumn('orders', 'currency');
        $hasStatus        = Schema::hasColumn('orders', 'status');
        $hasOrderNumber   = Schema::hasColumn('orders', 'order_number');

        $hasTotalAmount   = Schema::hasColumn('orders', 'total_amount');
        $hasTotal         = Schema::hasColumn('orders', 'total');
        $amountCol        = $hasTotalAmount ? 'total_amount' : ($hasTotal ? 'total' : null);

        $q = Order::query()
            ->with([
                'user:id,first_name,last_name,email',
                'sellerOrders.vendor:id,shop_name,shop_slug',
                'items.product:id,name',
                'payment',
            ])
            ->select('orders.*');

        if ($search !== '') {
            $like = '%'.$search.'%';
            $q->where(function ($w) use ($like, $hasOrderNumber) {
                if ($hasOrderNumber) {
                    $w->where('orders.order_number', 'like', $like);
                }
                if (ctype_digit(trim($like, '%'))) {
                    $w->orWhere('orders.id', (int)trim($like, '%'));
                }
                $w->orWhereHas('user', function ($u) use ($like) {
                    $u->where('email', 'like', $like)
                      ->orWhere('first_name', 'like', $like)
                      ->orWhere('last_name', 'like', $like)
                      ->orWhereRaw("concat(first_name,' ',last_name) like ?", [$like]);
                });
            });
        }

        if ($status !== '' && $hasStatus) {
            $q->where('orders.status', $status);
        }

        if ($paymentStatus !== '') {
            if ($hasPaymentStatus) {
                $q->where('orders.payment_status', $paymentStatus);
            } else {
                $q->whereHas('payment', fn($p) => $p->where('status', $paymentStatus));
            }
        }

        if (Schema::hasTable('refund_requests')) {
            if ($disputeStatus !== '') {
                if ($disputeStatus === 'none') {
                    $q->whereNotExists(function ($s) {
                        $s->selectRaw(1)
                          ->from('refund_requests as rr')
                          ->whereColumn('rr.order_id', 'orders.id');
                    });
                } else {
                    $map = [
                        'open'           => ['open','submitted'],
                        'investigating'  => ['investigating','in_review'],
                        'resolved'       => ['resolved','closed','refunded'],
                    ];
                    $statuses = $map[$disputeStatus] ?? [$disputeStatus];
                    $q->whereExists(function ($s) use ($statuses) {
                        $s->selectRaw(1)
                          ->from('refund_requests as rr')
                          ->whereColumn('rr.order_id', 'orders.id')
                          ->when(Schema::hasColumn('refund_requests','status'), fn($qq) =>
                              $qq->whereIn('rr.status', $statuses)
                          );
                    });
                }
            }
        }

        if ($vendorName !== '') {
            $like = '%'.$vendorName.'%';
            $q->whereHas('sellerOrders.vendor', function ($sv) use ($like) {
                $sv->where('shop_name', 'like', $like)
                   ->orWhere('shop_slug', 'like', $like);
            });
        }

        if ($amountCol) {
            if ($minAmount !== null && $minAmount !== '') {
                $q->where("orders.$amountCol", '>=', (float)$minAmount);
            }
            if ($maxAmount !== null && $maxAmount !== '') {
                $q->where("orders.$amountCol", '<=', (float)$maxAmount);
            }
        }

        if ($dateFrom !== '') $q->whereDate('orders.created_at', '>=', $dateFrom);
        if ($dateTo   !== '') $q->whereDate('orders.created_at', '<=', $dateTo);

        switch ($sortBy) {
            case 'created_asc':
                $q->orderBy('orders.created_at', 'asc'); break;
            case 'amount_desc':
                $q->when($amountCol, fn($qq) => $qq->orderBy("orders.$amountCol", 'desc'))
                  ->when(!$amountCol, fn($qq) => $qq->orderBy('orders.created_at', 'desc'));
                break;
            case 'amount_asc':
                $q->when($amountCol, fn($qq) => $qq->orderBy("orders.$amountCol", 'asc'))
                  ->when(!$amountCol, fn($qq) => $qq->orderBy('orders.created_at', 'desc'));
                break;
            case 'status':
                $q->when($hasStatus, fn($qq) => $qq->orderBy('orders.status'))
                  ->orderBy('orders.created_at', 'desc');
                break;
            default:
                $q->orderBy('orders.created_at', 'desc');
        }

        return [$q, $amountCol, $hasPaymentStatus, $hasCurrency];
    }

    public function index(Request $request)
    {
        [$q, $amountCol, $hasPaymentStatus, $hasCurrency] = $this->baseQuery($request);

        $perPage = min(100, max(1, (int)$request->query('per_page', 20)));
        $page = $q->paginate($perPage)->through(function ($o) use ($amountCol, $hasPaymentStatus, $hasCurrency) {
            $customer = $o->user;
            $name = trim(($customer->first_name ?? '').' '.($customer->last_name ?? ''));
            return [
                'id'             => $o->id,
                'order_number'   => $o->order_number ?? null,
                'status'         => $o->status ?? null,
                'payment_status' => $hasPaymentStatus ? ($o->payment_status ?? null) : ($o->payment->status ?? null),
                'total_amount'   => $amountCol ? (float)($o->{$amountCol} ?? 0) : null,
                'currency'       => $hasCurrency ? ($o->currency ?? 'MAD') : ($o->payment->currency ?? 'MAD'),
                'created_at'     => $o->created_at,
                'customer_name'  => $name !== '' ? $name : ($customer->email ?? null),
                'customer_email' => $customer->email ?? null,
            ];
        });

        [$base, $amountCol2, $hasPaymentStatus2, $hasCurrency2] = $this->baseQuery($request);
        $total = (clone $base)->reorder()->count();

        $paidCount = (clone $base)->reorder()->where(function ($w) use ($hasPaymentStatus2) {
            if ($hasPaymentStatus2) {
                $w->where('orders.payment_status', 'paid');
            } else {
                $w->where('orders.status', 'paid')
                  ->orWhereIn('orders.status', ['processing','shipped','delivered','completed','refunded']);
            }
        })->count();

        $pendingCount = (clone $base)->reorder()->where(function ($w) use ($hasPaymentStatus2) {
            if ($hasPaymentStatus2) {
                $w->where('orders.payment_status', 'pending');
            } else {
                $w->where('orders.status', 'pending');
            }
        })->count();

        $canceledCount = (clone $base)->reorder()->where('orders.status', 'canceled')->count();

        $disputesCount = 0;
        if (Schema::hasTable('refund_requests')) {
            $disputesCount = (clone $base)->reorder()
                ->whereExists(function ($s) {
                    $s->selectRaw(1)
                      ->from('refund_requests as rr')
                      ->whereColumn('rr.order_id', 'orders.id');
                })
                ->count();
        }

        return response()->json([
            'data'         => $page->items(),
            'current_page' => $page->currentPage(),
            'last_page'    => $page->lastPage(),
            'per_page'     => $page->perPage(),
            'total'        => $page->total(),
            'summary'      => [
                'total'    => $total,
                'paid'     => $paidCount,
                'pending'  => $pendingCount,
                'disputes' => $disputesCount,
                'canceled' => $canceledCount,
            ],
        ]);
    }

    public function show(int $id)
    {
        $hasTotalAmount = Schema::hasColumn('orders', 'total_amount');
        $hasTotal       = Schema::hasColumn('orders', 'total');
        $amountCol      = $hasTotalAmount ? 'total_amount' : ($hasTotal ? 'total' : null);

        $order = Order::query()
            ->with([
                'user:id,first_name,last_name,email',
                'sellerOrders.vendor:id,shop_name,shop_slug',
                'items.product:id,name',
                'payment',
            ])
            ->find($id);

        if (!$order) return response()->json(['message' => 'Order not found'], 404);

        $payload = $order->toArray();
        if ($amountCol) $payload['total_amount'] = (float)($order->{$amountCol} ?? 0);
        if (Schema::hasColumn('orders', 'currency')) {
            $payload['currency'] = $order->currency ?? ($order->payment->currency ?? 'MAD');
        } else {
            $payload['currency'] = $order->payment->currency ?? 'MAD';
        }

        return response()->json($payload);
    }

    public function export(Request $request)
    {
        [$q, $amountCol, $hasPaymentStatus, $hasCurrency] = $this->baseQuery($request);
        $file = 'orders_export_'.now()->format('Y-m-d_H-i').'.csv';

        return response()->streamDownload(function () use ($q, $amountCol, $hasPaymentStatus, $hasCurrency) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID','Order #','Customer','Email','Status','Payment','Total','Currency','Created']);

            $q->orderBy('orders.id')->chunkById(500, function ($chunk) use ($out, $amountCol, $hasPaymentStatus, $hasCurrency) {
                foreach ($chunk as $o) {
                    $cust = $o->user;
                    $name = trim(($cust->first_name ?? '').' '.($cust->last_name ?? ''));
                    $pay  = $hasPaymentStatus ? ($o->payment_status ?? '') : ($o->payment->status ?? '');
                    $total = $amountCol ? (float)($o->{$amountCol} ?? 0) : 0;
                    $cur   = $hasCurrency ? ($o->currency ?? 'MAD') : ($o->payment->currency ?? 'MAD');
                    fputcsv($out, [
                        $o->id,
                        $o->order_number ?? '',
                        $name !== '' ? $name : ($cust->email ?? ''),
                        $cust->email ?? '',
                        $o->status ?? '',
                        $pay,
                        $total,
                        $cur,
                        optional($o->created_at)->toDateTimeString(),
                    ]);
                }
            }, 'orders.id');

            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
