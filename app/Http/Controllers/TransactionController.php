<?php

namespace App\Http\Controllers;

use App\Exports\RowsExport;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/** Every payment attempt (online and manually confirmed). */
class TransactionController extends Controller
{
    private function filtered(Request $request)
    {
        $q = Payment::query()->with(['order', 'user']);

        if ($request->filled('status') && $request->status !== 'all') {
            $request->status === 'success'
                ? $q->whereIn('status', ['success', 'paid', 'Paid', 'Success'])
                : $q->where('status', $request->status);
        }
        if ($request->filled('method') && $request->query('method') !== 'all') {
            $q->where('payment_method', $request->query('method'));
        }
        if ($request->filled('start_date')) {
            $q->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $q->whereDate('created_at', '<=', $request->end_date);
        }
        if ($request->filled('q')) {
            $term = '%' . trim($request->q) . '%';
            $q->where(function ($w) use ($term) {
                $w->where('reference', 'like', $term)
                    ->orWhere('transaction_id', 'like', $term)
                    ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', $term)->orWhere('name', 'like', $term)->orWhere('email', 'like', $term));
            });
        }
        return $q->latest();
    }

    public function index(Request $request)
    {
        $payments = $this->filtered($request)->paginate(25)->withQueryString();

        $success = Payment::whereIn('status', ['success', 'paid', 'Paid', 'Success']);
        $stats = [
            'received'  => (float) (clone $success)->sum(\DB::raw('COALESCE(base_amount, amount)')),
            'count'     => (clone $success)->count(),
            'pending'   => Payment::where('status', 'pending')->count(),
            'failed'    => Payment::whereIn('status', ['failed', 'abandoned'])->count(),
            'refunded'  => (float) Payment::where('status', 'refunded')->sum(\DB::raw('COALESCE(base_amount, amount)')),
            'this_month'=> (float) (clone $success)->where('created_at', '>=', now()->startOfMonth())->sum(\DB::raw('COALESCE(base_amount, amount)')),
        ];
        $methods = Order::PAYMENT_METHODS;

        return view('transactions.index', compact('payments', 'stats', 'methods'));
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Payment $p) => [
            $p->created_at?->format('Y-m-d H:i'),
            $p->reference,
            $p->transaction_id,
            $p->order->order_number ?? $p->order_id,
            $p->order->customer_name ?? '',
            $p->method_label,
            $p->channel,
            (float) $p->amount,
            $p->currency,
            (float) ($p->base_amount ?? $p->amount),
            $p->status,
            $p->paid_at?->format('Y-m-d H:i'),
        ])->all();

        return Excel::download(new RowsExport(
            ['Date', 'Reference', 'Gateway ID', 'Order', 'Customer', 'Method', 'Channel', 'Amount', 'Currency', 'Amount (' . \App\Support\Store::currency() . ')', 'Status', 'Paid at'],
            $rows
        ), 'transactions-' . now()->format('Y-m-d') . '.xlsx');
    }
}
