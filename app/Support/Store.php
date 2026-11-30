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
        'CAD' => ['symbol' => 'CA$', 'name' => 'Canadian Dollar'],
        'AUD' => ['symbol' => 'A$',  'name' => 'Australian Dollar'],
        'GHS' => ['symbol' => 'GH₵', 'name' => 'Ghanaian Cedi'],
        'KES' => ['symbol' => 'KSh', 'name' => 'Kenyan Shilling'],
        'ZAR' => ['symbol' => 'R',   'name' => 'South African Rand'],
        'AED' => ['symbol' => 'AED ', 'name' => 'UAE Dirham'],
        'CNY' => ['symbol' => 'CN¥', 'name' => 'Chinese Yuan'],
        'INR' => ['symbol' => '₹',   'name' => 'Indian Rupee'],
        'MYR' => ['symbol' => 'RM',  'name' => 'Malaysian Ringgit'],
    ];

    /** Currencies Paystack can charge in (USD needs Paystack's approval on your account). */
    public const PAYSTACK_CURRENCIES = ['NGN', 'GHS', 'ZAR', 'KES', 'USD'];

    /** "shop" = prices shown in the shopper's chosen currency; "base" = admin, always the base currency. */
    private static string $context = 'shop';

    public static function get(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }

    public static function name(): string
    {
        return (string) self::get('store_name', config('app.name', 'Lola'));
    }

    // ---------------------------------------------------------------- currency

    /**
     * Base currency: the one product prices, delivery fees and reports are in.
     * (Stored under the original "currency" setting.)
     */
    public static function currency(): string
    {
        return strtoupper((string) self::get('currency', env('STORE_CURRENCY', 'NGN')));
    }

    public static function baseCurrency(): string
    {
        return self::currency();
    }

    public static function useBaseCurrency(): void
    {
        self::$context = 'base';
    }

    public static function useShopperCurrency(): void
    {
        self::$context = 'shop';
    }

    /**
     * Exchange rates as "1 unit of CODE = X base units" (e.g. USD => 1550 when the base is NGN).
     *
     * @return array<string, float>
     */
    public static function rates(): array
    {
        $raw = json_decode((string) self::get('currency_rates', '{}'), true);
        $rates = [];
        foreach (is_array($raw) ? $raw : [] as $code => $rate) {
            $code = strtoupper((string) $code);
            if (isset(self::CURRENCIES[$code]) && (float) $rate > 0) {
                $rates[$code] = (float) $rate;
            }
        }
        $rates[self::currency()] = 1.0;
        return $rates;
    }

    /** Extra % added to converted prices to cover exchange costs (0 = none). */
    public static function currencyMarkup(): float
    {
        return max(0, (float) self::get('currency_markup', 0));
    }

    /**
     * Base units per 1 unit of $code, after markup. Converted price = base / rate.
     */
    public static function rate(?string $code = null): float
    {
        $code = strtoupper($code ?? self::displayCurrency());
        if ($code === self::currency()) {
            return 1.0;
        }
        $rate = self::rates()[$code] ?? null;
        if (!$rate) {
            return 1.0;
        }
        return $rate / (1 + self::currencyMarkup() / 100);
    }

    /**
     * Currencies shoppers may choose: the base, plus any the admin switched on that have a rate.
     *
     * @return array<int, string>
     */
    public static function enabledCurrencies(): array
    {
        $enabled = json_decode((string) self::get('enabled_currencies', '[]'), true);
        $rates = self::rates();
        $list = [self::currency()];
        foreach (is_array($enabled) ? $enabled : [] as $code) {
            $code = strtoupper((string) $code);
            if (isset($rates[$code]) && !in_array($code, $list, true)) {
                $list[] = $code;
            }
        }
        return $list;
    }

    public static function isMultiCurrency(): bool
    {
        return count(self::enabledCurrencies()) > 1;
    }

    /** The currency prices are shown (and charged) in for the current request. */
    public static function displayCurrency(): string
    {
        if (self::$context === 'base') {
            return self::currency();
        }
        $chosen = null;
        try {
            $chosen = session('currency');
        } catch (\Throwable $e) {
            // no session (console)
        }
        $chosen = strtoupper((string) $chosen);
        return $chosen && in_array($chosen, self::enabledCurrencies(), true) ? $chosen : self::currency();
    }

    /** Convert an amount in the base currency into $to (default: the display currency). */
    public static function convert($baseAmount, ?string $to = null): float
    {
        $to = strtoupper($to ?? self::displayCurrency());
        if ($to === self::currency()) {
            return round((float) $baseAmount, 2);
        }
        return round((float) $baseAmount / self::rate($to), 2);
    }

    /** Convert an amount in $from back into the base currency (e.g. price filters). */
    public static function toBase($amount, ?string $from = null): float
    {
        $from = strtoupper($from ?? self::displayCurrency());
        return round((float) $amount * self::rate($from), 2);
    }

    public static function symbolFor(string $code): string
    {
        $code = strtoupper($code);
        if ($code === self::currency() && ($custom = self::get('currency_symbol'))) {
            return $custom;
        }
        return self::CURRENCIES[$code]['symbol'] ?? $code . ' ';
    }

    public static function symbol(): string
    {
        return self::symbolFor(self::displayCurrency());
    }

    /** Format an amount that is ALREADY in $code (no conversion). */
    public static function format($amount, ?string $code = null, bool $withSymbol = true): string
    {
        $formatted = number_format((float) $amount, 2);
        return $withSymbol ? self::symbolFor($code ?? self::currency()) . $formatted : $formatted;
    }

    /** Format a BASE-currency amount in the display currency (converting if the shopper chose another). */
    public static function money($amount, bool $withSymbol = true): string
    {
        $code = self::displayCurrency();
        return self::format(self::convert($amount, $code), $code, $withSymbol);
    }

    /**
     * Fetch today's rates for every supported currency against the base.
     * Returns the rates saved (1 CODE = X base), or throws if the rate service is unreachable.
     *
     * @return array<string, float>
     */
    public static function fetchLiveRates(): array
    {
        $base = self::currency();
        $res = (new \GuzzleHttp\Client(['timeout' => 15]))->get('https://open.er-api.com/v6/latest/' . $base);
        $data = json_decode((string) $res->getBody(), true);
        if (($data['result'] ?? '') !== 'success' || empty($data['rates'])) {
            throw new \RuntimeException('The exchange-rate service did not return rates.');
        }
        $rates = [];
        foreach (array_keys(self::CURRENCIES) as $code) {
            $perBase = (float) ($data['rates'][$code] ?? 0); // CODE per 1 base
            if ($code !== $base && $perBase > 0) {
                $rates[$code] = round(1 / $perBase, 6);
            }
        }
        return $rates;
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
    public static function paymentMethods(?string $currency = null): array
    {
        $currency = strtoupper($currency ?? self::displayCurrency());
        $methods = [];
        if (self::get('paystack_enabled', '0') === '1' && self::paystackSecret()
            && in_array($currency, self::PAYSTACK_CURRENCIES, true)) {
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
