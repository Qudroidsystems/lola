<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    public function index()
    {
        $tags = Tag::withCount('products')->orderBy('name')->get();
        return view('tag.index', compact('tags'));
    }

    public function create() { return redirect()->route('tag.index'); }
    public function edit(string $id) { return redirect()->route('tag.index'); }
    public function show(string $id) { return redirect()->route('tag.index'); }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:tags,name']]);
        Tag::create($data);
        return back()->with('success', 'Tag created.');
    }

    public function update(Request $request, string $id)
    {
        $tag = Tag::findOrFail($id);
        $data = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('tags', 'name')->ignore($tag->id)]]);
        $tag->update($data);
        return back()->with('success', 'Tag updated.');
    }

    public function destroy(string $id)
    {
        $tag = Tag::find($id);
        if (!$tag) {
            return response()->json(['success' => false, 'message' => 'Tag not found.'], 404);
        }
        $tag->products()->detach();
        $tag->delete();
        return response()->json(['success' => true, 'message' => 'Tag deleted.']);
    }
}
