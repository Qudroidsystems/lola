<?php

namespace App\Http\Controllers;

use App\Models\WishlistItem;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index()
    {
        $wishlistItems = auth()->user()->wishlistItems()->with('product')->latest()->get()->filter(fn ($i) => $i->product);
        return view('frontend.wishlist', compact('wishlistItems'));
    }

    /** Toggle: adds the product, or removes it if it is already saved. */
    public function store(Request $request)
    {
        $data = $request->validate(['product_id' => 'required|exists:products,id']);
        $existing = auth()->user()->wishlistItems()->where('product_id', $data['product_id'])->first();

        if ($existing && $request->boolean('toggle')) {
            $existing->delete();
            $saved = false;
            $message = 'Removed from your wishlist.';
        } else {
            auth()->user()->wishlistItems()->firstOrCreate(['product_id' => $data['product_id']]);
            $saved = true;
            $message = 'Saved to your wishlist.';
        }

        $count = auth()->user()->wishlistItems()->count();
        return $request->expectsJson()
            ? response()->json(['success' => true, 'saved' => $saved, 'message' => $message, 'count' => $count])
            : back()->with('success', $message);
    }

    public function destroy(Request $request, string $id)
    {
        $item = WishlistItem::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        $item->delete();
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => 'Removed from your wishlist.'])
            : back()->with('success', 'Removed from your wishlist.');
    }

    public function clearAll()
    {
        auth()->user()->wishlistItems()->delete();
        return redirect()->route('wishlist.index')->with('success', 'Your wishlist has been cleared.');
    }
}
