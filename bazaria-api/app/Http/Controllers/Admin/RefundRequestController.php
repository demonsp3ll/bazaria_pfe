<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\RefundRequest;

class RefundRequestController extends Controller
{
    public function index(Request $request)
    {
        $perPage       = min(100, max(1, (int)$request->query('per_page', 20)));
        $status        = (string)$request->query('status', '');
        $vendorId      = (int)$request->query('vendor_id', 0);
        $orderId       = (int)$request->query('order_id', 0);
        $orderItemId   = (int)$request->query('order_item_id', 0);
        $currency      = strtoupper((string)$request->query('currency', ''));
        $minAmount     = $request->query('min_amount', null);
        $maxAmount     = $request->query('max_amount', null);
        $createdFrom   = (string)$request->query('created_from', '');
        $createdTo     = (string)$request->query('created_to', '');
        $processedFrom = (string)$request->query('processed_from', '');
        $processedTo   = (string)$request->query('processed_to', '');
        $search        = trim((string)($request->query('q', $request->query('search', ''))));
        $vendorName    = trim((string)$request->query('vendor_name', ''));
        $sortBy        = (string)$request->query('sortBy', 'created_desc');

        $q = RefundRequest::query()
            ->select([
                'id','order_id','order_item_id','vendor_id','buyer_id',
                'amount','currency','status','reason',
                'processed_by','processed_at','decision_note',
                'created_at','updated_at'
            ])
            ->with([
                'orderItem:id,order_id,product_name',
                'vendor:id,shop_name',
            ])
            ->when($status !== '', fn ($qq) => $qq->where('status', $status))
            ->when($vendorId > 0, fn ($qq) => $qq->where('vendor_id', $vendorId))
            ->when($orderId > 0, fn ($qq) => $qq->where('order_id', $orderId))
            ->when($orderItemId > 0, fn ($qq) => $qq->where('order_item_id', $orderItemId))
            ->when($currency !== '', fn ($qq) => $qq->where('currency', $currency))
            ->when($minAmount !== null && $minAmount !== '', fn ($qq) => $qq->where('amount', '>=', (float)$minAmount))
            ->when($maxAmount !== null && $maxAmount !== '', fn ($qq) => $qq->where('amount', '<=', (float)$maxAmount))
            ->when($createdFrom !== '', fn ($qq) => $qq->whereDate('created_at', '>=', $createdFrom))
            ->when($createdTo !== '', fn ($qq) => $qq->whereDate('created_at', '<=', $createdTo))
            ->when($processedFrom !== '', fn ($qq) => $qq->whereDate('processed_at', '>=', $processedFrom))
            ->when($processedTo !== '', fn ($qq) => $qq->whereDate('processed_at', '<=', $processedTo))
            ->when($vendorName !== '', function ($qq) use ($vendorName) {
                $qq->whereHas('vendor', fn ($v) => $v->where('shop_name', 'like', '%'.$vendorName.'%'));
            })
            ->when($search !== '', function ($qq) use ($search) {
                $qq->where(function ($sub) use ($search) {
                    if (is_numeric($search)) {
                        $n = (int)$search;
                        $sub->orWhere('id', $n)
                            ->orWhere('order_id', $n)
                            ->orWhere('order_item_id', $n)
                            ->orWhere('vendor_id', $n);
                    }
                    $sub->orWhere('reason', 'like', '%'.$search.'%');
                });
            });

        switch ($sortBy) {
            case 'created_asc':    $q->orderBy('created_at', 'asc'); break;
            case 'amount_desc':    $q->orderBy('amount', 'desc');    break;
            case 'amount_asc':     $q->orderBy('amount', 'asc');     break;
            case 'processed_desc': $q->orderByRaw('processed_at IS NULL')->orderBy('processed_at', 'desc'); break;
            case 'status':         $q->orderBy('status')->orderBy('created_at','desc'); break;
            case 'created_desc':
            default:               $q->orderBy('created_at', 'desc'); break;
        }

        return response()->json($q->paginate($perPage));
    }

    public function show(int $id)
    {
        $rr = RefundRequest::select([
                'id','order_id','order_item_id','vendor_id','buyer_id',
                'amount','currency','status','reason',
                'processed_by','processed_at','decision_note',
                'created_at','updated_at'
            ])
            ->with([
                'orderItem:id,order_id,product_name',
                'vendor:id,shop_name',
            ])
            ->find($id);

        if (!$rr) {
            return response()->json(['message' => 'Refund request not found'], 404);
        }
        return response()->json($rr);
    }

    public function update(int $id, Request $request)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved','rejected','pending'])],
            'note'   => ['nullable','string'],
        ]);

        $rr = RefundRequest::find($id);
        if (!$rr) return response()->json(['message' => 'Refund request not found'], 404);

        if ($data['status'] === 'pending') {
            $rr->status        = 'pending';
            $rr->processed_by  = null;
            $rr->processed_at  = null;
            $rr->decision_note = null;
        } else {
            $rr->status        = $data['status'];
            $rr->decision_note = $data['note'] ?? null;
            $rr->processed_by  = optional($request->user())->id;
            $rr->processed_at  = now();
        }
        $rr->save();

        $rr->loadMissing([
            'orderItem:id,order_id,product_name',
            'vendor:id,shop_name',
        ]);

        return response()->json([
            'message' => 'Updated',
            'refund'  => $rr,
        ]);
    }
}
