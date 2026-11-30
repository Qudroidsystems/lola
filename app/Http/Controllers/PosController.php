<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;

/** In-store point of sale. Sales are recorded as paid orders (method "pos"). */
class PosController extends Controller
{
    public function index()
    {
        $products = Product::published()->where('stock', '>', 0)->with('categories:id')->orderBy('name')->get();
        $categories = Category::orderBy('name')->get(['id', 'name']);
        $today = Order::where('payment_method', 'pos')->whereDate('created_at', today());
        $todayStats = ['count' => (clone $today)->count(), 'total' => (float) (clone $today)->revenue()->sum('total')];
        $recent = Order::where('payment_method', 'pos')->latest()->take(5)->get();

        return view('pos.index', compact('products', 'categories', 'todayStats', 'recent'));
    }

    public function store(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'name'               => 'nullable|string|max:255',
            'phone'              => 'nullable|string|max:50',
            'email'              => 'nullable|email|max:255',
            'channel'            => 'required|in:cash,card,transfer',
            'discount'           => 'nullable|numeric|min:0',
        ]);

        try {
            $order = $orders->placePos($request->user(), $data['items'], $data, $data['channel'], (float) ($data['discount'] ?? 0));
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success'     => true,
            'message'     => 'Sale ' . $order->order_number . ' recorded — ' . money($order->total),
            'receipt_url' => route('orders.invoice', $order),
            'order_url'   => route('orders.show', $order),
        ]);
    }

    public function create() { return redirect()->route('pos.index'); }
    public function show($id) { return redirect()->route('orders.show', $id); }
    public function edit($id) { return redirect()->route('orders.show', $id); }
    public function update(Request $request, $id) { return redirect()->route('orders.show', $id); }
    public function destroy($id) { return redirect()->route('pos.index'); }
}
