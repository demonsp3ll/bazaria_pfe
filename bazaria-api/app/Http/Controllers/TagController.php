<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
public function index()
    {
        $tags = Tag::select('id', 'name', 'slug')->orderBy('name')->get();
        return response()->json($tags);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
   public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:50|unique:tags,name',
    ]);

    $tag = \App\Models\Tag::create([
        'name' => $request->name,
        'slug' => \Str::slug($request->name),
    ]);

    return response()->json(['message' => 'Tag created', 'tag' => $tag], 201);
}


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Tag $tag)
{
    $request->validate([
        'name' => 'required|string|max:50|unique:tags,name,' . $tag->id,
    ]);

    $tag->update([
        'name' => $request->name,
        'slug' => \Str::slug($request->name),
    ]);

    return response()->json(['message' => 'Tag updated', 'tag' => $tag]);
}


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
  public function destroy(Tag $tag)
{
    $tag->delete();

    return response()->json(['message' => 'Tag deleted']);
}

}
