<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $featuredCategories = Category::with('cover')->where('status', 'published')
            ->withCount(['products' => fn ($q) => $q->published()])
            ->orderByDesc('is_featured')->orderBy('name')->take(6)->get();

        $base = fn () => Product::published()->withAvg('reviews', 'rating');
        $featured = $base()->where('is_featured', true)->latest()->take(8)->get();
        $newProducts = $base()->latest()->take(8)->get();
        $onSale = $base()->whereNotNull('sale_price')->where('sale_price', '>', 0)->whereColumn('sale_price', '<', 'base_price')->latest()->take(4)->get();
        $bestSellers = $base()->withSum(['orderItems as sold' => fn ($q) => $q->whereHas('order', fn ($o) => $o->revenue())], 'quantity')
            ->orderByDesc('sold')->take(4)->get()->filter(fn ($p) => $p->sold > 0);

        return view('frontend.home', compact('featuredCategories', 'featured', 'newProducts', 'onSale', 'bestSellers'));
    }

    public function about()
    {
        return view('frontend.about');
    }
}
