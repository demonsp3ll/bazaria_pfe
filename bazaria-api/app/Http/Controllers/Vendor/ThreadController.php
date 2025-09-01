<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ThreadController extends Controller
{
    /** List vendor conversations (disputes/returns) with item/order context */
 public function index(Request $request)
{
    $vendorId = (int) ($request->user()->vendor->id ?? 0);
    $perPage  = min(100, max(1, (int) $request->query('per_page', 15)));
    $statusIn = strtolower((string) $request->query('status', ''));
    $qterm    = trim((string) $request->query('q', ''));
    $returns  = $request->boolean('returns', false);

    $q = \DB::table('conversations as c')
        ->leftJoin('order_items as oi', 'oi.conversation_id', '=', 'c.id')
        ->leftJoin('orders as o', 'o.id', '=', 'oi.order_id')
        ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
        ->leftJoin('users as u', 'u.id', '=', 'o.user_id')
        ->select([
            'c.id','c.subject','c.status','c.created_at','c.updated_at',
            \DB::raw('COALESCE(c.last_message_at, c.updated_at) as last_message_at'),
            'oi.id as order_item_id','oi.product_id','oi.variant_id','oi.status as line_status',
            'oi.dispute_status','oi.return_status','oi.total_price',
            'o.id as order_id','o.order_number','o.currency',
            'p.name as product_name',
            \DB::raw('CONCAT(u.first_name, " ", u.last_name) as buyer_name'),
            
        ])
        ->where('c.vendor_id', $vendorId);

    
    if ($returns) {
        $q->whereNotNull('oi.return_status')
          ->whereNotIn('oi.return_status', ['none','']);
    }

    
    if ($statusIn !== '') {
        $map = [
            'requested'            => ['requested'],
            'approved'             => ['approved', 'approved_vendor'],
            'received'             => ['received', 'received_vendor'],
            'pending_admin_refund' => ['pending_admin_refund','vend_recommended'],
            'refunded'             => ['refunded','refunded_admin'],
            'rejected'             => ['rejected','rejected_vendor'],
        ];
        $q->whereIn('oi.return_status', $map[$statusIn] ?? [$statusIn]);
    }

    
    if ($qterm !== '') {
        $like = '%'.mb_strtolower($qterm).'%';
        $q->where(function ($w) use ($like, $qterm) {
            $w->orWhereRaw('LOWER(o.order_number) LIKE ?', [$like])
              ->orWhereRaw('LOWER(COALESCE(p.name, "")) LIKE ?', [$like])
              ->orWhereRaw('LOWER(CONCAT(COALESCE(u.first_name,""), " ", COALESCE(u.last_name,""))) LIKE ?', [$like]);

            if (preg_match('/^\d+$/', $qterm)) {
                $num = (int) $qterm;
                $w->orWhere('oi.id', $num)
                  ->orWhere('c.id', $num)
                  ->orWhere('o.id', $num);
            }
        });
    }

    $q->orderByDesc(\DB::raw('COALESCE(c.last_message_at, c.updated_at, c.created_at)'));

    return response()->json($q->paginate($perPage));
}


    /** Show one conversation + item snapshot */
    public function show(Request $request, int $conversation)
    {
        $vendorId = (int) ($request->user()->vendor->id ?? 0);

        $row = DB::table('conversations as c')
            ->leftJoin('order_items as oi', 'oi.conversation_id', '=', 'c.id')
            ->leftJoin('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'c.vendor_id')
            ->select([
                'c.*',
                'oi.id as order_item_id','oi.product_id','oi.variant_id','oi.status as line_status',
                'oi.dispute_status','oi.return_status','oi.total_price',
                'o.id as order_id','o.order_number','o.currency',
                'o.user_id as buyer_user_id',
                'v.user_id as vendor_user_id',
            ])
            ->where('c.vendor_id', $vendorId)
            ->where('c.id', $conversation)
            ->first();

        if (!$row) return response()->json(['message' => 'Conversation not found'], 404);
        return response()->json($row);
    }

    /** List messages for a conversation (vendor must own it) */
    public function messages(Request $request, int $conversation)
    {
        $vendorId = (int) ($request->user()->vendor->id ?? 0);

        
        $ctx = DB::table('conversations as c')
            ->leftJoin('order_items as oi', 'oi.conversation_id', '=', 'c.id')
            ->leftJoin('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'c.vendor_id')
            ->where('c.id', $conversation)
            ->where('c.vendor_id', $vendorId)
            ->select('c.id', 'o.user_id as buyer_user_id', 'v.user_id as vendor_user_id')
            ->first();

        if (!$ctx) return response()->json(['message' => 'Conversation not found'], 404);

        
        Log::info('ThreadController messages context', [
            'conversation_id' => $conversation,
            'buyer_user_id' => $ctx->buyer_user_id,
            'vendor_user_id' => $ctx->vendor_user_id,
            'current_user_id' => $request->user()->id
        ]);

        $perPage = min(100, max(1, (int)$request->query('per_page', 50)));

        $msgs = DB::table('messages')
            ->where('conversation_id', $conversation)
            ->orderBy('id')
            ->simplePaginate($perPage);

        $items = collect($msgs->items())->map(function ($m) use ($ctx, $request) {
            $m->attachments = $this->decodeAttachments($m->attachments);

            
            $senderId = (int) $m->sender_id;
            $buyerUserId = (int) ($ctx->buyer_user_id ?? 0);
            $vendorUserId = (int) ($ctx->vendor_user_id ?? 0);

            
            Log::info('Message sender role computation', [
                'message_id' => $m->id,
                'sender_id' => $senderId,
                'buyer_user_id' => $buyerUserId,
                'vendor_user_id' => $vendorUserId
            ]);

            if ($senderId === $vendorUserId && $vendorUserId > 0) {
                $m->sender_role = 'vendor';
            } elseif ($senderId === $buyerUserId && $buyerUserId > 0) {
                $m->sender_role = 'buyer';
            } else {
                $m->sender_role = 'staff'; 
            }

            return $m;
        });

        return response()->json([
            'conversation_id' => $conversation,
            'parties'         => [
                'buyer_user_id'  => (int) ($ctx->buyer_user_id ?? 0),
                'vendor_user_id' => (int) ($ctx->vendor_user_id ?? 0),
            ],
            'messages'        => $items,
            'next_page_url'   => $msgs->nextPageUrl(),
            'prev_page_url'   => $msgs->previousPageUrl(),
        ]);
    }

    /** Post a vendor message (supports file uploads OR JSON URLs) */
    public function message(Request $request, int $conversation)
    {
        $vendorId = (int) ($request->user()->vendor->id ?? 0);

        $conv = DB::table('conversations as c')
            ->leftJoin('vendors as v', 'v.id', '=', 'c.vendor_id')
            ->leftJoin('order_items as oi', 'oi.conversation_id', '=', 'c.id')
            ->leftJoin('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('c.id', $conversation)
            ->where('c.vendor_id', $vendorId)
            ->select('c.id','v.user_id as vendor_user_id','o.user_id as buyer_user_id')
            ->first();

        if (!$conv) return response()->json(['message' => 'Conversation not found'], 404);

        $request->validate([
            'message'        => ['nullable','string','max:5000'],
            'attachments'    => ['nullable'],
            'attachments.*'  => ['file','max:8192'],
        ]);

        $messageText = trim((string) $request->input('message', ''));

        $files = [];
        if ($request->hasFile('attachments')) {
            foreach ((array) $request->file('attachments') as $file) {
                if (!$file) continue;
                $path = $file->store('thread-attachments', 'public');
                $files[] = Storage::disk('public')->url($path);
            }
        }
        if (!$files) {
            $urls = $request->input('attachments', null);
            if (is_array($urls)) {
                $files = array_values(array_filter($urls, fn($u) => is_string($u) && $u !== ''));
            }
        }

        if ($messageText === '' && !$files) {
            return response()->json(['message' => 'Message or attachment required'], 422);
        }

        $now = now();
        $senderId = (int) $request->user()->id; 

        
        Log::info('Posting vendor message', [
            'conversation_id' => $conversation,
            'sender_id' => $senderId,
            'vendor_user_id' => $conv->vendor_user_id,
            'buyer_user_id' => $conv->buyer_user_id
        ]);

        $msgId = DB::table('messages')->insertGetId([
            'conversation_id' => $conversation,
            'sender_id'       => $senderId,
            'message'         => $messageText,
            'attachments'     => $files ? json_encode($files, JSON_UNESCAPED_SLASHES) : null,
            'is_read'         => 0,
            'read_at'         => null,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $touch = ['updated_at' => $now];
        if (Schema::hasColumn('conversations', 'last_message_at')) {
            $touch['last_message_at'] = $now;
        }
        DB::table('conversations')->where('id', $conversation)->update($touch);

        return response()->json([
            'message' => [
                'id'              => $msgId,
                'conversation_id' => $conversation,
                'sender_id'       => $senderId,
                'sender_role'     => 'vendor', 
                'message'         => $messageText,
                'attachments'     => $files,
                'created_at'      => $now->toISOString(),
            ],
        ], 201);
    }

    /** Propose a resolution (refund/discount/replacement/other) */
    public function propose(Request $request, int $conversation)
    {
        $vendorId = (int) ($request->user()->vendor->id ?? 0);

        $conv = DB::table('conversations')
            ->select('id')
            ->where('id', $conversation)
            ->where('vendor_id', $vendorId)
            ->first();
        if (!$conv) return response()->json(['message' => 'Conversation not found'], 404);

        $data = $request->validate([
            'type'    => ['required','in:refund,discount,replacement,other'],
            'amount'  => ['nullable','numeric','min:0'],
            'note'    => ['nullable','string','max:1000'],
        ]);

        $text = match ($data['type']) {
            'refund'      => 'Vendor proposes a REFUND'.($data['amount'] ? ' of '.$data['amount'] : '').'.',
            'discount'    => 'Vendor proposes a DISCOUNT'.($data['amount'] ? ' of '.$data['amount'] : '').'.',
            'replacement' => 'Vendor proposes a REPLACEMENT.',
            default       => 'Vendor proposes a resolution.',
        };
        if (!empty($data['note'])) $text .= ' Note: '.$data['note'];

        $now = now();
        $senderId = (int) $request->user()->id;

        $msgId = DB::table('messages')->insertGetId([
            'conversation_id' => $conversation,
            'sender_id'       => $senderId,
            'message'         => $text,
            'attachments'     => null,
            'is_read'         => 0,
            'read_at'         => null,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $touch = ['updated_at' => $now];
        if (Schema::hasColumn('conversations', 'last_message_at')) {
            $touch['last_message_at'] = $now;
        }
        DB::table('conversations')->where('id', $conversation)->update($touch);

        return response()->json([
            'message' => [
                'id'              => $msgId,
                'conversation_id' => $conversation,
                'sender_id'       => $senderId,
                'sender_role'     => 'vendor',
                'message'         => $text,
                'created_at'      => $now->toISOString(),
            ],
        ], 201);
    }

    /** Close a thread (mark resolved/closed; does not perform refunds) */
    public function close(Request $request, int $conversation)
    {
        $vendorId = (int) ($request->user()->vendor->id ?? 0);

        $conv = DB::table('conversations')
            ->select('id')
            ->where('id', $conversation)
            ->where('vendor_id', $vendorId)
            ->first();
        if (!$conv) return response()->json(['message' => 'Conversation not found'], 404);

        $data = $request->validate([
            'reason' => ['nullable','string','max:1000'],
        ]);

        $now = now();
        $statusUpdate = ['updated_at' => $now];
        if (Schema::hasColumn('conversations', 'status')) {
            $statusUpdate['status'] = 'closed';
        }
        DB::table('conversations')->where('id', $conversation)->update($statusUpdate);

        if (!empty($data['reason'])) {
            DB::table('messages')->insert([
                'conversation_id' => $conversation,
                'sender_id'       => (int) $request->user()->id,
                'message'         => 'Vendor closed the thread. Reason: '.$data['reason'],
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
