@extends('frontend.master')
@section('title', 'Checkout')

@php
    $prefill = fn ($field, $fallback = null) => old($field, $fallback);
    $defaultMethod = old('payment_method', array_key_first($methods));
@endphp

@section('content')
<section class="page-hero">
    <div class="container">
        <div class="steps mb-2"><span>Bag</span><i class="ri-arrow-right-s-line"></i><b>Details &amp; payment</b><i class="ri-arrow-right-s-line"></i><span>Confirmation</span></div>
        <h1>Checkout</h1>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        @foreach($notices as $n)<div class="alert alert-warning rounded-4"><i class="ri-information-line"></i> {{ $n }}</div>@endforeach
        @if($errors->any())
            <div class="alert alert-danger rounded-4"><b>Please check your details:</b><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ route('checkout.process') }}" data-once novalidate>
            @csrf<input type="hidden" name="currency" value="{{ \App\Support\Store::displayCurrency() }}">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card-soft mb-4">
                        <h4 class="font-serif mb-3">Contact</h4>
                        <div class="row g-3">
                            <div class="col-12"><label class="form-label" for="name">Full name</label><input id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ $prefill('name', $lastOrder->name ?? $user->name) }}" required autocomplete="name"></div>
                            <div class="col-md-7"><label class="form-label" for="email">Email</label><input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ $prefill('email', $user->email) }}" required autocomplete="email"></div>
                            <div class="col-md-5"><label class="form-label" for="phone">Phone</label><input id="phone" type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ $prefill('phone', $billing->phone ?? $lastOrder->phone ?? $user->phone) }}" required autocomplete="tel"></div>
                        </div>
                    </div>

                    <div class="card-soft mb-4">
                        <h4 class="font-serif mb-3">Delivery address</h4>
                        <div class="row g-3">
                            <div class="col-12"><label class="form-label" for="address">Street address</label><input id="address" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ $prefill('address', $billing->street ?? $lastOrder->address ?? '') }}" required autocomplete="street-address"></div>
                            <div class="col-md-5"><label class="form-label" for="city">City</label><input id="city" name="city" class="form-control @error('city') is-invalid @enderror" value="{{ $prefill('city', $billing->city ?? $lastOrder->city ?? '') }}" required autocomplete="address-level2"></div>
                            <div class="col-md-4"><label class="form-label" for="state">State</label><input id="state" name="state" class="form-control @error('state') is-invalid @enderror" value="{{ $prefill('state', $billing->state ?? $lastOrder->state ?? '') }}" required autocomplete="address-level1"></div>
                            <div class="col-md-3"><label class="form-label" for="postal_code">Postcode</label><input id="postal_code" name="postal_code" class="form-control" value="{{ $prefill('postal_code', $billing->zip ?? $lastOrder->postal_code ?? '') }}" autocomplete="postal-code"></div>
                            <div class="col-12"><label class="form-label" for="country">Country</label><input id="country" name="country" class="form-control" value="{{ $prefill('country', $lastOrder->country ?? 'Nigeria') }}" autocomplete="country-name"></div>
                            <div class="col-12"><label class="form-label" for="notes">Order note <span class="text-muted fw-normal">(optional)</span></label><textarea id="notes" name="notes" rows="2" class="form-control" placeholder="Gift message, delivery instructions…">{{ old('notes') }}</textarea></div>
                            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="save_address" value="1" id="save_address" checked><label class="form-check-label" for="save_address">Save this address for next time</label></div></div>
                        </div>
                    </div>

                    <div class="card-soft">
                        <h4 class="font-serif mb-3">Payment</h4>
                        @forelse($methods as $code => $m)
                            <label class="pay-option {{ $defaultMethod === $code ? 'selected' : '' }}">
                                <input class="form-check-input" type="radio" name="payment_method" value="{{ $code }}" @checked($defaultMethod === $code)>
                                <div>
                                    <div class="fw-semibold">{{ $m['label'] }}</div>
                                    <div class="small text-muted">{{ $m['hint'] }}</div>
                                    @if($code === 'bank_transfer' && store_setting('bank_account_number'))
                                        <div class="small mt-2 p-2 rounded-3 bg-white border pay-extra">
                                            <b>{{ store_setting('bank_name') }}</b> · {{ store_setting('bank_account_name') }} · <b>{{ store_setting('bank_account_number') }}</b>
                                            <div class="text-muted">{{ store_setting('bank_instructions', 'Use your order number as the payment reference.') }}</div>
                                        </div>
                                    @endif
                                </div>
                                <span class="logos">
                                    @if($code === 'paystack')<i class="ri-bank-card-line"></i>@elseif($code === 'stripe')<i class="ri-visa-line"></i> <i class="ri-mastercard-line"></i>@elseif($code === 'bank_transfer')<i class="ri-bank-line"></i>@else<i class="ri-whatsapp-line"></i>@endif
                                </span>
                            </label>
                        @empty
                            @if(\App\Support\Store::displayCurrency() !== \App\Support\Store::currency() && count(\App\Support\Store::paymentMethods(\App\Support\Store::currency())))
                                <div class="alert alert-warning rounded-4 mb-0">None of our payment options accept {{ \App\Support\Store::displayCurrency() }} yet.
                                    <a class="fw-semibold" href="{{ route('currency.switch', ['currency' => \App\Support\Store::currency()]) }}">Pay in {{ \App\Support\Store::currency() }} instead</a>
                                </div>
                            @else
                                <div class="alert alert-warning rounded-4 mb-0">Online ordering is temporarily unavailable — no payment method is set up yet. Please contact us.</div>
                            @endif
                        @endforelse
                        @error('payment_method')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card-soft position-sticky" style="top:100px">
                        <div class="d-flex justify-content-between align-items-center mb-2"><h4 class="font-serif mb-0">Your order</h4><a href="{{ route('cart.index') }}" class="small text-decoration-underline">Edit bag</a></div>
                        @foreach($lines as $line)
                            <div class="mini-line">
                                <div class="position-relative"><img src="{{ $line->product->image_url }}" alt=""><span class="bubble" style="top:-6px;right:-6px">{{ $line->quantity }}</span></div>
                                <div class="flex-grow-1 min-w-0"><div class="fw-medium text-truncate">{{ $line->product->name }}</div><div class="small text-muted">{{ money($line->price) }}</div></div>
                                <div class="fw-semibold">{{ money($line->line_total) }}</div>
                            </div>
                        @endforeach
                        <div class="summary-row mt-2"><span>Subtotal</span><span>{{ money($totals['subtotal']) }}</span></div>
                        <div class="summary-row"><span>Delivery</span><span>{{ $totals['shipping'] > 0 ? money($totals['shipping']) : 'Free' }}</span></div>
                        @if($totals['tax'] > 0)<div class="summary-row"><span>Tax ({{ \App\Support\Store::taxRate() }}%)</span><span>{{ money($totals['tax']) }}</span></div>@endif
                        <div class="summary-row summary-total"><span>Total</span><span>{{ money($totals['total']) }}</span></div>
                        @if(\App\Support\Store::displayCurrency() !== \App\Support\Store::currency())
                            <div class="small text-muted mt-1">You'll pay in {{ \App\Support\Store::displayCurrency() }} (1 {{ \App\Support\Store::displayCurrency() }} = {{ \App\Support\Store::format(\App\Support\Store::rate(), \App\Support\Store::currency()) }}). Your card issuer may add its own conversion fee.</div>
                        @endif
                        <button type="submit" class="btn btn-ink btn-lg w-100 mt-3" data-loading="Placing your order…" @disabled(empty($methods))>
                            <span id="payLabel">Place order · {{ money($totals['total']) }}</span>
                        </button>
                        <p class="small text-muted text-center mt-2 mb-0"><i class="ri-lock-line"></i> Card payments happen on Paystack / Stripe's secure page — we never see your card details.</p>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var label = document.getElementById('payLabel'), total = @json(money($totals['total']));
    var texts = { paystack: 'Pay securely with Paystack', stripe: 'Pay by card', bank_transfer: 'Place order', cod: 'Place order' };
    function sync() {
        document.querySelectorAll('.pay-option').forEach(function (o) { o.classList.toggle('selected', o.querySelector('input').checked); });
        var c = document.querySelector('input[name=payment_method]:checked');
        if (label && c) label.textContent = (texts[c.value] || 'Place order') + ' · ' + total;
    }
    document.querySelectorAll('input[name=payment_method]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
})();
</script>
@endpush
