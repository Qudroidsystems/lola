<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PaymentGateway;
use App\Support\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private OrderService $orders,
        private PaymentGateway $gateway,
    ) {
    }

    public function index()
    {
        $notices = $this->cart->reconcileStock();
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $user = auth()->user();
        $lines = $this->cart->lines();
        $totals = $this->cart->totals();
        $methods = Store::paymentMethods();
        $billing = $user->billingAddress;
        $lastOrder = $user->orders()->latest()->first();

        return view('frontend.checkout', compact('lines', 'totals', 'methods', 'user', 'billing', 'lastOrder', 'notices'));
    }

    public function process(Request $request)
    {
        $methods = Store::paymentMethods();

        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|max:255',
            'phone'          => 'required|string|max:50',
            'address'        => 'required|string|max:255',
            'city'           => 'required|string|max:120',
            'state'          => 'required|string|max:120',
            'country'        => 'nullable|string|max:120',
            'postal_code'    => 'nullable|string|max:30',
            'notes'          => 'nullable|string|max:1000',
            'payment_method' => 'required|in:' . implode(',', array_keys($methods) ?: ['none']),
            'save_address'   => 'sometimes|boolean',
            'currency'       => 'nullable|string|size:3',
        ], [
            'payment_method.in' => 'Please choose a payment method.',
        ]);

        // The shopper switched currency in another tab after this page loaded.
        if (!empty($data['currency']) && strtoupper($data['currency']) !== Store::displayCurrency()) {
            return redirect()->route('checkout')->withInput()
                ->with('warning', 'Prices are now shown in ' . Store::displayCurrency() . '. Please check your total and place the order again.');
        }

        try {
            $order = $this->orders->placeFromCart($request->user(), $data, $data['payment_method']);
        } catch (\RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        if ($request->boolean('save_address')) {
            $request->user()->billingAddress()->updateOrCreate([], [
                'street' => $data['address'],
                'city'   => $data['city'],
                'state'  => $data['state'],
                'zip'    => $data['postal_code'] ?? '',
                'phone'  => $data['phone'],
            ]);
        }

        return $this->startPayment($order);
    }

    /** Retry / continue payment for an unpaid order. */
    public function pay(Order $order)
    {
        abort_unless($order->user_id === auth()->id(), 404);
        if (!$order->canBePaid()) {
            return redirect()->route('account.orders.show', $order)->with('error', 'This order cannot be paid online.');
        }
        return $this->startPayment($order);
    }

    private function startPayment(Order $order)
    {
        try {
            return match ($order->payment_method) {
                'paystack' => redirect()->away($this->gateway->paystackInitialize($order)),
                'stripe'   => redirect()->away($this->gateway->stripeCheckout($order)),
                default    => redirect()->route('order.success', $order),
            };
        } catch (\Throwable $e) {
            Log::error('Payment start failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
            return redirect()->route('account.orders.show', $order)
                ->with('error', 'We saved your order but could not open the payment page. Please try "Pay now" again in a moment.');
        }
    }

    public function paystackCallback(Request $request)
    {
        $reference = (string) $request->query('reference', $request->query('trxref', ''));
        $payment = Payment::where('reference', $reference)->first();
        if (!$payment || !$payment->order) {
            return redirect()->route('home')->with('error', 'We could not find that payment.');
        }
        $order = $payment->order;

        try {
            $result = $this->gateway->paystackVerify($reference, $order);
        } catch (\Throwable $e) {
            Log::error('Paystack verify failed', ['ref' => $reference, 'error' => $e->getMessage()]);
            $result = null;
        }

        if ($result) {
            $this->orders->markPaid($order, $result);
            return redirect()->route('order.success', $order)->with('success', 'Payment received — thank you!');
        }

        $this->orders->markPaymentFailed($order, $reference, 'Paystack payment was not completed');
        return redirect()->route('account.orders.show', $order)->with('error', 'Your payment was not completed. You can try again below.');
    }

    public function stripeSuccess(Request $request)
    {
        $sessionId = (string) $request->query('session_id', '');
        $payment = Payment::where('reference', $sessionId)->first();
        if (!$payment || !$payment->order) {
            return redirect()->route('home')->with('error', 'We could not find that payment.');
        }
        $order = $payment->order;

        try {
            $result = $this->gateway->stripeVerify($sessionId, $order);
        } catch (\Throwable $e) {
            Log::error('Stripe verify failed', ['session' => $sessionId, 'error' => $e->getMessage()]);
            $result = null;
        }

        if ($result) {
            $this->orders->markPaid($order, $result);
            return redirect()->route('order.success', $order)->with('success', 'Payment received — thank you!');
        }

        return redirect()->route('account.orders.show', $order)
            ->with('error', 'We have not received confirmation of your card payment yet. If you were charged, it will update shortly.');
    }

    public function stripeCancel(Request $request)
    {
        $order = Order::find($request->query('order'));
        if ($order && auth()->id() === $order->user_id) {
            return redirect()->route('account.orders.show', $order)->with('error', 'Payment was cancelled. Your order is saved — you can pay any time.');
        }
        return redirect()->route('cart.index');
    }

    public function success(Order $order)
    {
        abort_unless($order->user_id === auth()->id(), 404);
        $order->load('items.product');

        $whatsappUrl = null;
        if (Store::whatsappNumber() && in_array($order->payment_method, ['cod', 'bank_transfer'], true)) {
            $lines = $order->items->map(fn ($i) => "• {$i->name} × {$i->quantity} = " . money($i->line_total))->implode("\n");
            $message = "Hello! I just placed order {$order->order_number}.\n\n{$lines}\n\nTotal: " . money($order->total)
                . "\nName: {$order->name}\nPhone: {$order->phone}\nDelivery: {$order->address}, {$order->city}, {$order->state}";
            $whatsappUrl = 'https://wa.me/' . Store::whatsappNumber() . '?text=' . rawurlencode($message);
        }

        return view('frontend.order-success', compact('order', 'whatsappUrl'));
    }
}
