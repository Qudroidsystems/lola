<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Tag;
use App\Models\Unit;
use App\Models\Upload;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    private function handleUpload($file): ?Upload
    {
        if ($file && $file->isValid() && ($path = \App\Support\Uploads::image($file, 'uploads'))) {
            return Upload::create([
                'filename'      => $file->getClientOriginalName(),
                'path'          => 'storage/' . $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => $file->getClientMimeType(),
            ]);
        }
        return null;
    }

    private function deleteFile(?string $path): void
    {
        \App\Support\Uploads::delete($path);
    }

    public function index(Request $request)
    {
        $q = Product::query()->with(['categories', 'brands'])->withExists('orderItems')->withSum(['orderItems as sold' => function ($oi) {
            $oi->whereHas('order', fn ($o) => $o->revenue());
        }], 'quantity');

        if ($request->filled('q')) {
            $term = '%' . trim($request->q) . '%';
            $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term));
        }
        if ($request->filled('category')) {
            $q->whereHas('categories', fn ($c) => $c->where('categories.id', $request->category));
        }
        if ($request->query('status') === 'archived') {
            $q->onlyTrashed();
        } elseif ($request->filled('status')) {
            $q->whereRaw('LOWER(status) = ?', [strtolower($request->status)]);
        }
        match ($request->query('stock')) {
            'low'  => $q->where('stock', '>', 0)->whereColumn('stock', '<=', 'stock_alert'),
            'out'  => $q->where('stock', '<=', 0),
            'in'   => $q->where('stock', '>', 0),
            default => null,
        };
        match ($request->query('sort', 'newest')) {
            'name'       => $q->orderBy('name'),
            'price_low'  => $q->orderBy('base_price'),
            'price_high' => $q->orderByDesc('base_price'),
            'stock'      => $q->orderBy('stock'),
            'best'       => $q->orderByDesc('sold'),
            default      => $q->latest(),
        };

        $products = $q->paginate(20)->withQueryString();
        $categories = Category::orderBy('name')->get(['id', 'name']);
        $stats = [
            'total'     => Product::count(),
            'published' => Product::published()->count(),
            'low'       => Product::where('stock', '>', 0)->whereColumn('stock', '<=', 'stock_alert')->count(),
            'out'       => Product::where('stock', '<=', 0)->count(),
            'value'     => (float) Product::selectRaw('SUM(stock * COALESCE(NULLIF(cost_price, 0), base_price)) as v')->value('v'),
            'archived'  => Product::onlyTrashed()->count(),
        ];

        return view('product.index', compact('products', 'categories', 'stats'));
    }

    private function formData(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
            'tags'       => Tag::orderBy('name')->get(['id', 'name']),
            'stores'     => Warehouse::orderBy('name')->get(),
            'units'      => Unit::orderBy('name')->get(),
            'brands'     => Brand::orderBy('name')->get(),
        ];
    }

    public function create()
    {
        return view('product.form', array_merge($this->formData(), ['product' => new Product(['status' => 'published', 'stock' => 0, 'stock_alert' => 5])]));
    }

    public function edit(string $id)
    {
        $product = Product::withTrashed()->with(['categories', 'tags', 'units', 'brands', 'warehouses', 'images'])->findOrFail($id);
        $movements = Stock::where('product_id', $id)->with('user:id,name')->latest()->take(10)->get();
        return view('product.form', array_merge($this->formData(), compact('product', 'movements')));
    }

    public function show(string $id)
    {
        return redirect()->route('product.edit', $id);
    }

    private function rules(?Product $product = null): array
    {
        $id = $product?->id;
        return [
            'product_name'         => ['required', 'max:255', Rule::unique('products', 'name')->ignore($id)],
            'description'          => 'nullable|string',
            'status'               => 'required|in:published,draft',
            'category'             => 'required|array|min:1',
            'category.*'           => 'exists:categories,id',
            'unit'                 => 'nullable|array',
            'unit.*'               => 'exists:units,id',
            'brand'                => 'nullable|array',
            'brand.*'              => 'exists:brands,id',
            'warehouses'           => 'nullable|array',
            'warehouses.*'         => 'exists:warehouses,id',
            'sku'                  => ['required', 'max:255', Rule::unique('products', 'sku')->ignore($id)],
            'barcode'              => 'nullable|string|max:255',
            'stock'                => 'required|integer|min:0',
            'stock_alert'          => 'nullable|integer|min:0',
            'price'                => 'required|numeric|min:0',
            'sale_price'           => 'nullable|numeric|min:0|lte:price',
            'cost_price'           => 'nullable|numeric|min:0',
            'tax'                  => 'nullable|numeric|min:0|max:100',
            'vat_amount'           => 'nullable|numeric|min:0|max:100',
            'selected_tag_ids'     => 'nullable|array',
            'selected_tag_ids.*'   => 'exists:tags,id',
            'meta_title'           => 'nullable|string|max:255',
            'meta_tag_description' => 'nullable|string',
            'meta_tag_keywords'    => 'nullable|string',
            'thumbnail'            => ($product ? 'nullable' : 'required') . '|image|mimes:' . \App\Support\Uploads::IMAGE_MIMES . '|max:' . \App\Support\Uploads::maxKilobytes(),
            'images'               => 'nullable|array|max:10',
            'images.*'             => 'image|mimes:' . \App\Support\Uploads::IMAGE_MIMES . '|max:' . \App\Support\Uploads::maxKilobytes(),
            'remove_images'        => 'nullable|array',
            'remove_images.*'      => 'integer',
        ];
    }

    private function attributes(array $v, Request $request): array
    {
        $sale = isset($v['sale_price']) && (float) $v['sale_price'] > 0 ? $v['sale_price'] : null;
        return [
            'name'                 => $v['product_name'],
            'description'          => $v['description'] ?? null,
            'status'               => $v['status'],
            'sku'                  => $v['sku'],
            'barcode'              => $v['barcode'] ?? null,
            'stock'                => $v['stock'],
            'stock_alert'          => $v['stock_alert'] ?? 0,
            'base_price'           => $v['price'],
            'sale_price'           => $sale,
            'cost_price'           => $v['cost_price'] ?? null,
            'is_featured'          => $request->boolean('is_featured'),
            'is_new'               => $request->boolean('is_new'),
            'on_sale'              => $request->boolean('on_sale') && $sale !== null,
            'tax'                  => $v['tax'] ?? null,
            'vat_amount'           => $v['vat_amount'] ?? null,
            'meta_tag_title'       => $v['meta_title'] ?? null,
            'meta_tag_description' => $v['meta_tag_description'] ?? null,
            'meta_tag_keywords'    => $v['meta_tag_keywords'] ?? null,
        ];
    }

    private function syncRelations(Product $product, array $v, Request $request): void
    {
        $product->categories()->sync($v['category']);
        $product->units()->sync($v['unit'] ?? []);
        $product->brands()->sync($v['brand'] ?? []);
        $product->warehouses()->sync(array_fill_keys($v['warehouses'] ?? [], ['quantity' => $v['stock']]));
        $product->tags()->sync($v['selected_tag_ids'] ?? []);

        if (!empty($v['remove_images'])) {
            foreach ($product->images()->whereIn('uploads.id', $v['remove_images'])->get() as $img) {
                $product->images()->detach($img->id);
                $this->deleteFile($img->path);
                $img->delete();
            }
        }
        if ($request->hasFile('images')) {
            $order = (int) $product->images()->count();
            foreach ($request->file('images') as $file) {
                if ($upload = $this->handleUpload($file)) {
                    $product->images()->attach($upload->id, ['type' => 'gallery', 'sort_order' => ++$order]);
                }
            }
        }
    }

    public function store(Request $request)
    {
        $v = $request->validate($this->rules(), \App\Support\Uploads::messages('thumbnail', 'images.*'));

        $product = DB::transaction(function () use ($v, $request) {
            $attrs = $this->attributes($v, $request);
            $attrs['thumbnail'] = optional($this->handleUpload($request->file('thumbnail')))->path;
            $product = Product::create($attrs);
            $this->syncRelations($product, $v, $request);
            if ((int) $v['stock'] > 0) {
                Stock::create(['product_id' => $product->id, 'quantity' => (int) $v['stock'], 'type' => 'Addition', 'reason' => 'Opening stock', 'user_id' => auth()->id()]);
            }
            return $product;
        });

        return redirect()->route($request->input('after') === 'new' ? 'product.create' : 'product.edit', $request->input('after') === 'new' ? [] : $product)
            ->with('success', "“{$product->name}” was created.");
    }

    public function update(Request $request, string $id)
    {
        $product = Product::findOrFail($id);
        $v = $request->validate($this->rules($product), \App\Support\Uploads::messages('thumbnail', 'images.*'));

        DB::transaction(function () use ($product, $v, $request) {
            $oldStock = (int) $product->stock;
            $product->update($this->attributes($v, $request));

            if ($request->hasFile('thumbnail') && ($upload = $this->handleUpload($request->file('thumbnail')))) {
                $this->deleteFile($product->thumbnail);
                $product->update(['thumbnail' => $upload->path]);
            }
            $this->syncRelations($product, $v, $request);

            $diff = (int) $v['stock'] - $oldStock;
            if ($diff !== 0) {
                Stock::create(['product_id' => $product->id, 'quantity' => $diff, 'type' => $diff > 0 ? 'Addition' : 'Reduction', 'reason' => 'Manual adjustment', 'user_id' => auth()->id()]);
            }
        });

        return redirect()->route('product.edit', $product)->with('success', 'Product saved.');
    }

    /**
     * Products that appear in orders are ARCHIVED (soft-deleted) so order history,
     * invoices and sales reports stay correct. Products never ordered are deleted for good.
     */
    public function destroy(Request $request, string $id)
    {
        $product = Product::with('images')->findOrFail($id);

        // Nobody should be able to keep buying it.
        $product->cartItems()->delete();
        \App\Models\WishlistItem::where('product_id', $product->id)->delete();
        \App\Models\ComparedProduct::where('product_id', $product->id)->delete();

        if ($product->orderItems()->exists()) {
            $product->delete(); // soft delete
            $msg = "“{$product->name}” was archived. It has past orders, so it's kept for your records — find it under Products → Archived to restore it.";
            return $request->expectsJson()
                ? response()->json(['success' => true, 'archived' => true, 'message' => $msg])
                : redirect()->route('product.index')->with('success', $msg);
        }

        DB::transaction(function () use ($product) {
            $this->deleteFile($product->thumbnail);
            foreach ($product->images as $image) {
                $this->deleteFile($image->path);
                $product->images()->detach($image->id);
                $image->delete();
            }
            $product->categories()->detach();
            $product->tags()->detach();
            $product->units()->detach();
            $product->brands()->detach();
            $product->warehouses()->detach();
            Stock::where('product_id', $product->id)->delete();
            \App\Models\Review::where('product_id', $product->id)->delete();
            $product->forceDelete();
        });

        $msg = "“{$product->name}” was deleted.";
        return $request->expectsJson()
            ? response()->json(['success' => true, 'archived' => false, 'message' => $msg])
            : redirect()->route('product.index')->with('success', $msg);
    }

    public function restore(string $id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();
        return redirect()->route('product.edit', $product)->with('success', "“{$product->name}” was restored. It's back in your catalogue (check its status before publishing).");
    }

    /** Storefront live search (JSON). */
    public function search(Request $request)
    {
        $term = trim((string) $request->query('q', $request->query('query', '')));
        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }
        $results = Product::published()
            ->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"))
            ->orderByDesc('is_featured')->take(8)->get()
            ->map(fn (Product $p) => [
                'id'    => $p->id,
                'name'  => $p->name,
                'price' => money($p->price),
                'image' => $p->image_url,
                'url'   => route('shop.show', $p->id),
            ]);
        return response()->json(['results' => $results]);
    }
}
