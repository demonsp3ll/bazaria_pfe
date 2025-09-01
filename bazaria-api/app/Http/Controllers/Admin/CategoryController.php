<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $onlyActive = $request->boolean('only_active', false);
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));

        $cats = Category::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('slug', 'like', "%{$q}%");
                });
            })
            ->when($onlyActive, fn ($qq) => $qq->where('is_active', 1))
            ->with('parent:id,name,slug')
            ->orderBy('sort_order')->orderBy('name')
            ->paginate($perPage);

        return response()->json($cats);
    }

    public function show(Category $category)
    {
        $category->load('parent:id,name,slug');
        return response()->json($category);
    }

    public function store(Request $request)
    {
        if ($request->filled('slug')) {
            $request->merge(['slug' => Str::slug($request->input('slug'))]);
        }

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['nullable', 'string', 'max:255', 'unique:categories,slug'],
            'description' => ['nullable', 'string'],
            'image'       => ['nullable', 'string', 'max:255'],
            'parent_id'   => ['nullable', 'integer', 'exists:categories,id'],
            'sort_order'  => ['nullable', 'integer'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        if (Category::where('slug', $data['slug'])->exists()) {
            $data['slug'] .= '-' . Str::lower(Str::random(4));
        }
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active']  = isset($data['is_active']) ? (int) $data['is_active'] : 1;

        $cat = Category::create($data);
        return response()->json($cat, 201);
    }

    public function update(Request $request, Category $category)
    {
        if ($request->filled('slug')) {
            $request->merge(['slug' => Str::slug($request->input('slug'))]);
        }

        $data = $request->validate([
            'name'        => ['sometimes', 'required', 'string', 'max:255'],
            'slug'        => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($category->id)],
            'description' => ['sometimes', 'nullable', 'string'],
            'image'       => ['sometimes', 'nullable', 'string', 'max:255'],
            'parent_id'   => [
                'sometimes', 'nullable', 'integer',
                Rule::notIn([$category->id]),
                'exists:categories,id',
                function ($attr, $value, $fail) use ($category) {
                    if (!$value) return;
                    $ancestorId = (int) $value;
                    while ($ancestorId) {
                        if ($ancestorId === (int) $category->id) {
                            return $fail('Cannot assign a descendant as parent (cycle detected).');
                        }
                        $ancestorId = (int) Category::where('id', $ancestorId)->value('parent_id');
                    }
                },
            ],
            'sort_order'  => ['sometimes', 'nullable', 'integer'],
            'is_active'   => ['sometimes', 'nullable', 'boolean'],
        ]);

        if (!empty($data['slug'])) {
            $exists = Category::where('slug', $data['slug'])
                ->where('id', '!=', $category->id)
                ->exists();
            if ($exists) {
                $data['slug'] .= '-' . Str::lower(Str::random(4));
            }
        }

        $category->update($data);
        return response()->json($category);
    }

    public function destroy(Category $category)
    {
        if ($category->children()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a category that has subcategories. Move or delete its children first.',
            ], 422);
        }

        if ($category->products()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a category that contains products. Reassign or remove those products first.',
            ], 422);
        }

        $category->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
