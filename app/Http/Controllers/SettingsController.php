<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Store;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    private const TEXT_KEYS = [
        'store_name', 'store_email', 'store_phone', 'store_address', 'currency', 'currency_symbol',
        'shipping_fee', 'free_shipping_threshold', 'tax_rate', 'whatsapp_number',
        'bank_name', 'bank_account_name', 'bank_account_number', 'bank_instructions',
        'paystack_public_key', 'stripe_public_key', 'google_client_id',
    ];

    private const BOOL_KEYS = ['paystack_enabled', 'stripe_enabled', 'bank_transfer_enabled', 'cod_enabled', 'google_login_enabled'];

    public function index()
    {
        $s = [];
        foreach (array_merge(self::TEXT_KEYS, self::BOOL_KEYS) as $k) {
            $s[$k] = Setting::get($k);
        }
        $s['store_name'] ??= Store::name();
        $s['currency'] ??= Store::currency();
        $secretsSet = [];
        foreach (Setting::SECRET_KEYS as $k) {
            $secretsSet[$k] = (bool) Setting::get($k);
        }
        $env = [
            'paystack' => (bool) env('PAYSTACK_SECRET_KEY'),
            'stripe'   => (bool) env('STRIPE_SECRET'),
            'google'   => (bool) env('GOOGLE_CLIENT_SECRET'),
        ];
        $currencies = Store::CURRENCIES;
        $paystackCurrencies = Store::PAYSTACK_CURRENCIES;
        $webhooks = [
            'paystack'        => route('webhooks.paystack'),
            'stripe'          => route('webhooks.stripe'),
            'google_callback' => route('auth.google.callback'),
        ];

        return view('settings.index', compact('s', 'secretsSet', 'env', 'currencies', 'paystackCurrencies', 'webhooks'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'store_name'              => 'required|string|max:120',
            'store_email'             => 'nullable|email|max:190',
            'store_phone'             => 'nullable|string|max:50',
            'store_address'           => 'nullable|string|max:255',
            'currency'                => 'required|in:' . implode(',', array_keys(Store::CURRENCIES)),
            'currency_symbol'         => 'nullable|string|max:8',
            'shipping_fee'            => 'nullable|numeric|min:0',
            'free_shipping_threshold' => 'nullable|numeric|min:0',
            'tax_rate'                => 'nullable|numeric|min:0|max:100',
            'whatsapp_number'         => 'nullable|string|max:30',
            'bank_name'               => 'nullable|string|max:120',
            'bank_account_name'       => 'nullable|string|max:120',
            'bank_account_number'     => 'nullable|string|max:40',
            'bank_instructions'       => 'nullable|string|max:500',
            'paystack_public_key'     => 'nullable|string|max:190',
            'paystack_secret_key'     => 'nullable|string|max:190',
            'stripe_public_key'       => 'nullable|string|max:190',
            'stripe_secret_key'       => 'nullable|string|max:190',
            'stripe_webhook_secret'   => 'nullable|string|max:190',
            'google_client_id'        => 'nullable|string|max:255',
            'google_client_secret'    => 'nullable|string|max:255',
        ]);

        foreach (self::TEXT_KEYS as $k) {
            Setting::put($k, $data[$k] ?? null);
        }
        foreach (self::BOOL_KEYS as $k) {
            Setting::put($k, $request->boolean($k) ? '1' : '0');
        }
        // Secrets: blank means "keep what is saved"; tick the clear box to remove.
        foreach (Setting::SECRET_KEYS as $k) {
            if ($request->boolean('clear_' . $k)) {
                Setting::put($k, null);
            } elseif (!empty($data[$k])) {
                Setting::put($k, $data[$k]);
            }
        }

        if ($request->boolean('paystack_enabled') && !in_array($data['currency'], Store::PAYSTACK_CURRENCIES, true)) {
            return back()->with('warning', 'Settings saved, but Paystack does not support ' . $data['currency'] . ' — it will be hidden at checkout.');
        }

        return back()->with('success', 'Store settings saved.');
    }
}
