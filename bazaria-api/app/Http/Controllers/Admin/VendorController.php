<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class VendorController extends Controller
{
    protected function baseQuery(Request $request)
    {
        $qText         = trim((string) $request->query('q', ''));
        $ownerQ        = trim((string) $request->query('owner_q', ''));
        $status        = trim((string) $request->query('status', ''));
        $isVacation    = (string) $request->query('is_vacation', '');
        $minCommission = $request->query('min_commission', null);
        $maxCommission = $request->query('max_commission', null);
        $minFollowers  = $request->query('min_followers', null);
        $createdSince  = trim((string) $request->query('created_since', ''));
        $createdUntil  = trim((string) $request->query('created_until', ''));

        $q = Vendor::query()
            ->with(['user:id,first_name,last_name,email'])
            ->withCount('products')
            ->when($status !== '', fn ($qq) => $qq->where('status', $status))
            ->when($qText !== '', function ($qq) use ($qText) {
                $like = '%'.$qText.'%';
                $qq->where(function ($w) use ($like) {
                    $w->where('shop_name', 'like', $like)
                      ->orWhere('shop_slug', 'like', $like)
                      ->orWhere('shop_description', 'like', $like)
                      ->orWhere('business_email', 'like', $like)
                      ->orWhere('business_phone', 'like', $like)
                      ->orWhere('business_address', 'like', $like);
                });
            })
            ->when($ownerQ !== '', function ($qq) use ($ownerQ) {
                $like = '%'.$ownerQ.'%';
                $qq->whereHas('user', function ($u) use ($like) {
                    $u->where('email', 'like', $like)
                      ->orWhere('first_name', 'like', $like)
                      ->orWhere('last_name', 'like', $like)
                      ->orWhereRaw("concat(first_name,' ',last_name) like ?", [$like]);
                });
            })
            ->when(in_array($isVacation, ['0','1'], true), fn ($qq) =>
                $qq->where('is_vacation', $isVacation === '1')
            )
            ->when($minCommission !== null && $minCommission !== '', fn ($qq) =>
                $qq->where('commission_rate', '>=', (float) $minCommission)
            )
            ->when($maxCommission !== null && $maxCommission !== '', fn ($qq) =>
                $qq->where('commission_rate', '<=', (float) $maxCommission)
            )
            ->when($minFollowers !== null && $minFollowers !== '', fn ($qq) =>
                $qq->where('followers_count', '>=', (int) $minFollowers)
            )
            ->when($createdSince !== '', fn ($qq) => $qq->whereDate('created_at', '>=', $createdSince))
            ->when($createdUntil !== '', fn ($qq) => $qq->whereDate('created_at', '<=', $createdUntil));

        $sort   = (string) $request->query('sort', '');
        $dir    = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $preset = (string) $request->query('sortBy', '');

        if ($preset) {
            $map = [
                'created_desc'    => ['created_at', 'desc'],
                'created_asc'     => ['created_at', 'asc'],
                'approved_desc'   => ['approved_at', 'desc'],
                'followers_desc'  => ['followers_count', 'desc'],
                'shop_name_asc'   => ['shop_name', 'asc'],
                'commission_desc' => ['commission_rate', 'desc'],
            ];
            if (isset($map[$preset])) { [$sort, $dir] = $map[$preset]; }
        }

        $allowed = [
            'id','shop_name','shop_slug','status','created_at','approved_at',
            'followers_count','commission_rate','products_count'
        ];
        if (!in_array($sort, $allowed, true)) $sort = 'created_at';

        if ($sort === 'approved_at') {
            $q->orderByRaw('approved_at is null')->orderBy('approved_at', $dir);
        } else {
            $q->orderBy($sort, $dir);
        }

        return $q;
    }

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->query('per_page', 15)));

        $q = $this->baseQuery($request);
        $page = $q->paginate($perPage);

        $byStatus = (clone $q)
            ->reorder()
            ->select('status', DB::raw('COUNT(*) as c'))
            ->groupBy('status')
            ->pluck('c', 'status')
            ->all();

        return response()->json([
            'data'         => $page->items(),
            'current_page' => $page->currentPage(),
            'last_page'    => $page->lastPage(),
            'per_page'     => $page->perPage(),
            'total'        => $page->total(),
            'summary'      => [
                'pending'   => (int) ($byStatus['pending']   ?? 0),
                'approved'  => (int) ($byStatus['approved']  ?? 0),
                'suspended' => (int) ($byStatus['suspended'] ?? 0),
                'rejected'  => (int) ($byStatus['rejected']  ?? 0),
            ],
        ]);
    }

    public function show(int $id)
    {
        $vendor = Vendor::with(['user:id,first_name,last_name,email'])
            ->withCount('products')
            ->find($id);

        if (!$vendor) return response()->json(['message' => 'Vendor not found'], 404);

        return response()->json($vendor);
    }

    public function updateStatus(int $id, Request $request)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending','approved','suspended','rejected'])],
            'note'   => ['nullable','string'],
        ]);

        $vendor = Vendor::find($id);
        if (!$vendor) return response()->json(['message' => 'Vendor not found'], 404);

        $vendor->status = $data['status'];
        if ($data['status'] === 'approved' && !$vendor->approved_at) {
            $vendor->approved_at = now();
        }
        $vendor->save();

        $vendor->load(['user:id,first_name,last_name,email'])->loadCount('products');

        return response()->json(['message' => 'Status updated', 'vendor' => $vendor]);
    }

    public function export(Request $request)
    {
        $file  = 'vendors_export_'.now()->format('Y-m-d_H-i').'.csv';
        $query = $this->baseQuery($request)->orderBy('vendors.id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID','Shop','Slug','Status','Owner name','Owner email',
                'Vacation','Commission %','Followers','Products','Approved at','Created at'
            ]);

            $query->chunkById(1000, function ($chunk) use ($out) {
                foreach ($chunk as $v) {
                    $ownerName = trim(($v->user->first_name ?? '').' '.($v->user->last_name ?? ''));
                    fputcsv($out, [
                        $v->id,
                        $v->shop_name,
                        $v->shop_slug,
                        $v->status,
                        $ownerName,
                        $v->user->email ?? '',
                        $v->is_vacation ? 'Yes' : 'No',
                        is_null($v->commission_rate) ? '' : (float) $v->commission_rate,
                        (int) ($v->followers_count ?? 0),
                        (int) ($v->products_count ?? 0),
                        optional($v->approved_at)->toDateTimeString(),
                        optional($v->created_at)->toDateTimeString(),
                    ]);
                }
            }, 'vendors.id');

            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
