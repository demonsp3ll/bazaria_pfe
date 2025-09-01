<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Review;

class ReviewController extends Controller
{

    public function index(Request $req, Product $product)
    {
        $per = (int) $req->query('per_page', 12) ?: 12;

        $reviews = Review::approved()
            ->forProduct($product->id)
            ->with(['user:id,first_name,last_name'])
            ->latest('id')
            ->paginate($per);

        $summaryRow = Review::approved()->forProduct($product->id)
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as count')->first();

        $distribution = Review::approved()->forProduct($product->id)
            ->selectRaw('rating, COUNT(*) as c')->groupBy('rating')->pluck('c','rating');

        return response()->json([
            'data' => $reviews->items(),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page'    => $reviews->lastPage(),
                'per_page'     => $reviews->perPage(),
                'total'        => $reviews->total(),
            ],
            'summary' => [
                'avg_rating'   => round((float)($summaryRow->avg_rating ?? 0), 2),
                'count'        => (int)($summaryRow->count ?? 0),
                'distribution' => [
                    5 => (int)($distribution[5] ?? 0),
                    4 => (int)($distribution[4] ?? 0),
                    3 => (int)($distribution[3] ?? 0),
                    2 => (int)($distribution[2] ?? 0),
                    1 => (int)($distribution[1] ?? 0),
                ],
            ],
        ]);
    }


    public function summary(Product $product)
    {
        $q = Review::where('product_id', $product->id)
            ->where('status','approved');

        $counts = $q->selectRaw('rating, COUNT(*) as c')->groupBy('rating')->pluck('c','rating');
        $total  = (int) $q->count();
        $avg    = (float) $q->avg('rating');

        $breakdown = [1=>0,2=>0,3=>0,4=>0,5=>0];
        foreach ($breakdown as $k => $v) {
            $breakdown[$k] = (int)($counts[$k] ?? 0);
        }

        return response()->json([
            'total'     => $total,
            'average'   => $total ? round($avg, 2) : 0.0,
            'breakdown' => $breakdown,
        ]);
    }
}
