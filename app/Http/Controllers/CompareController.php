<?php

namespace App\Http\Controllers;

use App\Models\ComparedProduct;
use App\Models\Product;

class CompareController extends Controller
{
    private const MAX = 4;

    private function ids(): array
    {
        return ComparedProduct::where('user_id', auth()->id())->pluck('product_id')->all();
    }

    public function add(Product $product)
    {
        $ids = $this->ids();
        if (in_array($product->id, $ids)) {
            return back()->with('info', 'Already in your comparison.');
        }
        if (count($ids) >= self::MAX) {
            return back()->with('error', 'You can compare up to ' . self::MAX . ' products. Remove one first.');
        }
        ComparedProduct::create(['user_id' => auth()->id(), 'product_id' => $product->id]);
        return back()->with('success', 'Added to comparison.');
    }

    public function index()
    {
        $products = Product::with(['categories', 'brands'])->whereIn('id', $this->ids())->get();
        return view('frontend.compare', compact('products'));
    }

    public function remove(Product $product)
    {
        ComparedProduct::where('user_id', auth()->id())->where('product_id', $product->id)->delete();
        return back()->with('success', 'Removed from comparison.');
    }
}
