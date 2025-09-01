<?php

namespace App\Http\Controllers;

use App\Models\CategorySpecificationTemplate;
use Illuminate\Http\Request;
use App\Models\Category;


class CategorySpecificationTemplateController extends Controller
{
    public function index()
    {
        return response()->json(CategorySpecificationTemplate::with('category')->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'template_name' => 'required|string|max:255',
            'specification_fields' => 'required|array',
            'is_active' => 'boolean',
        ]);

        $template = CategorySpecificationTemplate::create([
            'category_id' => $request->category_id,
            'template_name' => $request->template_name,
            'specification_fields' => $request->specification_fields,
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json($template, 201);
    }

    public function show($categoryId)
    {
        $category = Category::findOrFail($categoryId);
        $template = $category->specificationTemplate()->where('is_active', true)->first();
        if (!$template) {
            return response()->json(['message' => 'No active specification template for this category'], 404);
        }

        
        $fields = (array) $template->specification_fields;
        $shared = [];
        $axes = [];

        foreach ($fields as $key => $cfg) {
            $cfg = is_array($cfg) ? $cfg : [];
            $type = $cfg['type'] ?? 'text';
            $isAxis = !empty($cfg['variant_axis']) && in_array($type, ['select','multi_select']);

            if ($isAxis) {
                $axes[$key] = [
                    'type' => $type,
                    'options' => array_values($cfg['options'] ?? []),
                    'code_map' => (array)($cfg['code_map'] ?? []),
                ];
            } else {
                $shared[$key] = $cfg; 
            }
        }

        return response()->json([
            'category' => ['id' => $category->id, 'name' => $category->name],
            'shared_fields' => $shared,
            'variant_axes'  => $axes,
        ]);
    }

    public function update(Request $request, \App\Models\CategorySpecificationTemplate $specification)
{
    
    

    $data = $request->validate([
        'category_id'          => 'sometimes|exists:categories,id',
        'template_name'        => 'sometimes|string|max:255',
        'specification_fields' => 'sometimes|array',
        'is_active'            => 'sometimes|boolean',
    ]);

    
    if (array_key_exists('is_active', $data) && $data['is_active'] === true) {
        \App\Models\CategorySpecificationTemplate::where('category_id', $specification->category_id)
            ->where('id', '!=', $specification->id)
            ->update(['is_active' => false]);
    }

    
    $specification->fill($data)->save();

    return response()->json(
        $specification->fresh('category'),
        200
    );
}

}