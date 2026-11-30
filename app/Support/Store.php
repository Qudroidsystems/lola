<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Central place for store-wide configuration. Admin settings (settings table)
 * win over .env values, which win over the built-in defaults.
 */
class Store
{
    public const CURRENCIES = [
        'NGN' => ['symbol' => '₦',   'name' => 'Nigerian Naira'],
        'USD' => ['symbol' => '$',   'name' => 'US Dollar'],
        'GBP' => ['symbol' => '£',   'name' => 'British Pound'],
        'EUR' => ['symbol' => '€',   'name' => 'Euro'],
        'GHS' => ['symbol' => 'GH₵', 'name' => 'Ghanaian Cedi'],
        'KES' => ['symbol' => 'KSh', 'name' => 'Kenyan Shilling'],
        'ZAR' => ['symbol' => 'R',   'name' => 'South African Rand'],
        'MYR' => ['symbol' => 'RM',  'name' => 'Malaysian Ringgit'],
    ];

    /** Currencies Paystack can charge in. */
    public const PAYSTACK_CURRENCIES = ['NGN', 'GHS', 'ZAR', 'KES', 'USD'];

    public static function get(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }

    public static function name(): string
    {
        return (string) self::get('store_name', config('app.name', 'Lola'));
    }

    public static function currency(): string
    {
        return strtoupper((string) self::get('currency', env('STORE_CURRENCY', 'NGN')));
    }

    public static function symbol(): string
    {
        $custom = self::get('currency_symbol');
        if ($custom) {
            return $custom;
        }
        return self::CURRENCIES[self::currency()]['symbol'] ?? self::currency() . ' ';
    }

    public static function money($amount, bool $withSymbol = true): string
    {
        $formatted = number_format((float) $amount, 2);
        return $withSymbol ? self::symbol() . $formatted : $formatted;
    }

    public static function shippingFee(): float
    {
        return (float) self::get('shipping_fee', 0);
    }

    public static function freeShippingThreshold(): float
    {
        return (float) self::get('free_shipping_threshold', 0);
    }

    public static function taxRate(): float
    {
        return (float) self::get('tax_rate', 0);
    }

    public static function shippingFor(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0;
        }
        $threshold = self::freeShippingThreshold();
        if ($threshold > 0 && $subtotal >= $threshold) {
            return 0;
        }
        return self::shippingFee();
    }

    // ---------- payment gateways ----------

    public static function paystackPublic(): ?string
    {
        return self::get('paystack_public_key', env('PAYSTACK_PUBLIC_KEY'));
    }

    public static function paystackSecret(): ?string
    {
        return self::get('paystack_secret_key', env('PAYSTACK_SECRET_KEY'));
    }

    public static function stripePublic(): ?string
    {
        return self::get('stripe_public_key', env('STRIPE_KEY'));
    }

    public static function stripeSecret(): ?string
    {
        return self::get('stripe_secret_key', env('STRIPE_SECRET'));
    }

    public static function stripeWebhookSecret(): ?string
    {
        return self::get('stripe_webhook_secret', env('STRIPE_WEBHOOK_SECRET'));
    }

    public static function googleClientId(): ?string
    {
        return self::get('google_client_id', env('GOOGLE_CLIENT_ID'));
    }

    public static function googleClientSecret(): ?string
    {
        return self::get('google_client_secret', env('GOOGLE_CLIENT_SECRET'));
    }

    public static function googleEnabled(): bool
    {
        return (bool) (self::googleClientId() && self::googleClientSecret())
            && self::get('google_login_enabled', '1') === '1';
    }

    /**
     * Payment methods the shopper can pick at checkout, keyed by code.
     */
    public static function paymentMethods(): array
    {
        $methods = [];
        if (self::get('paystack_enabled', '0') === '1' && self::paystackSecret()
            && in_array(self::currency(), self::PAYSTACK_CURRENCIES, true)) {
            $methods['paystack'] = ['label' => 'Pay with Paystack', 'hint' => 'Card, bank transfer or USSD'];
        }
        if (self::get('stripe_enabled', '0') === '1' && self::stripeSecret()) {
            $methods['stripe'] = ['label' => 'Pay with card (Stripe)', 'hint' => 'Visa, Mastercard, Amex'];
        }
        if (self::get('bank_transfer_enabled', '0') === '1') {
            $methods['bank_transfer'] = ['label' => 'Direct bank transfer', 'hint' => 'Pay into our account; we confirm manually'];
        }
        if (self::get('cod_enabled', '1') === '1') {
            $methods['cod'] = ['label' => 'Pay on delivery / WhatsApp', 'hint' => 'Confirm your order with us on WhatsApp'];
        }
        return $methods;
    }

    public static function whatsappNumber(): ?string
    {
        $n = preg_replace('/\D+/', '', (string) self::get('whatsapp_number', ''));
        return $n ?: null;
    }

    public static function logoUrl(): string
    {
        $logo = self::get('store_logo');
        return $logo ? asset($logo) : asset('ruby/ruby/assets/img/lola logo.jpg');
    }
}
