<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use App\Models\Tag;

class TagController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string)$request->query('q', ''));
        $perPage = max(1, min((int)$request->query('per_page', 20), 100));

        $tags = Tag::query()
            ->when($q !== '', fn($qq) =>
                $qq->where('name', 'like', "%{$q}%")
                   ->orWhere('slug', 'like', "%{$q}%")
            )
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json($tags);
    }

    public function show(Tag $tag)
    {
        return response()->json($tag);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:255', 'unique:tags,name'],
            'slug' => ['nullable','string','max:255', 'unique:tags,slug'],
        ]);

        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        
        if (Tag::where('slug', $data['slug'])->exists()) {
            $data['slug'] .= '-' . Str::random(4);
        }

        $tag = Tag::create($data);
        return response()->json($tag, 201);
    }

    public function update(Request $request, Tag $tag)
    {
        $data = $request->validate([
            'name' => ['sometimes','required','string','max:255', Rule::unique('tags','name')->ignore($tag->id)],
            'slug' => ['sometimes','nullable','string','max:255', Rule::unique('tags','slug')->ignore($tag->id)],
        ]);

if (\array_key_exists('name', $data) && !\array_key_exists('slug', $data)) {
            $maybe = Str::slug($data['name']);
            if ($maybe !== $tag->slug) $data['slug'] = $maybe;
        }

        if (!empty($data['slug'])) {
            $exists = Tag::where('slug', $data['slug'])->where('id','!=',$tag->id)->exists();
            if ($exists) $data['slug'] .= '-' . Str::random(4);
        }

        $tag->update($data);
        return response()->json($tag);
    }

    public function destroy(Tag $tag)
    {
        $tag->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
