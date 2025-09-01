<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductVariantController extends Controller
{
    public function index(Product $product)
    {
        if ($product->status !== 'active') {
            return response()->json(['message' => 'Product not available.'], 404);
        }

        $variants = $product->variants()->select('id', 'name', 'sku', 'price', 'stock_quantity', 'attributes', 'is_active')->get();

        return response()->json($variants);
    }
}
