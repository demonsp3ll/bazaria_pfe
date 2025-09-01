<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use App\Models\Product;

class ProductVariantController extends Controller
{
    public function index(Request $request)
    {
        $variants = ProductVariant::with('product')->latest()->paginate(20);
        return response()->json($variants);
    }

    public function show(ProductVariant $variant)
    {
        $variant->load('product');
        return response()->json($variant);
    }

    public function update(Request $request, ProductVariant $variant)
    {
        $request->validate([
            'name'           => 'sometimes|required|string|max:255',
            'sku'            => 'sometimes|required|string|unique:product_variants,sku,' . $variant->id,
            'price'          => 'sometimes|required|numeric|min:0',
            'stock_quantity' => 'sometimes|required|integer|min:0',
            'attributes'     => 'nullable|array',
            'image'          => 'nullable|string',
        ]);

        $variant->update($request->only([
            'name', 'sku', 'price', 'stock_quantity', 'attributes', 'image'
        ]));

        return response()->json([
            'message' => 'Variant updated by admin.',
            'variant' => $variant,
        ]);
    }

    public function destroy(ProductVariant $variant)
    {
        $variant->delete();
        return response()->json(['message' => 'Variant deleted by admin.']);
    }
}
