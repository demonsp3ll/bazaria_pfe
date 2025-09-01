<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Review;

class ReviewController extends Controller
{

    public function index(Request $req)
    {
        $vendor = $req->user()->vendor;
        if (!$vendor) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $per       = min(100, max(1, (int) $req->query('per_page', 20)));
        $rating    = $req->query('rating');
        $status    = $req->query('status');
        $productId = $req->query('product_id');
        $q         = trim((string) $req->query('q', ''));


        $base = Review::query()
            ->join('products', 'products.id', '=', 'reviews.product_id')
            ->where('products.vendor_id', $vendor->id)
            ->leftJoin('users', 'users.id', '=', 'reviews.user_id')
            ->select([
                'reviews.*',
                'products.name as product_name',
                'products.slug as product_slug',
                DB::raw("TRIM(CONCAT(COALESCE(users.first_name,''),' ',COALESCE(users.last_name,''))) as user_name"),
                'users.email as user_email',
            ]);

        if ($rating)    { $base->where('reviews.rating', (int) $rating); }
        if ($status)    { $base->where('reviews.status', $status); }
        if ($productId) { $base->where('reviews.product_id', (int) $productId); }
        if ($q !== '') {
            $base->where(function ($qq) use ($q) {
                $qq->where('reviews.title', 'like', "%{$q}%")
                   ->orWhere('reviews.comment', 'like', "%{$q}%");
            });
        }


        $total = (clone $base)->count();
        $avg   = $total ? round((clone $base)->avg('reviews.rating'), 2) : 0.0;

        $breakRows = (clone $base)
            ->select('reviews.rating', DB::raw('COUNT(*) as c'))
            ->groupBy('reviews.rating')
            ->get();

        $breakdown = [1=>0,2=>0,3=>0,4=>0,5=>0];
        foreach ($breakRows as $row) {
            $breakdown[(int) $row->rating] = (int) $row->c;
        }

        $statusRows = (clone $base)
            ->select('reviews.status', DB::raw('COUNT(*) as c'))
            ->groupBy('reviews.status')
            ->pluck('c', 'status');


        $reviews = (clone $base)
            ->orderByDesc('reviews.created_at')
            ->paginate($per);


        $reviews->getCollection()->transform(function ($r) {
            return [
                'id'                   => (int) $r->id,
                'product_id'           => (int) $r->product_id,
                'product_name'         => $r->product_name,
                'product_slug'         => $r->product_slug,
                'user' => [
                    'id'    => (int) $r->user_id,
                    'name'  => $r->user_name ?: $r->user_email,
                    'email' => $r->user_email,
                ],
                'rating'               => (int) $r->rating,
                'title'                => $r->title,
                'comment'              => $r->comment,
                'images'               => is_array($r->images) ? $r->images : ($r->images ? json_decode($r->images, true) : []),
                'is_verified_purchase' => (bool) $r->is_verified_purchase,
                'status'               => $r->status,
                'helpful_count'        => (int) $r->helpful_count,
                'created_at'           => $r->created_at,
            ];
        });

        return response()->json([
            'summary' => [
                'total'         => $total,
                'avg_rating'    => $avg,
                'breakdown'     => $breakdown,
                'status_counts' => [
                    'approved' => (int) ($statusRows['approved'] ?? 0),
                    'pending'  => (int) ($statusRows['pending']  ?? 0),
                    'rejected' => (int) ($statusRows['rejected'] ?? 0),
                ],
            ],

            'current_page' => $reviews->currentPage(),
            'data'         => $reviews->items(),
            'from'         => $reviews->firstItem(),
            'last_page'    => $reviews->lastPage(),
            'per_page'     => $reviews->perPage(),
            'to'           => $reviews->lastItem(),
            'total'        => $reviews->total(),
        ]);
    }
   public function updatestatus(Request $req, $id)
{
    $vendor = $req->user()->vendor;
    if (!$vendor) {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    $data = $req->validate([
        'status' => ['required', 'in:pending,approved,rejected'],
    ]);

    return \DB::transaction(function () use ($vendor, $id, $data) {
        /** @var \App\Models\Review $review */
        $review = Review::with(['product:id,vendor_id'])
            ->findOrFail($id);

        if (!$review->product || (int)$review->product->vendor_id !== (int)$vendor->id) {
            abort(404);
        }

        $review->status = $data['status'];
        $review->save();

        $product = $review->product->refresh();

        $approvedQuery = $product->reviews()->where('status', 'approved');
        $count = (int) $approvedQuery->count();
        $avg   = $count ? round((float) ($approvedQuery->avg('rating') ?? 0), 2) : 0.0;

        $product->reviews_count = $count;
        $product->avg_rating    = $avg;
        $product->save();

        return response()->json([
            'message' => 'Review status updated.',
            'review'  => [
                'id'         => (int) $review->id,
                'product_id' => (int) $review->product_id,
                'status'     => $review->status,
            ],
            'product' => [
                'id'            => (int) $product->id,
                'reviews_count' => $count,
                'avg_rating'    => $avg,
            ],
        ], 200);
    });
}



public function destroy(Request $req, $id)
{
    $vendor = $req->user()->vendor;
    if (!$vendor) {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    return DB::transaction(function () use ($vendor, $id) {
        $review = Review::query()
            ->join('products', 'products.id', '=', 'reviews.product_id')
            ->where('products.vendor_id', $vendor->id)
            ->where('reviews.id', $id)
            ->select('reviews.*')
            ->lockForUpdate()
            ->firstOrFail();

        $productId = $review->product_id;
        $review->delete();

        $approved = Review::where('product_id', $productId)
            ->where('status', 'approved');

        $count = (int) $approved->count();
        $avg   = $count ? round((float) $approved->avg('rating'), 2) : 0.0;

        DB::table('products')
            ->where('id', $productId)
            ->update([
                'avg_rating'    => $avg,
                'reviews_count' => $count,
                'updated_at'    => now(),
            ]);

        return response()->json([
            'message' => 'Review deleted.',
            'product' => [
                'id'            => (int) $productId,
                'reviews_count' => $count,
                'avg_rating'    => $avg,
            ],
        ], 200);
    });
}

}
