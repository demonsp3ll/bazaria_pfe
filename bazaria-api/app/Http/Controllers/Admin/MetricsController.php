<?php


namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MetricsController extends Controller
{
    public function overview(Request $request)
    {
        $todayStart = now()->startOfDay();
        $weekStart  = now()->subDays(6)->startOfDay();

        $gmvToday = (float) DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.payment_status', 'paid')
            ->where('o.created_at', '>=', $todayStart)
            ->sum('oi.total_price');

        $gmv7d = (float) DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.payment_status', 'paid')
            ->where('o.created_at', '>=', $weekStart)
            ->sum('oi.total_price');

        $ordersToday = (int) DB::table('orders')
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $todayStart)
            ->count();

        $orders7d = (int) DB::table('orders')
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $weekStart)
            ->count();

        $refundsPending = (int) DB::table('refund_requests')
            ->where('status', 'pending')
            ->count();

        $threadsQ = DB::table('conversations')->where('escalated', true);
        if (Schema::hasColumn('conversations', 'status')) {
            $threadsQ->orWhere('status', 'awaiting_admin');
        }
        $threadsEscalated = (int) $threadsQ->count();

        $vendorsQ = DB::table('vendors');
        if (Schema::hasColumn('vendors', 'status')) {
            $vendorsQ->whereIn('status', ['pending','awaiting_review','under_review']);
        } elseif (Schema::hasColumn('vendors', 'approved')) {
            $vendorsQ->where('approved', 0);
        }
        $vendorsAwaiting = (int) $vendorsQ->count();

        $payoutsPending = (int) DB::table('vendor_payouts')
            ->whereIn('status', ['pending','processing'])
            ->count();

        $statementsOpen = (int) DB::table('vendor_statements')
            ->where('status', 'open')
            ->count();

        $pendingRefunds = DB::table('refund_requests as rr')
            ->leftJoin('orders as o', 'o.id', '=', 'rr.order_id')
            ->leftJoin('order_items as oi', 'oi.id', '=', 'rr.order_item_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'rr.vendor_id')
            ->where('rr.status', 'pending')
            ->orderByDesc('rr.created_at')
            ->limit(5)
            ->get([
                'rr.id','rr.order_id','rr.order_item_id','rr.amount','rr.currency','rr.created_at',
                'rr.buyer_id','rr.vendor_id','oi.product_name','v.shop_name as vendor_name','o.order_number'
            ]);

        $escalatedThreads = DB::table('conversations as c')
            ->leftJoin('order_items as oi', 'oi.conversation_id', '=', 'c.id')
            ->leftJoin('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'c.vendor_id')
            ->where('c.escalated', true)
            ->orderByDesc(DB::raw('COALESCE(c.last_message_at, c.updated_at, c.created_at)'))
            ->limit(5)
            ->get([
                'c.id','c.subject','c.status','c.escalated',
                DB::raw('COALESCE(c.last_message_at, c.updated_at, c.created_at) as last_message_at'),
                'o.order_number','v.shop_name as vendor_name'
            ]);

        return response()->json([
            'at' => now()->toISOString(),
            'kpis' => [
                'gmv'        => ['today' => $gmvToday, 'last7d' => $gmv7d, 'currency' => 'MAD'],
                'orders'     => ['today' => $ordersToday, 'last7d' => $orders7d],
                'refunds'    => ['pending' => $refundsPending],
                'threads'    => ['escalated' => $threadsEscalated],
                'vendors'    => ['awaiting_approval' => $vendorsAwaiting],
                'payouts'    => ['pending' => $payoutsPending],
                'statements' => ['open' => $statementsOpen],
            ],
            'lists' => [
                'pending_refunds'   => $pendingRefunds,
                'escalated_threads' => $escalatedThreads,
            ],
        ]);
    }
}
