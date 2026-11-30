<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Support\Store;
use GuzzleHttp\Client;
use Illuminate\Support\Str;

/**
 * Talks to Paystack and Stripe. Every confirmation is verified server-side
 * against the gateway (amount + currency), never trusted from the browser.
 */
class PaymentGateway
{
    private const PAYSTACK_API = 'https://api.paystack.co';

    /** Currencies Stripe charges without a minor unit. */
    private const ZERO_DECIMAL = ['BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

    public static function minorUnits(float $amount, string $currency): int
    {
        return in_array(strtoupper($currency), self::ZERO_DECIMAL, true)
            ? (int) round($amount)
            : (int) round($amount * 100);
    }

    private function http(): Client
    {
        return new Client(['timeout' => 30]);
    }

    // ------------------------------------------------------------------ Paystack

    /**
     * Start a Paystack payment. Returns the hosted payment page URL.
     */
    public function paystackInitialize(Order $order): string
    {
        $secret = Store::paystackSecret();
        if (!$secret) {
            throw new \RuntimeException('Paystack is not configured.');
        }

        $currency = $order->charge_currency;
        $reference = 'LLP-' . $order->id . '-' . strtoupper(Str::random(10));

        Payment::create([
            'order_id'       => $order->id,
            'user_id'        => $order->user_id,
            'payment_method' => 'paystack',
            'reference'      => $reference,
            'amount'         => $order->chargeAmount(),
            'base_amount'    => $order->total,
            'currency'       => $currency,
            'status'         => 'pending',
        ]);

        $res = json_decode((string) $this->http()->post(self::PAYSTACK_API . '/transaction/initialize', [
            'headers' => ['Authorization' => 'Bearer ' . $secret],
            'json'    => [
                'email'        => $order->customer_email,
                'amount'       => self::minorUnits($order->chargeAmount(), $currency),
                'currency'     => $currency,
                'reference'    => $reference,
                'callback_url' => route('payment.paystack.callback'),
                'metadata'     => [
                    'order_id'     => $order->id,
                    'order_number' => $order->order_number,
                    'custom_fields' => [[
                        'display_name' => 'Order', 'variable_name' => 'order_number', 'value' => $order->order_number,
                    ]],
                ],
            ],
        ])->getBody(), true);

        if (empty($res['status']) || empty($res['data']['authorization_url'])) {
            throw new \RuntimeException($res['message'] ?? 'Could not start Paystack payment.');
        }

        return $res['data']['authorization_url'];
    }

    /**
     * Verify a Paystack reference. Returns normalised payment data when the
     * charge succeeded for the full order amount, otherwise null.
     */
    public function paystackVerify(string $reference, Order $order): ?array
    {
        $res = json_decode((string) $this->http()->get(self::PAYSTACK_API . '/transaction/verify/' . rawurlencode($reference), [
            'headers' => ['Authorization' => 'Bearer ' . Store::paystackSecret()],
            'http_errors' => false,
        ])->getBody(), true);

        $data = $res['data'] ?? [];
        $currency = $order->charge_currency;
        $ok = ($res['status'] ?? false)
            && ($data['status'] ?? '') === 'success'
            && (int) ($data['amount'] ?? 0) >= self::minorUnits($order->chargeAmount(), $currency)
            && strtoupper($data['currency'] ?? '') === strtoupper($currency);

        if (!$ok) {
            return null;
        }

        return [
            'method'         => 'paystack',
            'reference'      => $reference,
            'transaction_id' => (string) ($data['id'] ?? ''),
            'amount'         => ((int) $data['amount']) / (in_array($currency, self::ZERO_DECIMAL, true) ? 1 : 100),
            'currency'       => $currency,
            'channel'        => $data['channel'] ?? null,
            'raw'            => array_intersect_key($data, array_flip(['id', 'status', 'reference', 'amount', 'currency', 'channel', 'paid_at', 'gateway_response'])),
        ];
    }

    public static function paystackSignatureValid(string $payload, ?string $signature): bool
    {
        $secret = Store::paystackSecret();
        return $secret && $signature && hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }

    // ------------------------------------------------------------------ Stripe

    private function stripe(): \Stripe\StripeClient
    {
        $secret = Store::stripeSecret();
        if (!$secret) {
            throw new \RuntimeException('Stripe is not configured.');
        }
        return new \Stripe\StripeClient($secret);
    }

    /**
     * Create a Stripe Checkout Session. Returns the hosted checkout URL.
     */
    public function stripeCheckout(Order $order): string
    {
        $currency = strtolower($order->charge_currency);
        $order->loadMissing('items');

        $session = $this->stripe()->checkout->sessions->create([
            'mode'                 => 'payment',
            'customer_email'       => $order->customer_email,
            'client_reference_id'  => (string) $order->id,
            'metadata'             => ['order_id' => $order->id, 'order_number' => $order->order_number],
            'payment_intent_data'  => ['metadata' => ['order_id' => $order->id, 'order_number' => $order->order_number]],
            'line_items'           => [[
                'quantity'   => 1,
                'price_data' => [
                    'currency'     => $currency,
                    'unit_amount'  => self::minorUnits($order->chargeAmount(), $currency),
                    'product_data' => [
                        'name'        => Store::name() . ' order ' . $order->order_number,
                        'description' => $order->items->map(fn ($i) => $i->quantity . ' × ' . $i->name)->take(10)->implode(', '),
                    ],
                ],
            ]],
            'success_url' => route('payment.stripe.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => route('payment.stripe.cancel') . '?order=' . $order->id,
        ]);

        Payment::create([
            'order_id'       => $order->id,
            'user_id'        => $order->user_id,
            'payment_method' => 'stripe',
            'reference'      => $session->id,
            'amount'         => $order->chargeAmount(),
            'base_amount'    => $order->total,
            'currency'       => strtoupper($currency),
            'status'         => 'pending',
        ]);

        return $session->url;
    }

    /**
     * Verify a Stripe Checkout Session; returns normalised data when fully paid.
     */
    public function stripeVerify(string $sessionId, Order $order): ?array
    {
        $session = $this->stripe()->checkout->sessions->retrieve($sessionId);
        $currency = strtoupper($order->charge_currency);

        $ok = $session->payment_status === 'paid'
            && (string) ($session->metadata['order_id'] ?? $session->client_reference_id) === (string) $order->id
            && (int) $session->amount_total >= self::minorUnits($order->chargeAmount(), $currency)
            && strtoupper($session->currency) === $currency;

        if (!$ok) {
            return null;
        }

        return [
            'method'         => 'stripe',
            'reference'      => $session->id,
            'transaction_id' => (string) $session->payment_intent,
            'amount'         => $order->chargeAmount(),
            'currency'       => $currency,
            'channel'        => 'card',
            'raw'            => ['id' => $session->id, 'payment_intent' => $session->payment_intent, 'amount_total' => $session->amount_total, 'currency' => $session->currency],
        ];
    }
}
