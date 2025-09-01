<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Vendor;
use App\Models\VendorFollow;

class FollowController extends Controller
{
    public function index(Request $req)
    {
        $per = max(1, min((int) $req->query('per_page', 24), 60)); 

        $vendors = $req->user()->followedVendors()
            ->where('vendors.status', 'approved')
            ->select([
                'vendors.id',
                'vendors.shop_name',
                'vendors.shop_slug',
                'vendors.shop_logo',
                'vendors.shop_banner',
                'vendors.followers_count',
                'vendors.status',
                'vendors.approved_at',
            ])
            ->orderByDesc('vendors.followers_count')
            ->orderByDesc('vendors.id')
            ->paginate($per);

        
        $vendors->getCollection()->transform(function ($v) {
            $arr = $v->toArray();
            $arr['logo_url']    = $v->logo_url ?? null;
            $arr['banner_url']  = $v->banner_url ?? null;
            $arr['public_url']  = '/shop/'.$v->shop_slug;
            $arr['is_approved'] = strtolower((string) ($v->status ?? '')) === 'approved';
            return $arr;
        });

        return response()->json($vendors);
    }

  public function store(Request $req, $vendorId)
{
    $user = $req->user();
    $vendor = Vendor::approved()->findOrFail($vendorId);

    if ($user->vendor && $user->vendor->id === $vendor->id) {
        return response()->json(['message' => 'Cannot follow your own shop'], 422);
    }

    return DB::transaction(function () use ($user, $vendor) {
        $created = VendorFollow::firstOrCreate([
            'user_id'   => $user->id,
            'vendor_id' => $vendor->id,
        ]);

        if ($created->wasRecentlyCreated) {
            Vendor::where('id', $vendor->id)
                ->update(['followers_count' => DB::raw('COALESCE(followers_count, 0) + 1')]);
        }

        $count = (int) Vendor::where('id', $vendor->id)->value('followers_count');

        return response()->json([
            'followed'        => true,
            'followers_count' => $count,
        ], 201);
    });
}


  public function destroy(Request $req, $vendorId)
{
    $user = $req->user();

    $deleted = VendorFollow::where('user_id', $user->id)
        ->where('vendor_id', $vendorId)
        ->delete();

    if ($deleted) {
        Vendor::where('id', $vendorId)
            ->update(['followers_count' => DB::raw('GREATEST(COALESCE(followers_count,0) - 1, 0)')]);
    }

    $count = (int) Vendor::where('id', $vendorId)->value('followers_count');

    return response()->json([
        'followed'        => false,
        'followers_count' => $count,
    ]);
}

}
