<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Product;
use App\Models\Tag;
use App\Models\CategorySpecificationTemplate;

class ProductController extends Controller
{
    private function authorizeVendor(Product $product)
    {
        $user = request()->user();
        if ($user->role !== 'vendor' || !$user->vendor || $user->vendor->id !== $product->vendor_id) {
            abort(403, 'Unauthorized.');
        }
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $products = $user->vendor->products()
            ->with(['tags','variants'])
            ->withoutTrashed()
            ->latest()
            ->get();

        return response()->json($products);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->vendor) return response()->json(['message' => 'Unauthorized'], 403);
        if ($user->vendor->status !== 'approved') {
            return response()->json([
                'message' => 'Vendor not approved',
                'current_status' => $user->vendor->status
            ], 403);
        }

        try {
            $validated = $request->validate([
                'name'                => 'required|string|max:255',
                'short_description'   => 'nullable|string',
                'description'         => 'nullable|string',
                'specifications'      => 'nullable|array',
                'category_id'         => 'required|exists:categories,id',
                'dimensions'          => 'nullable|array',
                'dimensions.length'   => 'nullable|numeric',
                'dimensions.width'    => 'nullable|numeric',
                'dimensions.height'   => 'nullable|numeric',
                'weight'              => 'nullable|numeric|min:0',
                'is_featured'         => 'boolean',
                'tags'                => 'nullable|array',
                'tags.*'              => 'string|exists:tags,slug',
            ]);

            
            $template = CategorySpecificationTemplate::where('category_id', $validated['category_id'])
                ->where('is_active', true)->first();

            if ($template) {
                $sharedOnly = array_filter(
                    (array) $template->specification_fields,
                    fn ($cfg) => empty($cfg['variant_axis'])
                );
                $this->validateSpecifications($validated['specifications'] ?? [], $sharedOnly);
            }

            
            $baseSlug = Str::slug($validated['name']);
            $slug = $this->uniqueVendorSlug($user->vendor->id, $baseSlug);

            $productData = [
                'category_id'        => $validated['category_id'],
                'name'               => $validated['name'],
                'slug'               => $slug,
                'short_description'  => $validated['short_description'] ?? null,
                'description'        => $validated['description'] ?? null,
                'specifications'     => $validated['specifications'] ?? null,
                'dimensions'         => $validated['dimensions'] ?? null,
                'weight'             => $validated['weight'] ?? null,
                'is_featured'        => (bool)($validated['is_featured'] ?? false),
                'status'             => 'inactive', 
            ];

            if ($template) {
                $productData['spec_template_id'] = $template->id;
                $productData['spec_template_version'] = $template->version ?? 1;
            }

            $product = $user->vendor->products()->create($productData);

            if (!empty($validated['tags'])) {
                $tagIds = Tag::whereIn('slug', $validated['tags'])->pluck('id');
                $product->tags()->sync($tagIds);
            }

            return response()->json([
                'message' => 'Product created successfully.',
                'product' => $product->fresh(['tags','variants','category']),
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Throwable $e) {
            \Log::error('Product creation failed', [
                'error' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Product creation failed'], 500);
        }
    }

    public function show(Product $product)
    {
        $this->authorizeVendor($product);
        $product->load(['category', 'variants', 'tags']);
        return response()->json($product);
    }

    public function update(Request $request, Product $product)
    {
        try {
            $this->authorizeVendor($product);

            $validated = $request->validate([
                'name'               => 'sometimes|string|max:255',
                'short_description'  => 'nullable|string',
                'description'        => 'nullable|string',
                'specifications'     => 'nullable|array',
                'dimensions'         => 'nullable|array',
                'dimensions.length'  => 'nullable|numeric',
                'dimensions.width'   => 'nullable|numeric',
                'dimensions.height'  => 'nullable|numeric',
                'category_id'        => 'sometimes|exists:categories,id',
                'weight'             => 'nullable|numeric|min:0',
                'is_featured'        => 'boolean',
                'tags'               => 'nullable|array',
                'tags.*'             => 'string|exists:tags,slug',
            ]);

            
            if ($request->filled('category_id')) {
                $template = CategorySpecificationTemplate::where('category_id', $request->category_id)
                    ->where('is_active', true)->first();

                if ($template) {
                    $tplFields  = (array) $template->specification_fields;
                    $sharedOnly = array_filter($tplFields, fn ($cfg) => empty($cfg['variant_axis']));
                    $this->validateSpecifications($request->specifications ?? [], $sharedOnly);

                    $validated['spec_template_id'] = $template->id;
                    $validated['spec_template_version'] = $template->version ?? 1;
                }
            }
            
            elseif ($request->has('specifications') && $product->category_id) {
                $template = CategorySpecificationTemplate::where('category_id', $product->category_id)
                    ->where('is_active', true)->first();

                if ($template) {
                    $tplFields  = (array) $template->specification_fields;
                    $sharedOnly = array_filter($tplFields, fn ($cfg) => empty($cfg['variant_axis']));
                    $this->validateSpecifications($request->specifications ?? [], $sharedOnly);
                }
            }

            if ($request->filled('name') && $request->name !== $product->name) {
                $validated['slug'] = $this->uniqueVendorSlug($product->vendor_id, Str::slug($request->name));
            }

            $product->update($validated);

            if ($request->has('tags')) {
                $tagIds = Tag::whereIn('slug', $request->tags)->pluck('id');
                $product->tags()->sync($tagIds);
            }

            $product->recomputeStatus();

            return response()->json([
                'message' => 'Product updated successfully.',
                'product' => $product->fresh(['variants', 'category', 'tags']),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            \Log::error('Product update failed', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Product update failed'], 500);
        }
    }

    public function updateStatus(Request $request, Product $product)
    {
        $this->authorizeVendor($product);
        $request->validate(['status' => 'required|in:active,inactive']);

        if ($request->status === 'inactive') {
            $product->status = 'inactive';
            $product->save();
        } else {
            $product->recomputeStatus();
        }

        return response()->json(['message' => 'Product status updated.', 'status' => $product->status]);
    }

    public function publish(Request $request, Product $product)
    {
        $this->authorizeVendor($product);
        $product->published_at = now();
        $product->save();
        $product->recomputeStatus();
        return response()->json([
            'message' => 'Product published.',
            'product' => $product->fresh(['variants']),
        ], 200);
    }

    public function destroy(Product $product)
    {
        $this->authorizeVendor($product);
        $product->delete();
        return response()->json(['message' => 'Product deleted (soft).']);
    }

    public function restore($id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $this->authorizeVendor($product);
        $product->restore();
        return response()->json(['message' => 'Product restored.']);
    }

    private function validateSpecifications(array $specs, array $templateFields)
    {
        $rules = [];

        foreach ($templateFields as $field => $config) {
            $config  = is_array($config) ? $config : [];
            if (!empty($config['variant_axis'])) continue; 

            $baseKey  = "specifications.$field";
            $required = !empty($config['required']);
            $type     = strtolower(trim($config['type'] ?? 'text'));

            
            $rules[$baseKey] = [$required ? 'required' : 'nullable'];

            switch ($type) {
                case 'select':
                    $rules[$baseKey][] = 'string';
                    if (!empty($config['options']) && is_array($config['options'])) {
                        $rules[$baseKey][] = 'in:' . implode(',', $config['options']);
                    }
                    break;

                case 'multi_select':
                    
                    $rules[$baseKey][] = 'array';
                    $rules["$baseKey.*"] = ['distinct'];
                    if (!empty($config['options']) && is_array($config['options'])) {
                        $rules["$baseKey.*"][] = 'in:' . implode(',', $config['options']);
                    }
                    break;

                case 'boolean':
                    $rules[$baseKey][] = 'boolean';
                    break;

                case 'number':
                    $rules[$baseKey][] = 'numeric';
                    if (isset($config['min'])) $rules[$baseKey][] = 'min:' . $config['min'];
                    if (isset($config['max'])) $rules[$baseKey][] = 'max:' . $config['max'];
                    break;

                case 'color_picker':
                case 'text':
                default:
                    $rules[$baseKey][] = 'string';
                    break;
            }
        }

        validator(['specifications' => $specs], $rules)->validate();
    }

    private function uniqueVendorSlug(int $vendorId, string $base): string
    {
        $slug = $base ?: 'product';
        $i = 2;
        while (
            Product::withTrashed()->where('vendor_id', $vendorId)->where('slug', $slug)->exists()
        ) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}
