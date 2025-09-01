<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index(Request $r)
    {
        $q = Coupon::query()
            ->when($r->filled('q'), fn ($qq) => $qq->where('code', 'like', '%' . mb_strtoupper($r->q) . '%'))
            ->when($r->filled('status'), fn ($qq) => $qq->where('status', $r->status))
            ->when($r->filled('from'), function ($qq) use ($r) {
                $from = $r->date('from');
                $qq->where(fn ($x) => $x->whereNull('ends_at')->orWhere('ends_at', '>=', $from));
            })
            ->when($r->filled('to'), function ($qq) use ($r) {
                $to = $r->date('to');
                $qq->where(fn ($x) => $x->whereNull('starts_at')->orWhere('starts_at', '<=', $to));
            })
            ->withCount('redemptions')
            ->orderByDesc('id');

        return $q->paginate(20);
    }

    public function show(Coupon $coupon)
    {
        return $coupon->load(['products:id,name', 'categories:id,name', 'vendors:id,shop_name'])
                      ->loadCount('redemptions');
    }

    public function store(Request $r)
    {
        if ($r->has('code')) {
            $r->merge(['code' => mb_strtoupper($r->input('code'))]);
        }
        $data = $this->validated($r, true);
        $coupon = Coupon::create($data);
        $this->syncScopes($coupon, $r);
        return response()->json($coupon->loadCount('redemptions'), 201);
    }

    public function update(Request $r, Coupon $coupon)
    {
        if ($r->has('code')) {
            $r->merge(['code' => mb_strtoupper($r->input('code'))]);
        }
        $data = $this->validated($r, false, $coupon->id);
        $coupon->update($data);
        $this->syncScopes($coupon, $r);
        return $coupon->loadCount('redemptions');
    }

    public function destroy(Coupon $coupon)
    {
        if ($coupon->redemptions()->exists()) {
            return response()->json(['message' => 'Cannot delete a coupon with redemptions'], 422);
        }
        $coupon->delete();
        return response()->noContent();
    }

    private function validated(Request $r, bool $creating = true, ?int $ignoreId = null): array
    {
        $codeRule = Rule::unique('coupons', 'code');
        if (!$creating && $ignoreId) {
            $codeRule = $codeRule->ignore($ignoreId);
        }

        $data = $r->validate([
            'code'                 => ['required', 'max:64', 'alpha_dash:ascii', $codeRule],
            'type'                 => ['required', Rule::in(['percent', 'fixed'])],
            'value'                => ['required', 'numeric', 'gt:0', Rule::when($r->type === 'percent', 'between:0.01,100')],
            'currency'             => ['nullable', 'string', 'size:3', Rule::requiredIf(fn () => $r->type === 'fixed')],
            'applies_to'           => ['required', Rule::in(['order', 'product', 'category', 'vendor'])],
            'usage_limit'          => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1'],
            'min_order_amount'     => ['nullable', 'numeric', 'min:0'],
            'max_discount_amount'  => ['nullable', 'numeric', 'min:0'],
            'starts_at'            => ['nullable', 'date'],
            'ends_at'              => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status'               => ['required', Rule::in(['draft', 'active', 'expired', 'disabled'])],
            'constraints'          => ['nullable', 'array'],
            'metadata'             => ['nullable', 'array'],
        ]);

        if (!empty($data['currency'])) {
            $data['currency'] = mb_strtoupper($data['currency']);
        }

        if (!empty($data['usage_limit']) && !empty($data['usage_limit_per_user']) && $data['usage_limit_per_user'] > $data['usage_limit']) {
            abort(422, 'usage_limit_per_user cannot exceed usage_limit.');
        }

        return $data;
    }

    private function syncScopes(Coupon $coupon, Request $r): void
    {
        switch ($coupon->applies_to) {
            case 'product':
                $coupon->products()->sync($r->input('product_ids', []));
                $coupon->categories()->sync([]);
                $coupon->vendors()->sync([]);
                break;
            case 'category':
                $coupon->categories()->sync($r->input('category_ids', []));
                $coupon->products()->sync([]);
                $coupon->vendors()->sync([]);
                break;
            case 'vendor':
                $coupon->vendors()->sync($r->input('vendor_ids', []));
                $coupon->products()->sync([]);
                $coupon->categories()->sync([]);
                break;
            default:
                $coupon->products()->sync([]);
                $coupon->categories()->sync([]);
                $coupon->vendors()->sync([]);
        }
    }
}
