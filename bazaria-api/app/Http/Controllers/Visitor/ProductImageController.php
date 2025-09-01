<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    public function index(Product $product)
    {
        $images = $product->images()
            ->where('media_type', 'image')
            ->orderBy('sort_order')
            ->get(['image_path', 'alt_text']);

        return response()->json($images);
    }
}