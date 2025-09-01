<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\Order;
use App\Models\Vendor;
use App\Models\RefundRequest;
use App\Notifications\SimpleDbNotification;

class UserController extends Controller
{
    protected function baseQuery(Request $request)
    {
        $qParam        = trim((string) $request->query('q', ''));
        $role          = trim((string) $request->query('role', ''));
        $status        = trim((string) $request->query('status', ''));
        $from          = trim((string) $request->query('from', ''));
        $to            = trim((string) $request->query('to', ''));
        $createdSince  = trim((string) $request->query('created_since', ''));
        $createdUntil  = trim((string) $request->query('created_until', ''));
        $emailVerified = (string) $request->query('email_verified', '');
        $hasShop       = trim((string) $request->query('has_shop', ''));

        $paidish = ['paid','processing','fulfilled','shipped','delivered','completed','partially_refunded','refunded'];

        $q = User::query()
            ->select([
                'users.id','users.email','users.first_name','users.last_name',
                'users.phone','users.role','users.status','users.created_at','users.updated_at',
                'users.email_verified_at',
            ])
            ->selectSub(
                Order::selectRaw('COUNT(*)')
                    ->whereColumn('user_id', 'users.id')
                    ->where(function ($w) use ($paidish) {
                        $w->whereIn('status', $paidish)->orWhereNotNull('paid_at');
                    }),
                'orders_count'
            )
            ->selectSub(
                RefundRequest::selectRaw('COUNT(*)')
                    ->whereColumn('buyer_id', 'users.id'),
                'refund_requests_count'
            )
            ->selectSub(
                Vendor::selectRaw('COUNT(*)')
                    ->whereColumn('user_id', 'users.id'),
                'vendors_owned'
            )
            ->when($qParam !== '', function ($qq) use ($qParam) {
                $like = '%'.$qParam.'%';
                $qq->where(function ($w) use ($like) {
                    $w->where('users.email', 'like', $like)
                      ->orWhere('users.first_name', 'like', $like)
                      ->orWhere('users.last_name', 'like', $like)
                      ->orWhere('users.phone', 'like', $like)
                      ->orWhereRaw("concat(users.first_name,' ',users.last_name) like ?", [$like]);
                });
            })
            ->when($role   !== '', fn ($qq) => $qq->where('users.role', $role))
            ->when($status !== '', fn ($qq) => $qq->where('users.status', $status))
            ->when($from         !== '', fn ($qq) => $qq->whereDate('users.created_at', '>=', $from))
            ->when($to           !== '', fn ($qq) => $qq->whereDate('users.created_at', '<=', $to))
            ->when($createdSince !== '', fn ($qq) => $qq->whereDate('users.created_at', '>=', $createdSince))
            ->when($createdUntil !== '', fn ($qq) => $qq->whereDate('users.created_at', '<=', $createdUntil))
            ->when($emailVerified === '1', fn ($qq) => $qq->whereNotNull('users.email_verified_at'))
            ->when($emailVerified === '0', fn ($qq) => $qq->whereNull('users.email_verified_at'))
            ->when($hasShop === '1', fn ($qq) =>
                $qq->whereExists(function ($s) {
                    $s->selectRaw(1)->from('vendors as v')->whereColumn('v.user_id', 'users.id');
                })
            )
            ->when($hasShop === '0', fn ($qq) =>
                $qq->whereNotExists(function ($s) {
                    $s->selectRaw(1)->from('vendors as v')->whereColumn('v.user_id', 'users.id');
                })
            );

        $sort   = (string) $request->query('sort', '');
        $dir    = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $preset = (string) $request->query('sortBy', '');

        if ($preset) {
            $map = [
                'created_desc'    => ['created_at','desc'],
                'created_asc'     => ['created_at','asc'],
                'name_asc'        => ['first_name','asc'],
                'email_asc'       => ['email','asc'],
            ];
            if (isset($map[$preset])) { [$sort, $dir] = $map[$preset]; }
        }

        $allowed = [
            'id','email','first_name','last_name','phone','role','status',
            'created_at','orders_count','refund_requests_count','vendors_owned'
        ];
        if (!in_array($sort, $allowed, true)) $sort = 'created_at';

        if (in_array($sort, ['orders_count','refund_requests_count','vendors_owned'], true)) {
            $q->orderBy($sort, $dir);
        } else {
            $q->orderBy('users.'.$sort, $dir);
        }

        return $q;
    }

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->query('per_page', 20)));
        return response()->json($this->baseQuery($request)->paginate($perPage));
    }

    public function show(int $id)
    {
        $user = User::query()
            ->select([
                'users.id','users.email','users.first_name','users.last_name',
                'users.phone','users.role','users.status',
                'users.created_at','users.updated_at','users.email_verified_at',
            ])
            ->find($id);

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $paidish = ['paid','processing','fulfilled','shipped','delivered','completed','partially_refunded','refunded'];

        $ordersCount = Order::where('user_id', $id)
            ->where(function ($w) use ($paidish) {
                $w->whereIn('status', $paidish)->orWhereNotNull('paid_at');
            })
            ->count();

        $totalSpent = (float) Order::where('user_id', $id)
            ->where(function ($w) use ($paidish) {
                $w->whereIn('status', $paidish)->orWhereNotNull('paid_at');
            })
            ->sum('total_amount');

        $currency = Order::where('user_id', $id)
            ->whereNotNull('currency')
            ->latest('id')
            ->value('currency') ?? 'MAD';

        $refundsCount = (int) RefundRequest::where('buyer_id', $id)->count();

        $vendors = Vendor::query()
            ->where('user_id', $id)
            ->withCount('products')
            ->orderByDesc('id')
            ->get(['id','shop_name','shop_slug','status','approved_at','created_at','updated_at']);

        $payload = [
            'id'                     => $user->id,
            'email'                  => $user->email,
            'first_name'             => $user->first_name,
            'last_name'              => $user->last_name,
            'phone'                  => $user->phone,
            'role'                   => $user->role,
            'status'                 => $user->status,
            'created_at'             => $user->created_at,
            'updated_at'             => $user->updated_at,
            'email_verified_at'      => $user->email_verified_at,
            'orders_count'           => $ordersCount,
            'refund_requests_count'  => $refundsCount,
            'total_spent'            => round($totalSpent, 2),
            'currency'               => $currency,
            'vendors_owned'          => $vendors->count(),
            'vendors'                => $vendors,
        ];

        return response()->json($payload);
    }

    public function updateStatus(int $id, Request $request)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active','suspended','banned'])],
            'note'   => ['nullable','string','max:500'],
        ]);

        $u = User::find($id);
        if (!$u) return response()->json(['message' => 'User not found'], 404);

        $u->status = $data['status'];
        $u->save();

        try {
            $u->notify(new SimpleDbNotification([
                'kind'   => 'user.status_changed',
                'title'  => 'Account status updated',
                'status' => $u->status,
                'note'   => $data['note'] ?? null,
            ]));
        } catch (\Throwable $e) {}

        return response()->json(['message' => 'Status updated', 'user' => $u]);
    }

    public function notifyUser(int $id, Request $request)
    {
        $payload = $request->validate([
            'title'   => ['required','string','max:200'],
            'message' => ['nullable','string','max:2000'],
            'kind'    => ['nullable','string','max:100'],
        ]);

        $u = User::find($id);
        if (!$u) return response()->json(['message' => 'User not found'], 404);

        $u->notify(new SimpleDbNotification([
            'kind'    => $payload['kind'] ?? 'admin.broadcast',
            'title'   => $payload['title'],
            'message' => $payload['message'] ?? null,
        ]));

        return response()->json(['message' => 'Notification sent']);
    }

    public function export(Request $request)
    {
        $file  = 'users_export_'.now()->format('Y-m-d_H-i').'.csv';
        $query = $this->baseQuery($request)->reorder();

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID','First name','Last name','Email','Phone','Role','Status',
                'Email verified','Registered','Orders','Refunds','Vendors owned'
            ]);

            $query->chunkById(1000, function ($chunk) use ($out) {
                foreach ($chunk as $u) {
                    fputcsv($out, [
                        $u->id,
                        $u->first_name,
                        $u->last_name,
                        $u->email,
                        $u->phone,
                        $u->role,
                        $u->status,
                        $u->email_verified_at ? 'Yes' : 'No',
                        optional($u->created_at)->toDateTimeString(),
                        (int) ($u->orders_count ?? 0),
                        (int) ($u->refund_requests_count ?? 0),
                        (int) ($u->vendors_owned ?? 0),
                    ]);
                }
            }, 'users.id');

            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
