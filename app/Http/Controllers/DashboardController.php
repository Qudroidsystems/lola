<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    public function index(Request $request)
    {
        [$from, $to, $label] = ReportService::range($request->query('range', '30d'), $request->query('from'), $request->query('to'));

        $summary = $this->reports->summary($from, $to);
        $series = $this->reports->series($from, $to);
        $categories = $this->reports->salesByCategory($from, $to);
        $topProducts = $this->reports->topProducts($from, $to, 6);
        $statusBreakdown = $this->reports->statusBreakdown($from, $to);
        $byMethod = $this->reports->byPaymentMethod($from, $to);
        $profit = $this->reports->profit($from, $to);

        $recentOrders = Order::with('user')->withCount('items')->latest()->take(8)->get();
        $lowStock = Product::lowStock()->orderBy('stock')->take(6)->get(['id', 'name', 'stock', 'stock_alert', 'thumbnail']);
        $newCustomers = User::customers()->latest()->take(6)->get();

        $attention = [
            'pending'       => Order::where('status', 'pending')->count(),
            'awaiting_pay'  => Order::whereIn('payment_status', ['unpaid', 'pending'])->whereNotIn('status', Order::RELEASED_STATUSES)->count(),
            'to_ship'       => Order::where('payment_status', 'paid')->where('status', 'processing')->count(),
            'low_stock'     => Product::lowStock()->count(),
            'out_of_stock'  => Product::where('stock', '<=', 0)->count(),
        ];

        $allTime = [
            'revenue'   => (float) Order::revenue()->sum('total'),
            'orders'    => Order::count(),
            'customers' => User::customers()->count(),
            'products'  => Product::count(),
        ];

        return view('dashboard', compact(
            'from', 'to', 'label', 'summary', 'series', 'categories', 'topProducts', 'statusBreakdown',
            'byMethod', 'profit', 'recentOrders', 'lowStock', 'newCustomers', 'attention', 'allTime'
        ));
    }

    /** JSON for switching the main chart range without reloading. */
    public function chart(Request $request)
    {
        [$from, $to, $label] = ReportService::range($request->query('range', '30d'), $request->query('from'), $request->query('to'));
        return response()->json(array_merge($this->reports->series($from, $to), ['label' => $label]));
    }
}
