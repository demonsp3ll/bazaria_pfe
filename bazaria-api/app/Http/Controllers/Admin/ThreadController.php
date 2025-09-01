<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Conversation;
use App\Models\Message;
use App\Notifications\ConversationMessageAdded;

class ThreadController extends Controller
{
    protected function applyFilters($q, Request $r)
    {
        $qParam       = trim((string)$r->query('q', ''));
        $status       = trim((string)$r->query('status', ''));
        $escalated    = (string)$r->query('escalated', '');
        $assigned     = trim((string)$r->query('assigned_admin', ''));
        $vendorName   = trim((string)$r->query('vendor_name', ''));
        $createdSince = trim((string)$r->query('created_since', ''));
        $lastActivity = trim((string)$r->query('last_activity', ''));

        $lastExpr = "COALESCE(conversations.last_message_at, conversations.updated_at, conversations.created_at)";

        if ($status !== '') {
            $q->where('conversations.status', $status);
        }

        if (in_array($escalated, ['0','1'], true)) {
            $q->where('conversations.escalated', $escalated === '1');
        }

        if ($assigned === 'unassigned') {
            $q->whereNull('conversations.assigned_admin_id');
        } elseif ($assigned === 'me' && $r->user()) {
            $q->where('conversations.assigned_admin_id', (int) $r->user()->id);
        }

        if ($vendorName !== '') {
            $q->where('vendors.shop_name', 'like', '%'.$vendorName.'%');
        }

        if ($createdSince !== '') {
            $q->whereDate('conversations.created_at', '>=', $createdSince);
        }

        if ($lastActivity !== '') {
            $now = now();
            if ($lastActivity === 'today') {
                $q->whereDate($q->raw($lastExpr), '=', $now->toDateString());
            } elseif ($lastActivity === 'week') {
                $q->where($q->raw($lastExpr), '>=', $now->copy()->subDays(7));
            } elseif ($lastActivity === 'month') {
                $q->where($q->raw($lastExpr), '>=', $now->copy()->subDays(30));
            } elseif ($lastActivity === 'stale') {
                $q->where($q->raw($lastExpr), '<', $now->copy()->subDays(30));
            }
        }

        if ($qParam !== '') {
            $like = '%'.$qParam.'%';
            $q->where(function ($w) use ($like) {
                $w->where('conversations.subject', 'like', $like)
                  ->orWhere('vendors.shop_name', 'like', $like)
                  ->orWhereIn('conversations.id', function ($sub) use ($like) {
                      $sub->from('order_items as oi')
                          ->select('oi.conversation_id')
                          ->join('orders as o', 'o.id', '=', 'oi.order_id')
                          ->leftJoin('users as u', 'u.id', '=', 'o.user_id')
                          ->where('o.order_number', 'like', $like)
                          ->orWhere('u.email', 'like', $like)
                          ->orWhere('u.first_name', 'like', $like)
                          ->orWhere('u.last_name', 'like', $like)
                          ->orWhereRaw("concat(u.first_name,' ',u.last_name) like ?", [$like]);
                  });
            });
        }

        return $q;
    }

    protected function baseListQuery(Request $r)
    {
        $lastExpr = "COALESCE(conversations.last_message_at, conversations.updated_at, conversations.created_at)";

        $q = Conversation::query()
            ->leftJoin('order_items as oi', 'oi.conversation_id', '=', 'conversations.id')
            ->leftJoin('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'conversations.vendor_id')
            ->select([
                'conversations.id',
                'conversations.subject',
                'conversations.status',
                'conversations.escalated',
                'conversations.escalated_at',
            ])
            ->selectRaw("$lastExpr as last_message_at")
            ->selectSub(function ($s) {
                $s->from('order_items as soi')
                  ->select('soi.id')
                  ->whereColumn('soi.conversation_id', 'conversations.id')
                  ->orderBy('soi.id', 'desc')
                  ->limit(1);
            }, 'order_item_id')
            ->selectSub(function ($s) {
                $s->from('order_items as soi')
                  ->select('soi.product_id')
                  ->whereColumn('soi.conversation_id', 'conversations.id')
                  ->orderBy('soi.id', 'desc')->limit(1);
            }, 'product_id')
            ->selectSub(function ($s) {
                $s->from('order_items as soi')
                  ->select('soi.variant_id')
                  ->whereColumn('soi.conversation_id', 'conversations.id')
                  ->orderBy('soi.id', 'desc')->limit(1);
            }, 'variant_id')
            ->selectSub(function ($s) {
                $s->from('order_items as soi')
                  ->select('soi.total_price')
                  ->whereColumn('soi.conversation_id', 'conversations.id')
                  ->orderBy('soi.id', 'desc')->limit(1);
            }, 'item_total_price')
            ->selectSub(function ($s) {
                $s->from('orders as so')
                  ->join('order_items as soi', 'soi.order_id', '=', 'so.id')
                  ->select('so.id')
                  ->whereColumn('soi.conversation_id', 'conversations.id')
                  ->orderBy('soi.id', 'desc')->limit(1);
            }, 'order_id')
            ->selectSub(function ($s) {
                $s->from('orders as so')
                  ->join('order_items as soi', 'soi.order_id', '=', 'so.id')
                  ->select('so.order_number')
                  ->whereColumn('soi.conversation_id', 'conversations.id')
                  ->orderBy('soi.id', 'desc')->limit(1);
            }, 'order_number')
            ->selectSub(function ($s) {
                $s->from('orders as so')
                  ->join('order_items as soi', 'soi.order_id', '=', 'so.id')
                  ->select('so.currency')
                  ->whereColumn('soi.conversation_id', 'conversations.id')
                  ->orderBy('soi.id', 'desc')->limit(1);
            }, 'currency')
            ->addSelect(['vendor_name' => \DB::table('vendors as vv')
                ->select('vv.shop_name')
                ->whereColumn('vv.id', 'conversations.vendor_id')
                ->limit(1)
            ]);

        $q = $this->applyFilters($q, $r);

        $sortBy = (string)$r->query('sortBy', 'last_message_desc');
        if ($sortBy === 'created_desc') {
            $q->orderBy('conversations.created_at', 'desc');
        } elseif ($sortBy === 'status') {
            $q->orderBy('conversations.status')->orderByRaw("$lastExpr desc");
        } elseif ($sortBy === 'escalated_desc') {
            $q->orderBy('conversations.escalated', 'desc')->orderByRaw("$lastExpr desc");
        } else {
            $q->orderByRaw("$lastExpr desc");
        }

        return $q;
    }

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int)$request->query('per_page', 20)));

        $page = $this->baseListQuery($request)->paginate($perPage);

        $summaryBase = $this->applyFilters(
            Conversation::query()
                ->leftJoin('order_items as oi', 'oi.conversation_id', '=', 'conversations.id')
                ->leftJoin('orders as o', 'o.id', '=', 'oi.order_id')
                ->leftJoin('vendors as v', 'v.id', '=', 'conversations.vendor_id')
                ->select('conversations.id','conversations.status','conversations.escalated'),
            $request
        );

        $rows = \DB::query()->fromSub($summaryBase, 'x')
            ->selectRaw("COUNT(*) as total")
            ->selectRaw("SUM(CASE WHEN status='open' THEN 1 ELSE 0 END) as open")
            ->selectRaw("SUM(CASE WHEN status='closed' THEN 1 ELSE 0 END) as closed")
            ->selectRaw("SUM(CASE WHEN escalated=1 THEN 1 ELSE 0 END) as escalated")
            ->first();

        return response()->json([
            'data'         => $page->items(),
            'current_page' => $page->currentPage(),
            'last_page'    => $page->lastPage(),
            'per_page'     => $page->perPage(),
            'total'        => $page->total(),
            'summary'      => [
                'total'     => (int)($rows->total ?? 0),
                'open'      => (int)($rows->open ?? 0),
                'closed'    => (int)($rows->closed ?? 0),
                'escalated' => (int)($rows->escalated ?? 0),
            ],
        ]);
    }

    public function show(Request $request, int $conversation)
    {
        $row = Conversation::query()
            ->leftJoin('order_items as oi', 'oi.conversation_id', '=', 'conversations.id')
            ->leftJoin('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'conversations.vendor_id')
            ->select([
                'conversations.*',
                'oi.id as order_item_id','oi.product_id','oi.variant_id',
                'oi.dispute_status','oi.return_status','oi.total_price',
                'o.id as order_id','o.order_number','o.currency','o.user_id as buyer_user_id',
                'v.user_id as vendor_user_id','v.shop_name as vendor_name',
            ])
            ->where('conversations.id', $conversation)
            ->first();

        if (!$row) return response()->json(['message' => 'Conversation not found'], 404);
        return response()->json($row);
    }

    public function messages(Request $request, int $conversation)
    {
        $ctx = Conversation::query()
            ->leftJoin('order_items as oi', 'oi.conversation_id', '=', 'conversations.id')
            ->leftJoin('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'conversations.vendor_id')
            ->select('conversations.id','o.user_id as buyer_user_id','v.user_id as vendor_user_id')
            ->where('conversations.id', $conversation)
            ->first();

        if (!$ctx) return response()->json(['message' => 'Conversation not found'], 404);

        $perPage = min(100, max(1, (int)$request->query('per_page', 50)));
        $msgs = Message::query()
            ->where('conversation_id', $conversation)
            ->orderBy('id')
            ->simplePaginate($perPage);

        $items = collect($msgs->items())->map(function ($m) use ($ctx) {
            $m->attachments = $this->decodeAttachments($m->attachments);
            $sid = (int) $m->sender_id;
            if     ($sid === (int)$ctx->vendor_user_id) $m->sender_role = 'vendor';
            elseif ($sid === (int)$ctx->buyer_user_id)  $m->sender_role = 'buyer';
            else                                        $m->sender_role = 'staff';
            return $m;
        });

        return response()->json([
            'conversation_id' => $conversation,
            'parties'         => [
                'buyer_user_id'  => (int) $ctx->buyer_user_id,
                'vendor_user_id' => (int) $ctx->vendor_user_id,
            ],
            'messages'     => $items,
            'next_page_url'=> $msgs->nextPageUrl(),
            'prev_page_url'=> $msgs->previousPageUrl(),
        ]);
    }

    public function message(Request $request, int $conversation)
    {
        $request->validate([
            'message'       => ['nullable','string','max:5000'],
            'attachments'   => ['nullable'],
            'attachments.*' => ['file','max:8192'],
        ]);

        $messageText = trim((string)$request->input('message',''));
        $files = [];

        if ($request->hasFile('attachments')) {
            foreach ((array)$request->file('attachments') as $file) {
                if (!$file) continue;
                $path = $file->store('thread-attachments', 'public');
                $files[] = Storage::disk('public')->url($path);
            }
        } else {
            $urls = $request->input('attachments', null);
            if (is_array($urls)) {
                $files = array_values(array_filter($urls, fn($u) => is_string($u) && $u !== ''));
            }
        }

        if ($messageText === '' && !$files) {
            return response()->json(['message' => 'Message or attachment required'], 422);
        }

        $now = now();

        $msg = Message::create([
            'conversation_id' => $conversation,
            'sender_id'       => (int) $request->user()->id,
            'message'         => $messageText,
            'type'            => 'admin',
            'attachments'     => $files ? json_encode($files, JSON_UNESCAPED_SLASHES) : null,
            'is_read'         => 0,
            'read_at'         => null,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        Conversation::whereKey($conversation)->update([
            'updated_at'      => $now,
            'last_message_at' => $now,
        ]);

        $ctx = Conversation::query()
            ->leftJoin('order_items as oi', 'oi.conversation_id', '=', 'conversations.id')
            ->leftJoin('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'conversations.vendor_id')
            ->select('o.user_id as buyer_user_id','v.user_id as vendor_user_id')
            ->where('conversations.id', $conversation)
            ->first();

        if ($ctx) {
            $users = User::whereIn('id', array_filter([(int)$ctx->buyer_user_id, (int)$ctx->vendor_user_id]))->get();
            foreach ($users as $u) {
                try {
                    $u->notify(new ConversationMessageAdded(
                        $conversation,
                        (int) $msg->id,
                        'admin',
                        mb_substr($messageText, 0, 140) ?: 'Attachment'
                    ));
                } catch (\Throwable $e) {}
            }
        }

        return response()->json([
            'message' => [
                'id'               => (int) $msg->id,
                'conversation_id'  => $conversation,
                'sender_id'        => (int) $request->user()->id,
                'sender_role'      => 'staff',
                'message'          => $messageText,
                'attachments'      => $files,
                'created_at'       => $now->toISOString(),
            ],
        ], 201);
    }

    public function resolve(Request $request, int $conversation)
    {
        $now = now();
        Conversation::whereKey($conversation)->update([
            'updated_at'     => $now,
            'escalated'      => false,
            'status'         => 'open',
            'escalated_at'   => null,
        ]);

        if ($reason = trim((string)$request->input('reason',''))) {
            Message::create([
                'conversation_id' => $conversation,
                'sender_id'       => (int) $request->user()->id,
                'message'         => 'Admin resolved the thread. Note: '.$reason,
                'type'            => 'system',
                'attachments'     => null,
                'is_read'         => 0,
                'read_at'         => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }

        return response()->json(['message' => 'Thread resolved.']);
    }

    public function close(Request $request, int $conversation)
    {
        $now = now();
        Conversation::whereKey($conversation)->update([
            'updated_at'   => $now,
            'escalated'    => false,
            'status'       => 'closed',
            'escalated_at' => null,
        ]);

        if ($reason = trim((string)$request->input('reason',''))) {
            Message::create([
                'conversation_id' => $conversation,
                'sender_id'       => (int) $request->user()->id,
                'message'         => 'Admin closed the thread. Reason: '.$reason,
                'type'            => 'system',
                'attachments'     => null,
                'is_read'         => 0,
                'read_at'         => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }

        return response()->json(['message' => 'Thread closed.']);
    }

    private function decodeAttachments($raw)
    {
        if ($raw === null || $raw === '') return [];
        if (is_array($raw)) return $raw;
        try { $arr = json_decode($raw, true); return is_array($arr) ? $arr : []; }
        catch (\Throwable $e) { return []; }
    }
}
