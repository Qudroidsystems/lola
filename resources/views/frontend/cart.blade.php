@extends('frontend.master')
@section('title', 'Your bag')

@php $threshold = \App\Support\Store::freeShippingThreshold(); @endphp

@section('content')
<section class="page-hero"><div class="container"><div class="crumbs"><a href="{{ route('home') }}">Home</a> / Bag</div><h1>Your bag</h1></div></section>

<section class="section-sm">
    <div class="container">
        @foreach($notices as $n)<div class="alert alert-warning rounded-4"><i class="ri-information-line"></i> {{ $n }}</div>@endforeach

        @if($lines->isEmpty())
            <div class="empty-box">
                <i class="ri-shopping-bag-3-line"></i>
                <h4 class="font-serif mt-2">Your bag is empty</h4>
                <p class="text-muted">Looks like you haven't added anything yet.</p>
                <a href="{{ route('shop') }}" class="btn btn-ink">Discover the collection</a>
            </div>
        @else
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card-soft py-2">
                        @foreach($lines as $line)
                            <div class="cart-line" data-cart-line="{{ $line->product_id }}">
                                <a href="{{ route('shop.show', $line->product_id) }}"><img src="{{ $line->product->image_url }}" alt=""></a>
                                <div class="min-w-0">
                                    <a href="{{ route('shop.show', $line->product_id) }}" class="fw-semibold d-block">{{ $line->product->name }}</a>
                                    <div class="small text-muted mb-2">{{ money($line->price) }} each @if($line->product->compare_at_price)<del class="ms-1">{{ money($line->product->compare_at_price) }}</del>@endif</div>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="qty-box" style="transform:scale(.9);transform-origin:left">
                                            <button type="button" class="js-qty" data-id="{{ $line->product_id }}" data-step="-1" aria-label="Less">−</button>
                                            <input type="number" class="js-qty-input" data-id="{{ $line->product_id }}" value="{{ $line->quantity }}" min="1" max="{{ $line->product->stock }}" aria-label="Quantity">
                                            <button type="button" class="js-qty" data-id="{{ $line->product_id }}" data-step="1" aria-label="More">+</button>
                                        </div>
                                        <button class="btn btn-link btn-sm text-muted p-0 js-cart-remove" data-id="{{ $line->product_id }}"><i class="ri-delete-bin-line"></i> Remove</button>
                                    </div>
                                    @if($line->product->isLowStock())<div class="small text-warning mt-1">Only {{ $line->product->stock }} left</div>@endif
                                </div>
                                <div class="fw-bold text-end js-line-total" data-id="{{ $line->product_id }}">{{ money($line->line_total) }}</div>
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-between py-3">
                            <a href="{{ route('shop') }}" class="link-arrow">Continue shopping</a>
                            <form method="POST" action="{{ route('cart.clear') }}" onsubmit="return confirm('Remove everything from your bag?')">@csrf<button class="btn btn-link btn-sm text-muted p-0">Empty bag</button></form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card-soft position-sticky" style="top:100px">
                        <h4 class="font-serif mb-3">Order summary</h4>
                        @if($threshold > 0)
                            @php $left = max(0, $threshold - $totals['subtotal']); @endphp
                            <div class="mb-3 small js-free-note">
                                @if($left > 0)Add <b>{{ money($left) }}</b> more for free delivery.@else<span class="text-success fw-semibold"><i class="ri-checkbox-circle-line"></i> You've unlocked free delivery!</span>@endif
                                <div class="free-bar mt-2"><span style="width: {{ min(100, $totals['subtotal'] / $threshold * 100) }}%"></span></div>
                            </div>
                        @endif
                        <div class="summary-row"><span>Subtotal</span><span class="js-sum-subtotal">{{ money($totals['subtotal']) }}</span></div>
                        <div class="summary-row"><span>Delivery</span><span class="js-sum-shipping">{{ $totals['shipping'] > 0 ? money($totals['shipping']) : 'Free' }}</span></div>
                        @if($totals['tax'] > 0)<div class="summary-row"><span>Tax</span><span class="js-sum-tax">{{ money($totals['tax']) }}</span></div>@endif
                        <div class="summary-row summary-total"><span>Total</span><span class="js-sum-total">{{ money($totals['total']) }}</span></div>
                        <a href="{{ route('checkout') }}" class="btn btn-ink btn-lg w-100 mt-3">Checkout <i class="ri-arrow-right-line"></i></a>
                        @guest<p class="small text-muted text-center mt-2 mb-0">You'll sign in or create an account next — your bag is saved.</p>@endguest
                        <div class="text-center mt-3 small text-muted"><i class="ri-lock-line"></i> Secure checkout</div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var threshold = {{ (float) $threshold }};
    function apply(d) {
        var f = d.formatted;
        document.querySelectorAll('.js-sum-subtotal').forEach(function (e) { e.textContent = f.subtotal; });
        document.querySelectorAll('.js-sum-shipping').forEach(function (e) { e.textContent = f.shipping; });
        document.querySelectorAll('.js-sum-tax').forEach(function (e) { e.textContent = f.tax; });
        document.querySelectorAll('.js-sum-total').forEach(function (e) { e.textContent = f.total; });
        (d.items || []).forEach(function (i) {
            var el = document.querySelector('.js-line-total[data-id="' + i.product_id + '"]'); if (el) el.textContent = i.line_total;
        });
        if (!d.cart_count) location.reload();
    }
    document.addEventListener('cart:updated', function (e) { apply(e.detail); });

    function setQty(id, qty, input) {
        var old = input.dataset.last || input.value;
        Shop.request(Shop.cartBase + '/' + id, 'PATCH', { quantity: qty }).then(function (d) {
            input.value = qty; input.dataset.last = qty; Shop.updateCart(d);
        }).catch(function (e) { input.value = old; Shop.toast(e.message, 'error'); });
    }
    document.querySelectorAll('.js-qty').forEach(function (b) {
        b.addEventListener('click', function () {
            var input = document.querySelector('.js-qty-input[data-id="' + b.dataset.id + '"]');
            var v = Math.max(1, Math.min(+input.max, (+input.value || 1) + (+b.dataset.step)));
            if (v !== +input.value) setQty(b.dataset.id, v, input);
        });
    });
    document.querySelectorAll('.js-qty-input').forEach(function (input) {
        input.dataset.last = input.value;
        input.addEventListener('change', function () {
            var v = Math.max(1, Math.min(+input.max, parseInt(input.value, 10) || 1));
            setQty(input.dataset.id, v, input);
        });
    });
})();
</script>
@endpush
