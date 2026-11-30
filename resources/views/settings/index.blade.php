@extends('layouts.master')
@section('title', 'Store settings')

@php
    $secretField = function ($name, $label, $placeholder = '') use ($secretsSet) {
        $set = $secretsSet[$name] ?? false;
        return '<label class="form-label fw-semibold">' . e($label) . '</label>'
            . '<input type="password" name="' . $name . '" class="form-control" autocomplete="new-password" placeholder="' . ($set ? '•••••••• saved — leave blank to keep' : e($placeholder)) . '">'
            . ($set ? '<div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="clear_' . $name . '" value="1" id="clear_' . $name . '"><label class="form-check-label small text-muted" for="clear_' . $name . '">Remove saved value</label></div>' : '');
    };
    $switch = function ($name, $label, $checked, $hint = '') {
        return '<div class="form-check form-switch form-switch-lg mb-0"><input type="hidden" name="' . $name . '" value="0"><input class="form-check-input" type="checkbox" role="switch" name="' . $name . '" value="1" id="' . $name . '" ' . ($checked ? 'checked' : '') . '><label class="form-check-label fw-semibold" for="' . $name . '">' . e($label) . '</label>' . ($hint ? '<div class="small text-muted">' . e($hint) . '</div>' : '') . '</div>';
    };
@endphp

@section('content')
@include('layouts.partials.hero', [
    'title' => 'Store settings',
    'subtitle' => 'Currency, shipping, payment gateways and Google sign-in. Secret keys are stored encrypted.',
    'icon' => 'ri-settings-4-line',
])

<form method="POST" action="{{ route('settings.update') }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-xl-6">
            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-store-2-line"></i> Store details</h5></div>
                <div class="cb-card-body row g-3">
                    <div class="col-12"><label class="form-label fw-semibold">Store name</label><input name="store_name" class="form-control" value="{{ old('store_name', $s['store_name']) }}" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Contact email</label><input type="email" name="store_email" class="form-control" value="{{ old('store_email', $s['store_email']) }}"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Contact phone</label><input name="store_phone" class="form-control" value="{{ old('store_phone', $s['store_phone']) }}"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Address</label><input name="store_address" class="form-control" value="{{ old('store_address', $s['store_address']) }}"></div>
                    <div class="col-12"><label class="form-label fw-semibold">WhatsApp number</label><input name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number', $s['whatsapp_number']) }}" placeholder="e.g. 2348012345678 (country code, no +)"><div class="form-text">Used for the "Confirm on WhatsApp" button after pay-on-delivery / bank-transfer orders.</div></div>
                </div>
            </div>

            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-money-dollar-circle-line"></i> Currency, shipping &amp; tax</h5></div>
                <div class="cb-card-body row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Base currency</label>
                        <select name="currency" class="form-select" id="baseCurrency" data-current="{{ $s['currency'] }}">
                            @foreach($currencies as $code => $c)
                                <option value="{{ $code }}" @selected(old('currency', $s['currency']) === $code)>{{ $code }} — {{ $c['name'] }} ({{ trim($c['symbol']) }}){{ in_array($code, $paystackCurrencies) ? '' : ' · not on Paystack' }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">The currency you enter product prices, delivery fees and reports in. Changing it does <b>not</b> convert prices you've already entered.</div>
                    </div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Symbol override</label><input name="currency_symbol" class="form-control" maxlength="8" value="{{ old('currency_symbol', $s['currency_symbol']) }}" placeholder="auto"></div>

                    <div class="col-12">
                        <div class="border rounded-3 p-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="fw-semibold">Other currencies shoppers can pay in</div>
                                    <div class="small text-muted">Tick a currency and enter its rate. Shoppers then get a currency switcher in the shop header, see converted prices, and are charged in the currency they chose. Leave all unticked to sell in {{ $s['currency'] }} only.</div>
                                </div>
                                <button type="submit" form="ratesForm" class="btn btn-sm btn-outline-primary text-nowrap"><i class="ri-refresh-line"></i> Fill in today's rates</button>
                            </div>
                            @if($ratesUpdatedAt)<div class="small text-muted mb-2">Rates last fetched {{ \Illuminate\Support\Carbon::parse($ratesUpdatedAt)->diffForHumans() }}.</div>@endif
                            <div class="row g-2">
                                @foreach($currencies as $code => $c)
                                    @continue($code === $s['currency'])
                                    <div class="col-md-6 col-xl-4">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text" style="min-width:92px">
                                                <input class="form-check-input mt-0 me-2" type="checkbox" name="enabled_currencies[]" value="{{ $code }}" id="cur_{{ $code }}" @checked(in_array($code, old('enabled_currencies', $enabledCurrencies)))>
                                                <label for="cur_{{ $code }}" class="mb-0">1 {{ $code }} =</label>
                                            </span>
                                            <input type="number" step="any" min="0" name="currency_rates[{{ $code }}]" class="form-control" value="{{ old('currency_rates.' . $code, $rates[$code] ?? '') }}" placeholder="rate">
                                            <span class="input-group-text">{{ $s['currency'] }}</span>
                                        </div>
                                        @unless(in_array($code, $paystackCurrencies))<div class="small text-muted ms-1">Card (Stripe) only — Paystack can't charge {{ $code }}</div>@endunless
                                    </div>
                                @endforeach
                            </div>
                            <div class="row g-2 mt-2 align-items-center">
                                <div class="col-md-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Add to converted prices</span>
                                        <input type="number" step="0.01" min="0" max="50" name="currency_markup" class="form-control" value="{{ old('currency_markup', $s['currency_markup'] ?? 0) }}">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                                <div class="col-md-8 small text-muted">Optional buffer for exchange-rate movements and conversion fees. 0 = convert at the exact rate. Orders always keep the rate they were placed at.</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Flat shipping fee</label><input type="number" step="0.01" min="0" name="shipping_fee" class="form-control" value="{{ old('shipping_fee', $s['shipping_fee'] ?? 0) }}"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Free shipping from</label><input type="number" step="0.01" min="0" name="free_shipping_threshold" class="form-control" value="{{ old('free_shipping_threshold', $s['free_shipping_threshold'] ?? 0) }}"><div class="form-text">0 = never free</div></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Tax / VAT %</label><input type="number" step="0.01" min="0" max="100" name="tax_rate" class="form-control" value="{{ old('tax_rate', $s['tax_rate'] ?? 0) }}"></div>
                </div>
            </div>

            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-google-line"></i> Google sign-in</h5></div>
                <div class="cb-card-body row g-3">
                    <div class="col-12">{!! $switch('google_login_enabled', 'Show "Continue with Google" on login & sign-up', ($s['google_login_enabled'] ?? '1') === '1') !!}</div>
                    <div class="col-12"><label class="form-label fw-semibold">Client ID</label><input name="google_client_id" class="form-control" value="{{ old('google_client_id', $s['google_client_id']) }}" placeholder="xxxx.apps.googleusercontent.com"></div>
                    <div class="col-12">{!! $secretField('google_client_secret', 'Client secret', 'GOCSPX-…') !!}@if($env['google'])<div class="small text-muted mt-1">A secret is also set in .env and is used when this is blank.</div>@endif</div>
                    <div class="col-12"><div class="cb-banner info mb-0"><i class="ri-information-line"></i><div>In Google Cloud Console → Credentials → OAuth client (Web), add this <b>Authorised redirect URI</b>:<br><code class="user-select-all">{{ $webhooks['google_callback'] }}</code></div></div></div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-secure-payment-line"></i> Paystack</h5></div>
                <div class="cb-card-body row g-3">
                    <div class="col-12">{!! $switch('paystack_enabled', 'Accept payments with Paystack', ($s['paystack_enabled'] ?? '0') === '1', 'Cards, bank transfer, USSD. Supports ' . implode(', ', $paystackCurrencies) . '.') !!}</div>
                    <div class="col-12"><label class="form-label fw-semibold">Public key</label><input name="paystack_public_key" class="form-control" value="{{ old('paystack_public_key', $s['paystack_public_key']) }}" placeholder="pk_live_… or pk_test_…"></div>
                    <div class="col-12">{!! $secretField('paystack_secret_key', 'Secret key', 'sk_live_… or sk_test_…') !!}@if($env['paystack'])<div class="small text-muted mt-1">PAYSTACK_SECRET_KEY in .env is used when this is blank.</div>@endif</div>
                    <div class="col-12"><div class="cb-banner info mb-0"><i class="ri-webhook-line"></i><div>Paystack Dashboard → Settings → API Keys &amp; Webhooks → <b>Webhook URL</b>:<br><code class="user-select-all">{{ $webhooks['paystack'] }}</code></div></div></div>
                </div>
            </div>

            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-bank-card-2-line"></i> Stripe</h5></div>
                <div class="cb-card-body row g-3">
                    <div class="col-12">{!! $switch('stripe_enabled', 'Accept card payments with Stripe Checkout', ($s['stripe_enabled'] ?? '0') === '1') !!}</div>
                    <div class="col-12"><label class="form-label fw-semibold">Publishable key</label><input name="stripe_public_key" class="form-control" value="{{ old('stripe_public_key', $s['stripe_public_key']) }}" placeholder="pk_live_…"></div>
                    <div class="col-md-6">{!! $secretField('stripe_secret_key', 'Secret key', 'sk_live_…') !!}</div>
                    <div class="col-md-6">{!! $secretField('stripe_webhook_secret', 'Webhook signing secret', 'whsec_…') !!}</div>
                    @if($env['stripe'])<div class="col-12 small text-muted">STRIPE_SECRET in .env is used when the secret key is blank.</div>@endif
                    <div class="col-12"><div class="cb-banner info mb-0"><i class="ri-webhook-line"></i><div>Stripe → Developers → Webhooks → add endpoint for <b>checkout.session.completed</b>:<br><code class="user-select-all">{{ $webhooks['stripe'] }}</code></div></div></div>
                </div>
            </div>

            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-hand-coin-line"></i> Offline payments</h5></div>
                <div class="cb-card-body row g-3">
                    <div class="col-12">{!! $switch('cod_enabled', 'Pay on delivery / confirm on WhatsApp', ($s['cod_enabled'] ?? '1') === '1') !!}</div>
                    <div class="col-12">{!! $switch('bank_transfer_enabled', 'Direct bank transfer', ($s['bank_transfer_enabled'] ?? '0') === '1', 'You confirm the payment from the order page with "Mark as paid".') !!}</div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Bank</label><input name="bank_name" class="form-control" value="{{ old('bank_name', $s['bank_name']) }}"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Account name</label><input name="bank_account_name" class="form-control" value="{{ old('bank_account_name', $s['bank_account_name']) }}"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Account number</label><input name="bank_account_number" class="form-control" value="{{ old('bank_account_number', $s['bank_account_number']) }}"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Instructions shown to the customer</label><textarea name="bank_instructions" rows="2" class="form-control" placeholder="Use your order number as the transfer reference.">{{ old('bank_instructions', $s['bank_instructions']) }}</textarea></div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mb-4">
        <button class="btn btn-primary btn-lg px-4"><i class="ri-save-3-line me-1"></i> Save settings</button>
    </div>
</form>
<form id="ratesForm" method="POST" action="{{ route('settings.rates.refresh') }}" class="d-none">@csrf</form>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var sel = document.getElementById('baseCurrency');
    if (!sel) return;
    sel.closest('form').addEventListener('submit', function (e) {
        if (sel.value !== sel.dataset.current && !confirm('Change the base currency from ' + sel.dataset.current + ' to ' + sel.value + '?\n\nProduct prices and delivery fees will NOT be converted — a price of 50,000 stays 50,000. Exchange rates will be cleared.')) {
            e.preventDefault();
        }
    });
});
</script>
@endsection
