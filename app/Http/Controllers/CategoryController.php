<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with('cover')->withCount('products')->orderBy('name')->get();
        return view('category.index', compact('categories'));
    }

    public function create() { return redirect()->route('category.index'); }
    public function edit(string $id) { return redirect()->route('category.index'); }
    public function show(string $id) { return redirect()->route('category.index'); }

    private function rules(?int $id = null): array
    {
        return [
            'name'                 => ['required', 'string', 'max:120', Rule::unique('categories', 'name')->ignore($id)],
            'description'          => ['nullable', 'string', 'max:250'],
            'status'               => ['required', 'in:published,unpublished'],
            'avatar'               => ['nullable', 'image', 'mimes:' . \App\Support\Uploads::IMAGE_MIMES, 'max:' . \App\Support\Uploads::maxKilobytes()],
            'meta_tag_title'       => ['nullable', 'string', 'max:255'],
            'meta_tag_description' => ['nullable', 'string'],
            'meta_tag_keywords'    => ['nullable', 'string'],
        ];
    }

    private function saveCover(Request $request): ?int
    {
        if (!$request->hasFile('avatar')) {
            return null;
        }
        $file = $request->file('avatar');
        $path = \App\Support\Uploads::image($file, 'uploads', 1200);
        if (!$path) {
            return null;
        }
        return Upload::create([
            'path'      => $path,
            'filename'  => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size'      => $file->getSize(),
        ])->id;
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), \App\Support\Uploads::messages('avatar'));
        unset($data['avatar']);
        $data['cover_id'] = $this->saveCover($request);
        $data['is_featured'] = $request->boolean('is_featured');
        Category::create($data);
        return back()->with('success', 'Category created.');
    }

    public function update(Request $request, string $id)
    {
        $category = Category::with('cover')->findOrFail($id);
        $data = $request->validate($this->rules($category->id), \App\Support\Uploads::messages('avatar'));
        unset($data['avatar']);
        if ($coverId = $this->saveCover($request)) {
            if ($category->cover) {
                \App\Support\Uploads::delete($category->cover->path);
                $category->cover->delete();
            }
            $data['cover_id'] = $coverId;
        }
        $data['is_featured'] = $request->boolean('is_featured');
        $category->update($data);
        return back()->with('success', 'Category updated.');
    }

    public function destroy(string $id)
    {
        $category = Category::with('cover')->find($id);
        if (!$category) {
            return response()->json(['success' => false, 'message' => 'Category not found.'], 404);
        }
        $cover = $category->cover;
        $category->products()->detach();
        $category->delete();
        if ($cover) {
            \App\Support\Uploads::delete($cover->path);
            $cover->delete();
        }
        return response()->json(['success' => true, 'message' => 'Category deleted.']);
    }
}
