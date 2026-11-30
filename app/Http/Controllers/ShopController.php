<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $q = Product::published()->withAvg('reviews', 'rating')->withCount('reviews');

        if ($term = trim((string) $request->query('search', $request->query('q', '')))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"));
        }
        if ($request->filled('category')) {
            $q->whereHas('categories', fn ($c) => $c->where('slug', $request->category)->orWhere('categories.id', $request->category));
        }
        if ($request->filled('brand')) {
            $q->whereHas('brands', fn ($b) => $b->where('slug', $request->brand));
        }
        if ($request->filled('tag')) {
            $q->whereHas('tags', fn ($t) => $t->where('tags.id', $request->tag));
        }
        // Effective price = sale price when it is lower, otherwise regular price.
        $priceSql = 'CASE WHEN sale_price > 0 AND sale_price < base_price THEN sale_price ELSE base_price END';
        if ($request->filled('min')) {
            $q->whereRaw("$priceSql >= CAST(? AS DECIMAL(12,2))", [\App\Support\Store::toBase((float) $request->min)]);
        }
        if ($request->filled('max')) {
            $q->whereRaw("$priceSql <= CAST(? AS DECIMAL(12,2))", [\App\Support\Store::toBase((float) $request->max)]);
        }
        if ($request->boolean('in_stock')) {
            $q->where('stock', '>', 0);
        }
        if ($request->boolean('sale')) {
            $q->where('sale_price', '>', 0)->whereColumn('sale_price', '<', 'base_price');
        }

        match ($request->query('sort', 'newest')) {
            'price_asc'  => $q->orderByRaw("$priceSql asc"),
            'price_desc' => $q->orderByRaw("$priceSql desc"),
            'name_asc'   => $q->orderBy('name'),
            'popular'    => $q->withSum(['orderItems as sold' => fn ($oi) => $oi->whereHas('order', fn ($o) => $o->revenue())], 'quantity')->orderByDesc('sold'),
            'rating'     => $q->orderByDesc('reviews_avg_rating'),
            default      => $q->orderByDesc('is_featured')->latest(),
        };

        $products = $q->paginate(12)->withQueryString();
        $categories = Category::where('status', 'published')->withCount(['products' => fn ($p) => $p->published()])->orderBy('name')->get();
        $brands = Brand::withCount(['products' => fn ($p) => $p->published()])->orderBy('name')->get()->filter(fn ($b) => $b->products_count > 0);
        $activeCategory = $request->filled('category') ? $categories->first(fn ($c) => $c->slug === $request->category || (string) $c->id === $request->category) : null;
        $priceRange = Product::published()->selectRaw("MIN($priceSql) as lo, MAX($priceSql) as hi")->first();

        if ($request->ajax() && $request->boolean('partial')) {
            return view('frontend.partials.product-grid', compact('products'));
        }

        return view('frontend.shop', compact('products', 'categories', 'brands', 'activeCategory', 'priceRange'));
    }

    public function show(string $id)
    {
        $product = Product::with(['categories', 'brands', 'tags', 'images', 'reviews' => fn ($r) => $r->latest()->with('user:id,name,avatar')])
            ->withAvg('reviews', 'rating')->findOrFail($id);

        $isStaff = auth()->check() && auth()->user()->isStaff();
        abort_unless($product->is_published || $isStaff, 404);

        $related = Product::published()->where('id', '!=', $product->id)
            ->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $product->categories->pluck('id')))
            ->withAvg('reviews', 'rating')->inRandomOrder()->take(4)->get();

        $userReview = auth()->check() ? $product->reviews->firstWhere('user_id', auth()->id()) : null;
        $canReview = auth()->check() && auth()->user()->orders()->revenue()->whereHas('items', fn ($i) => $i->where('product_id', $product->id))->exists();
        $inWishlist = auth()->check() && auth()->user()->wishlistItems()->where('product_id', $product->id)->exists();
        $inCart = app(\App\Services\CartService::class)->quantityOf($product->id);

        return view('frontend.singleProduct', compact('product', 'related', 'userReview', 'canReview', 'inWishlist', 'inCart'));
    }
}
