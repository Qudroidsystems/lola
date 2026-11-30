<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function index()
    {
        $notices = $this->cart->reconcileStock();
        $lines = $this->cart->lines();
        $totals = $this->cart->totals();

        return view('frontend.cart', compact('lines', 'totals', 'notices'));
    }

    /** JSON snapshot used by the header mini-cart. */
    public function summary()
    {
        return response()->json($this->payload());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'quantity'   => 'sometimes|integer|min:1|max:999',
        ]);

        $product = Product::findOrFail($data['product_id']);

        try {
            $this->cart->add($product, (int) ($data['quantity'] ?? 1));
        } catch (\RuntimeException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout');
        }

        return $this->respond($request, true, "{$product->name} added to your cart.");
    }

    public function update(Request $request, int $product)
    {
        $data = $request->validate(['quantity' => 'required|integer|min:0|max:999']);

        try {
            $this->cart->update($product, (int) $data['quantity']);
        } catch (\RuntimeException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        return $this->respond($request, true, 'Cart updated.');
    }

    public function destroy(Request $request, int $product)
    {
        $this->cart->remove($product);
        return $this->respond($request, true, 'Item removed from your cart.');
    }

    public function clear(Request $request)
    {
        $this->cart->clear();
        return $this->respond($request, true, 'Your cart is now empty.');
    }

    private function payload(): array
    {
        $this->cart->forget();
        $totals = $this->cart->totals();
        return [
            'cart_count' => $this->cart->count(),
            'subtotal'   => $totals['subtotal'],
            'shipping'   => $totals['shipping'],
            'tax'        => $totals['tax'],
            'total'      => $totals['total'],
            'formatted'  => [
                'subtotal' => money($totals['subtotal']),
                'shipping' => $totals['shipping'] > 0 ? money($totals['shipping']) : 'Free',
                'tax'      => money($totals['tax']),
                'total'    => money($totals['total']),
            ],
            'items' => $this->cart->lines()->map(fn ($l) => [
                'product_id' => $l->product_id,
                'name'       => $l->product->name,
                'quantity'   => $l->quantity,
                'price'      => money($l->price),
                'line_total' => money($l->line_total),
                'image'      => $l->product->image_url,
                'url'        => route('shop.show', $l->product_id),
            ])->values(),
        ];
    }

    private function respond(Request $request, bool $ok, string $message, int $status = 200)
    {
        if ($request->expectsJson()) {
            return response()->json(array_merge(['success' => $ok, 'message' => $message], $this->payload()), $ok ? 200 : $status);
        }
        return back()->with($ok ? 'success' : 'error', $message);
    }
}
