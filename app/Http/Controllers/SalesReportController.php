<?php

namespace App\Http\Controllers;

use App\Exports\RowsExport;
use App\Models\OrderItem;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class SalesReportController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    public function index(Request $request)
    {
        $preset = $request->query('range', '30d');
        [$from, $to, $label] = ReportService::range($preset, $request->query('from'), $request->query('to'));

        $summary = $this->reports->summary($from, $to);
        $series = $this->reports->series($from, $to);
        $categories = $this->reports->salesByCategory($from, $to);
        $byMethod = $this->reports->byPaymentMethod($from, $to);
        $topProducts = $this->reports->topProducts($from, $to, 10);
        $profit = $this->reports->profit($from, $to);

        $sales = OrderItem::query()
            ->with(['order', 'product:id,name,thumbnail'])
            ->whereIn('order_id', $this->reports->revenueQuery($from, $to)->select('id'))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('sales.index', compact('preset', 'from', 'to', 'label', 'summary', 'series', 'categories', 'byMethod', 'topProducts', 'profit', 'sales'));
    }

    public function export(Request $request)
    {
        [$from, $to] = ReportService::range($request->query('range', '30d'), $request->query('from'), $request->query('to'));

        $rows = OrderItem::query()
            ->with('order')
            ->whereIn('order_id', $this->reports->revenueQuery($from, $to)->select('id'))
            ->orderBy('id')
            ->get()
            ->map(fn (OrderItem $i) => [
                optional($i->order->paid_at ?? $i->order->created_at)->format('Y-m-d H:i'),
                $i->order->order_number,
                $i->order->customer_name,
                $i->name,
                $i->sku,
                (int) $i->quantity,
                (float) $i->price,
                $i->line_total,
                $i->cost_price !== null ? round($i->line_total - $i->cost_price * $i->quantity, 2) : '',
                $i->order->payment_method_label,
            ])->all();

        return Excel::download(new RowsExport(
            ['Date', 'Order', 'Customer', 'Product', 'SKU', 'Qty', 'Unit price', 'Line total', 'Gross profit', 'Payment method'],
            $rows
        ), 'sales-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.xlsx');
    }
}
