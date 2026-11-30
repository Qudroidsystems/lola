<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** One review per customer per product; posting again updates it. */
    public function store(Request $request, $productId)
    {
        $product = Product::findOrFail($productId);
        $data = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);
        Review::updateOrCreate(['user_id' => $request->user()->id, 'product_id' => $product->id], $data);
        return redirect()->to(route('shop.show', $product) . '#reviews')->with('success', 'Thanks for your review!');
    }

    public function update(Request $request, $id)
    {
        $review = Review::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
        $review->update($request->validate(['rating' => 'required|integer|min:1|max:5', 'comment' => 'nullable|string|max:1000']));
        return redirect()->to(route('shop.show', $review->product_id) . '#reviews')->with('success', 'Review updated.');
    }

    public function destroy(Request $request, $id)
    {
        $review = Review::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
        $productId = $review->product_id;
        $review->delete();
        return redirect()->to(route('shop.show', $productId) . '#reviews')->with('success', 'Review deleted.');
    }
}
