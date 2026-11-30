<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    public function index()
    {
        $brands = Brand::withCount('products')->orderBy('name')->get();
        return view('brand.index', compact('brands'));
    }

    public function create() { return redirect()->route('brand.index'); }
    public function edit(string $id) { return redirect()->route('brand.index'); }
    public function show(string $id) { return redirect()->route('brand.index'); }

    private function validated(Request $request, ?int $id = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        return $request->validate([
            'name'        => ['required', 'string', 'max:120', Rule::unique('brands', 'name')->ignore($id)],
            'slug'        => ['required', 'string', 'max:140', Rule::unique('brands', 'slug')->ignore($id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    public function store(Request $request)
    {
        Brand::create($this->validated($request));
        return back()->with('success', 'Brand created.');
    }

    public function update(Request $request, string $id)
    {
        $brand = Brand::findOrFail($id);
        $brand->update($this->validated($request, $brand->id));
        return back()->with('success', 'Brand updated.');
    }

    public function destroy(string $id)
    {
        $brand = Brand::find($id);
        if (!$brand) {
            return response()->json(['success' => false, 'message' => 'Brand not found.'], 404);
        }
        $brand->products()->detach();
        $brand->delete();
        return response()->json(['success' => true, 'message' => 'Brand deleted.']);
    }
}
