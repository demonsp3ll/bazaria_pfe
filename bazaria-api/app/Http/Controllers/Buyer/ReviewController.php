<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;

class ReviewController extends Controller
{

    public function index(Request $req)
    {
        return $this->myReviews($req);
    }


    public function store(Request $req)
{
    $user = $req->user();


$data = $req->validate([
    'product_id'    => 'required|integer|exists:products,id',
    'order_item_id' => 'required|integer|exists:order_items,id',
    'rating'        => 'required|integer|min:1|max:5',
    'title'         => 'nullable|string|max:255',
    'comment'       => 'nullable|string',
    'images'        => 'nullable|array|max:6',
    'images.*'      => 'file|mimetypes:image/avif,image/avif-sequence,image/webp,image/jpeg,image/png|max:6144',
]);


    $oi = OrderItem::query()
        ->with('order:id,user_id,status,created_at')
        ->select('id','order_id','product_id','status','vendor_id','created_at')
        ->findOrFail($data['order_item_id']);

    if ((int)($oi->order->user_id ?? 0) !== (int)$user->id) {
        return response()->json(['message' => 'Not your order item.'], 403);
    }

    if ((int)$oi->product_id !== (int)$data['product_id']) {
        return response()->json(['message' => 'Product mismatch for this order item.'], 422);
    }

    $allowed = ['delivered','completed','fulfilled'];
    $oiStatus = strtolower((string)$oi->status);
    if (!in_array($oiStatus, $allowed, true)) {
        return response()->json(['message' => 'You can review only after delivery is completed.'], 422);
    }

    $exists = Review::where('user_id',$user->id)
        ->where('order_item_id',$oi->id)->exists();
    if ($exists) {
        return response()->json(['message' => 'You already reviewed this item.'], 422);
    }


    $imageUrls = [];
    $uploaded = $req->file('images');
    if ($uploaded) {
        $files = is_array($uploaded) ? $uploaded : [$uploaded];
        foreach ($files as $file) {
            $path = $file->store('review-images', 'public');

            $imageUrls[] = asset('storage/'.$path);
        }
    }


    $review = Review::create([
        'product_id'           => $data['product_id'],
        'user_id'              => $user->id,
        'order_item_id'        => $oi->id,
        'rating'               => $data['rating'],
        'title'                => $data['title'] ?? null,
        'comment'              => $data['comment'] ?? null,
        'images'               => $imageUrls ?: null,
        'is_verified_purchase' => 1,
        'status'               => 'approved',
        'helpful_count'        => 0,
    ]);

    return response()->json(['message' => 'Review submitted', 'review' => $review], 201);
}



  public function eligible(Request $req)
{
    $user = $req->user();
    $allowed = ['delivered','completed','fulfilled'];

    $ownVendorId = (int) optional($user->vendor)->id;

    $items = \App\Models\OrderItem::query()
        ->with(['product:id,name,slug'])
        ->whereHas('order', fn($q) => $q->where('user_id', $user->id))
        ->whereIn('status', $allowed)
        ->whereDoesntHave('review', fn($q) => $q->where('user_id', $user->id))
        ->when($ownVendorId, fn($q) => $q->where('vendor_id', '!=', $ownVendorId))
        ->latest('id')
        ->paginate(20);

    return response()->json($items);
}


    public function update(Request $req, Review $review)
    {
        $user = $req->user();
        if ((int)$review->user_id !== (int)$user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        if (!$review->canEdit($user)) {
            return response()->json(['message' => 'Editing window has expired.'], 422);
        }

        $data = $req->validate([
            'rating'   => ['sometimes','integer', Rule::in([1,2,3,4,5])],
            'title'    => ['sometimes','nullable','string','max:255'],
            'comment'  => ['sometimes','nullable','string'],
            'images'   => ['sometimes','nullable','array','max:6'],
            'images.*' => ['nullable','string','max:2048'],
            'images.*'      => 'nullable|image|mimes:jpg,jpeg,png,webp,avif|max:2048',
        ]);

        $review->update($data);

        return response()->json(['message' => 'Review updated', 'review' => $review->fresh()]);
    }


    public function destroy(Request $req, Review $review)
    {
        $user = $req->user();
        if ((int)$review->user_id !== (int)$user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $review->delete();

        return response()->json(['message' => 'Review deleted']);
    }



public function markHelpful(Request $req, $id)
{
    $review = Review::findOrFail($id);
    $userId = (int) $req->user()->id;

    if ((int)$review->user_id === $userId) {
        return response()->json(['message' => 'You cannot mark your own review as helpful.'], 422);
    }


    $changes = $review->helpfulVoters()->syncWithoutDetaching([$userId]);

    if (empty($changes['attached'])) {
        $count = $review->helpfulVoters()->count();
        return response()->json(['message' => 'You already marked this review as helpful.', 'helpful_count' => $count], 422);
    }

    $count = $review->helpfulVoters()->count();
    $review->update(['helpful_count' => $count]);

    return response()->json(['helpful_count' => $count], 200);
}




    public function myReviews(Request $req)
    {
        $per = (int) $req->query('per_page', 20) ?: 20;

        $reviews = Review::query()
            ->where('user_id', $req->user()->id)
            ->with(['product:id,name,slug'])
            ->latest('id')
            ->paginate($per);

        return response()->json($reviews);
    }
}
