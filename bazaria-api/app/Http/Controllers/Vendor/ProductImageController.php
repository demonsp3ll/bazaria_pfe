<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;

class ProductImageController extends Controller
{
    private function authorizeVendor(Product $product)
    {
        $user = request()->user();
        if (!$user->vendor || $user->vendor->id !== $product->vendor_id) {
            abort(403, 'Unauthorized.');
        }
    }

    public function index(Product $product)
    {
        $this->authorizeVendor($product);

        $images = $product->images()
            ->orderBy('media_type')
            ->orderBy('sort_order')
            ->get();

        return response()->json($images);
    }

    public function store(Request $request, Product $product)
    {
        $this->authorizeVendor($product);

        if (!$request->hasFile('image')) {
            return response()->json(['message' => 'No file uploaded.'], 400);
        }

        $file = $request->file('image');
        $mime = $file->getMimeType();

        $isVideo = str_starts_with($mime, 'video/');
        $mediaType = $isVideo ? 'video' : 'image';

        if ($mediaType === 'image' && $product->images()->where('media_type', 'image')->count() >= 5) {
            return response()->json(['message' => 'Max 5 images allowed per product.'], 422);
        }
        if ($mediaType === 'video' && $product->images()->where('media_type', 'video')->exists()) {
            return response()->json(['message' => 'Only 1 video allowed per product.'], 422);
        }

        $rules = [
            'image' => $isVideo
                ? 'required|mimetypes:video/mp4,video/quicktime|max:10240'
                : 'required|image|max:2048',
            'alt_text' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer',
            'is_primary' => 'nullable|boolean',
        ];
        $request->validate($rules);

        if (!$isVideo && $request->is_primary) {
            $product->images()->where('media_type', 'image')->update(['is_primary' => false]);
        }

        $path = $file->store('product-media', 'public');

        $image = $product->images()->create([
            'image_path' => $path,
            'alt_text' => $request->alt_text,
            'sort_order' => $request->sort_order ?? 0,
            'is_primary' => !$isVideo && $request->is_primary,
            'media_type' => $mediaType,
        ]);

       return response()->json(['message' => 'Image updated successfully.', 'media' => $image]);
    }

   public function update(Request $request, Product $product, $imageId)
{
    $this->authorizeVendor($product);

    $image = $product->images()->find($imageId);
    if (!$image) {
        return response()->json(['message' => 'Image not found.'], 404);
    }

    $request->validate([
        'alt_text' => 'nullable|string|max:255',
        'sort_order' => 'nullable|integer',
        'is_primary' => 'nullable|boolean',
    ]);

    if ($request->has('is_primary') && $request->is_primary && $image->media_type === 'image') {
        $product->images()->where('media_type', 'image')->update(['is_primary' => false]);
        $image->is_primary = true;
    }

    $image->alt_text = $request->alt_text ?? $image->alt_text;
    $image->sort_order = $request->sort_order ?? $image->sort_order;
    $image->save();

    
    return response()->json([
        'message' => ucfirst($image->media_type) . ' updated successfully.',
        'image'   => $image->fresh(),
    ], 200); 
}

    public function destroy(Product $product, $imageId)
    {
        $this->authorizeVendor($product);

        $image = $product->images()->find($imageId);
        if (!$image) {
            return response()->json(['message' => 'Image not found.'], 404);
        }

        Storage::disk('public')->delete($image->image_path);
        $image->delete();

        return response()->json(['message' => 'Image deleted successfully.']);
    }
}
