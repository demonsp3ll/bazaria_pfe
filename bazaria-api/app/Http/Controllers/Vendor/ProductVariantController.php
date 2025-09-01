<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\ProductVariant;
use App\Models\Product;
use App\Models\CategorySpecificationTemplate;

class ProductVariantController extends Controller
{
    private function authorizeVendorProduct(Product $product)
    {
        $user = request()->user();
        if (!$user->vendor || $user->vendor->id !== $product->vendor_id) {
            abort(403, 'Unauthorized.');
        }
    }

    public function index($productId)
    {
        $product = Product::findOrFail($productId);
        $this->authorizeVendorProduct($product);
        return response()->json($product->variants()->orderBy('sort_order')->orderBy('id')->get());
    }

    public function store(Request $request, $productId)
    {
        $request->merge(['product_id' => (int)$productId]);
        $validated = $request->validate([
            'product_id'      => 'required|exists:products,id',
            'name'            => 'nullable|string|max:255',
            'sku'             => [
                'nullable','string',
                Rule::unique('product_variants','sku')->where(fn($q) => $q->where('product_id', $productId)),
            ],
            'price'           => 'required|numeric|min:0',
            'stock_quantity'  => 'required|integer|min:0',
            'attributes'      => 'nullable|array',
            'weight'          => 'nullable|numeric|min:0',
            'dimensions'      => 'nullable|array',
            'dimensions.length' => 'nullable|numeric',
            'dimensions.width'  => 'nullable|numeric',
            'dimensions.height' => 'nullable|numeric',
            'is_active'       => 'sometimes|boolean',
            'sort_order'      => 'sometimes|integer',
        ]);

        $product = Product::findOrFail($productId);
        $this->authorizeVendorProduct($product);

        $attrs = (array)($validated['attributes'] ?? []);
        [$canon, $hash] = $this->canonAndHash($attrs);

        $validated['attributes'] = $canon;
        $validated['attributes_hash'] = $hash;

        $variant = null;
        DB::transaction(function () use (&$variant, $validated, $product) {
            $variant = ProductVariant::create($validated);
            $product->unsetRelation('variants');
            $product->recomputeStatus();
        }, 3);

        return response()->json(['message' => 'Variant created successfully.', 'variant' => $variant->fresh()], 201);
    }

    public function update(Request $request, $productId, ProductVariant $variant)
    {
        $product = Product::findOrFail($productId);
        $this->authorizeVendorProduct($product);
        if ((int)$variant->product_id !== (int)$productId) {
            return response()->json(['message' => 'Variant does not belong to this product.'], 403);
        }

        $validated = $request->validate([
            'name'           => 'sometimes|nullable|string|max:255',
            'sku'            => [
                'sometimes','nullable','string',
                Rule::unique('product_variants','sku')->where(fn($q) => $q->where('product_id', $productId))->ignore($variant->id),
            ],
            'price'          => 'sometimes|required|numeric|min:0',
            'stock_quantity' => 'sometimes|required|integer|min:0',
            'attributes'     => 'sometimes|nullable|array',
            'weight'         => 'sometimes|nullable|numeric|min:0',
            'dimensions'     => 'sometimes|nullable|array',
            'dimensions.length' => 'nullable|numeric',
            'dimensions.width'  => 'nullable|numeric',
            'dimensions.height' => 'nullable|numeric',
            'is_active'      => 'sometimes|boolean',
            'sort_order'     => 'sometimes|integer',
        ]);

        DB::transaction(function () use ($variant, $validated, $product) {
            if (array_key_exists('attributes', $validated)) {
                [$canon, $hash] = $this->canonAndHash((array)$validated['attributes']);
                $validated['attributes'] = $canon;
                $validated['attributes_hash'] = $hash;
            }
            $variant->update($validated);
            $product->unsetRelation('variants');
            $product->recomputeStatus();
        }, 3);

        return response()->json(['message' => 'Variant updated successfully.', 'variant' => $variant->fresh()], 200);
    }

    public function destroy($productId, ProductVariant $variant)
    {
        $product = Product::findOrFail($productId);
        $this->authorizeVendorProduct($product);
        if ((int)$variant->product_id !== (int)$productId) {
            return response()->json(['message' => 'Variant does not belong to this product.'], 403);
        }

        DB::transaction(function () use ($variant, $product) {
            $variant->delete();
            $product->unsetRelation('variants');
            $product->recomputeStatus();
        }, 3);

        return response()->json(['message' => 'Variant deleted successfully.']);
    }

    public function bulk(Request $request, $productId)
    {
        $product = Product::findOrFail($productId);
        $this->authorizeVendorProduct($product);

        $request->validate([
            'axes' => 'array',
            'axes.*' => 'string',
            'variants' => 'required|array|min:1',
        ]);

        
        $template = CategorySpecificationTemplate::where('category_id', $product->category_id)
            ->where('is_active', true)->first();
        $fields = (array) optional($template)->specification_fields;

        [$allowedAxes, $axisOptions] = $this->extractVariantAxes($fields);

        $axes = (array) $request->input('axes', []);
        
        foreach ($axes as $ax) {
            if (!array_key_exists($ax, $allowedAxes)) {
                return response()->json(['message' => "Axis '$ax' is not allowed for this category"], 422);
            }
        }

        $rows = $request->input('variants', []);
        if (!is_array($rows) || !count($rows)) {
            return response()->json(['message' => 'No variants provided'], 422);
        }

        $created = [];
        $hashesInBatch = [];

        DB::transaction(function () use ($rows, $axes, $axisOptions, $product, &$created, &$hashesInBatch) {
            foreach ($rows as $i => $row) {
                $price = data_get($row, 'price');
                $qty   = data_get($row, 'stock_quantity');
                $attrs = (array) data_get($row, 'attributes', []);
                $sku   = data_get($row, 'sku');
                $name  = data_get($row, 'name');
                $active= (bool) data_get($row, 'is_active', true);
                $order = (int)  data_get($row, 'sort_order', $i + 1);
                $weight = data_get($row, 'weight');
                $dimensions = data_get($row, 'dimensions');

                
                if (!is_numeric($price) || $price < 0) abort(422, "Row #".($i+1).": price must be >= 0");
                if (!is_numeric($qty) || $qty < 0) abort(422, "Row #".($i+1).": stock_quantity must be >= 0");

                
                $filtered = [];
                foreach ($attrs as $k => $v) {
                    if (!in_array($k, $axes)) continue; 
                    $opts = $axisOptions[$k] ?? [];
                    if (!in_array($v, $opts, true)) abort(422, "Row #".($i+1).": invalid value '$v' for axis '$k'");
                    $filtered[$k] = $v;
                }

                
                [$canon, $hash] = $this->canonAndHash($filtered);
                if (isset($hashesInBatch[$hash])) abort(422, "Duplicate variant combination in request at rows #".$hashesInBatch[$hash]." and #".($i+1));
                $hashesInBatch[$hash] = $i+1;

                
                if (!$name) {
                    $parts = [];
                    foreach ($canon as $k => $v) { $parts[] = ucfirst($k).': '.$v; }
                    $name = trim($product->name.' — '.implode(' / ', $parts));
                }

                $variantData = [
                    'product_id'      => $product->id,
                    'name'            => $name,
                    'sku'             => $sku,
                    'price'           => $price,
                    'stock_quantity'  => $qty,
                    'attributes'      => $canon,
                    'attributes_hash' => $hash,
                    'is_active'       => $active,
                    'sort_order'      => $order,
                ];

                
                if ($weight !== null) $variantData['weight'] = $weight;
                if ($dimensions !== null) $variantData['dimensions'] = $dimensions;

                $variant = ProductVariant::create($variantData);
                $created[] = $variant->fresh();
            }

            
            $product->unsetRelation('variants');
            $product->recomputeStatus();
        }, 3);

        return response()->json(['created' => $created], 201);
    }

    
    private function canonAndHash(array $attrs): array
    {
        if (empty($attrs)) return [[], md5('{}')];
        ksort($attrs, SORT_STRING);
        $canon = [];
        foreach ($attrs as $k => $v) { $canon[(string)$k] = (string)$v; }
        $hash = md5(json_encode($canon, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
        return [$canon, $hash];
    }

    private function extractVariantAxes(array $fields): array
    {
        $allowed = [];
        $options = [];
        foreach ($fields as $key => $cfg) {
            $cfg = is_array($cfg) ? $cfg : [];
            $type = $cfg['type'] ?? 'text';
            if (!empty($cfg['variant_axis']) && in_array($type, ['select','multi_select'])) {
                $allowed[$key] = true;
                $options[$key] = array_values($cfg['options'] ?? []);
            }
        }
        return [$allowed, $options];
    }
}