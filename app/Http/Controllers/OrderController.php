<?php

namespace App\Http\Controllers;

use App\Exports\OrdersExport;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use App\Services\PaymentGateway;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    private function filtered(Request $request)
    {
        $q = Order::query()->with('user')->withCount('items');

        if ($request->filled('status') && $request->status !== 'all') {
            $q->where('status', $request->status);
        }
        if ($request->filled('payment_status') && $request->payment_status !== 'all') {
            $q->where('payment_status', $request->payment_status);
        }
        if ($request->filled('payment_method') && $request->payment_method !== 'all') {
            $q->where('payment_method', $request->payment_method);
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
                $w->where('order_number', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term));
            });
        }

        $sort = $request->query('sort', 'newest');
        match ($sort) {
            'oldest'  => $q->oldest(),
            'highest' => $q->orderByDesc('total'),
            'lowest'  => $q->orderBy('total'),
            default   => $q->latest(),
        };

        return $q;
    }

    public function index(Request $request)
    {
        $orders = $this->filtered($request)->paginate(20)->withQueryString();

        $counts = Order::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $stats = [
            'all'        => (int) $counts->sum(),
            'pending'    => (int) ($counts['pending'] ?? 0),
            'processing' => (int) ($counts['processing'] ?? 0),
            'shipped'    => (int) ($counts['shipped'] ?? 0),
            'delivered'  => (int) (($counts['delivered'] ?? 0) + ($counts['completed'] ?? 0)),
            'cancelled'  => (int) (($counts['cancelled'] ?? 0) + ($counts['failed'] ?? 0)),
            'unpaid'     => Order::whereIn('payment_status', ['unpaid', 'pending'])->whereNotIn('status', Order::RELEASED_STATUSES)->count(),
            'revenue'    => (float) Order::revenue()->sum('total'),
        ];

        return view('orders.index', compact('orders', 'stats'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product', 'payments', 'histories.user']);
        return view('orders.show', compact('order'));
    }

    public function invoice(Order $order)
    {
        $order->load(['items.product', 'user']);
        return view('orders.invoice', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(Order::STATUSES)),
            'note'   => 'nullable|string|max:255',
        ]);

        try {
            $order = $this->orders->changeStatus($order, $data['status'], $data['note'] ?? null, $request->user()->id);
        } catch (\RuntimeException $e) {
            return $this->reply($request, false, $e->getMessage(), $order);
        }

        return $this->reply($request, true, 'Order status changed to ' . $order->status_label . '.', $order);
    }

    /** Manually confirm an offline payment (bank transfer / pay on delivery), or mark refunded. */
    public function updatePayment(Request $request, Order $order)
    {
        $data = $request->validate([
            'payment_status' => 'required|in:paid,unpaid,refunded',
            'reference'      => 'nullable|string|max:100',
            'note'           => 'nullable|string|max:255',
        ]);

        if ($data['payment_status'] === 'paid') {
            try {
                $this->orders->markPaid($order, [
                    'method'         => $order->payment_method ?: 'bank_transfer',
                    'reference'      => $data['reference'] ?: ('MAN-' . $order->id . '-' . now()->format('His')),
                    'transaction_id' => $data['reference'] ?? null,
                    'channel'        => 'manual',
                    'raw'            => ['confirmed_by' => $request->user()->email, 'note' => $data['note'] ?? null],
                ]);
            } catch (\RuntimeException $e) {
                return $this->reply($request, false, $e->getMessage(), $order);
            }
            return $this->reply($request, true, 'Payment recorded and order moved to processing.', $order->fresh());
        }

        if ($data['payment_status'] === 'refunded') {
            $this->orders->changeStatus($order, 'refunded', $data['note'] ?? 'Refunded', $request->user()->id);
            Payment::where('order_id', $order->id)->where('status', 'success')->update(['status' => 'refunded']);
            return $this->reply($request, true, 'Order marked as refunded and stock returned.', $order->fresh());
        }

        $order->update(['payment_status' => 'unpaid', 'paid_at' => null]);
        $this->orders->history($order, $order->status, 'Payment marked as unpaid', $request->user()->id);
        return $this->reply($request, true, 'Order marked as unpaid.', $order->fresh());
    }

    /** Re-check an online payment with the gateway (e.g. when a webhook was missed). */
    public function verifyPayment(Request $request, Order $order, PaymentGateway $gateway)
    {
        $payment = $order->payments()->whereIn('payment_method', ['paystack', 'stripe'])->latest()->first();
        if (!$payment) {
            return $this->reply($request, false, 'There is no online payment attempt for this order.', $order);
        }

        try {
            $result = $payment->payment_method === 'paystack'
                ? $gateway->paystackVerify($payment->reference, $order)
                : $gateway->stripeVerify($payment->reference, $order);
        } catch (\Throwable $e) {
            return $this->reply($request, false, 'Could not reach the payment gateway: ' . $e->getMessage(), $order);
        }

        if (!$result) {
            return $this->reply($request, false, 'The gateway reports this payment as not completed.', $order);
        }

        $this->orders->markPaid($order, $result);
        return $this->reply($request, true, 'Payment confirmed by ' . ucfirst($payment->payment_method) . '.', $order->fresh());
    }

    public function export(Request $request)
    {
        $orders = $this->filtered($request)->with('items')->get();
        return Excel::download(new OrdersExport($orders), 'orders-' . now()->format('Y-m-d') . '.xlsx');
    }

    private function reply(Request $request, bool $ok, string $message, Order $order)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success'        => $ok,
                'message'        => $message,
                'status'         => $order->status,
                'status_label'   => $order->status_label,
                'status_color'   => $order->status_color,
                'payment_status' => $order->payment_status,
                'payment_label'  => $order->payment_status_label,
                'payment_color'  => $order->payment_status_color,
            ], $ok ? 200 : 422);
        }
        return back()->with($ok ? 'success' : 'error', $message);
    }
}
