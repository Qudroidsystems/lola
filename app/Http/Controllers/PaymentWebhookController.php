<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use App\Services\PaymentGateway;
use App\Support\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Server-to-server confirmations. These make sure an order is marked paid even
 * if the shopper closes the browser before returning to the site.
 */
class PaymentWebhookController extends Controller
{
    public function __construct(private OrderService $orders, private PaymentGateway $gateway)
    {
    }

    public function paystack(Request $request)
    {
        $payload = $request->getContent();
        if (!PaymentGateway::paystackSignatureValid($payload, $request->header('x-paystack-signature'))) {
            return response('Invalid signature', 401);
        }

        $event = json_decode($payload, true) ?: [];
        if (($event['event'] ?? '') !== 'charge.success') {
            return response('Ignored', 200);
        }

        $reference = $event['data']['reference'] ?? '';
        $payment = Payment::where('reference', $reference)->first();
        $order = $payment?->order ?? Order::find($event['data']['metadata']['order_id'] ?? 0);
        if (!$order) {
            Log::warning('Paystack webhook for unknown order', ['reference' => $reference]);
            return response('Unknown order', 200);
        }

        try {
            if ($result = $this->gateway->paystackVerify($reference, $order)) {
                $this->orders->markPaid($order, $result);
            }
        } catch (\Throwable $e) {
            Log::error('Paystack webhook error: ' . $e->getMessage());
            return response('Error', 500);
        }

        return response('OK', 200);
    }

    public function stripe(Request $request)
    {
        $secret = Store::stripeWebhookSecret();
        if (!$secret) {
            return response('Webhook secret not configured', 400);
        }

        try {
            $event = \Stripe\Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (\Throwable $e) {
            return response('Invalid signature', 400);
        }

        if (!in_array($event->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            return response('Ignored', 200);
        }

        $session = $event->data->object;
        $order = Order::find($session->metadata->order_id ?? $session->client_reference_id ?? 0);
        if (!$order) {
            return response('Unknown order', 200);
        }

        try {
            if ($result = $this->gateway->stripeVerify($session->id, $order)) {
                $this->orders->markPaid($order, $result);
            }
        } catch (\Throwable $e) {
            Log::error('Stripe webhook error: ' . $e->getMessage());
            return response('Error', 500);
        }

        return response('OK', 200);
    }
}
