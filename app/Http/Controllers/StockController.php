<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Stock movement log + quick adjustments. */
class StockController extends Controller
{
    public function index(Request $request)
    {
        $q = Stock::with(['product:id,name,sku,thumbnail,stock', 'user:id,name'])->latest();
        if ($request->filled('product')) {
            $q->where('product_id', $request->product);
        }
        if ($request->filled('type')) {
            $q->where('type', $request->type);
        }
        $movements = $q->paginate(30)->withQueryString();
        $products = Product::orderBy('name')->get(['id', 'name', 'sku', 'stock']);
        return view('stocks.index', compact('movements', 'products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|not_in:0',
            'reason'     => 'required|string|max:255',
        ]);
        DB::transaction(function () use ($data, $request) {
            $p = Product::lockForUpdate()->findOrFail($data['product_id']);
            if ((int) $p->stock + (int) $data['quantity'] < 0) {
                abort(back()->with('error', "Can't remove more than the {$p->stock} in stock."));
            }
            $p->increment('stock', (int) $data['quantity']);
            Stock::create([
                'product_id' => $p->id, 'quantity' => (int) $data['quantity'],
                'type' => $data['quantity'] > 0 ? 'Addition' : 'Reduction', 'reason' => $data['reason'], 'user_id' => $request->user()->id,
            ]);
        });
        return back()->with('success', 'Stock adjusted.');
    }

    public function create() { return redirect()->route('stocks.index'); }
    public function show($id) { return redirect()->route('stocks.index'); }
    public function edit($id) { return redirect()->route('stocks.index'); }
    public function update(Request $request, $id) { return redirect()->route('stocks.index'); }
    public function destroy($id) { return redirect()->route('stocks.index'); }
}
