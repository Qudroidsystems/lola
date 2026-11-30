@extends('frontend.master')
@section('title', $product->meta_tag_title ?: $product->name)
@section('meta_description', $product->meta_tag_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 155))
@push('meta')
    <meta property="og:image" content="{{ $product->image_url }}">
    <meta property="og:type" content="product">
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'sku' => $product->sku,
        'image' => [$product->image_url], 'description' => \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 300),
        'offers' => ['@type' => 'Offer', 'price' => number_format(\App\Support\Store::convert($product->price), 2, '.', ''), 'priceCurrency' => \App\Support\Store::displayCurrency(),
            'availability' => $product->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@php
    $images = collect([$product->image_url])->merge($product->images->map(fn ($i) => product_image($i->path)))->unique()->values();
    $rating = round((float) $product->reviews_avg_rating, 1);
    $maxQty = max(0, (int) $product->stock - (int) $inCart);
@endphp

@section('content')
<section class="section-sm">
    <div class="container">
        <div class="crumbs mb-3"><a href="{{ route('home') }}">Home</a> / <a href="{{ route('shop') }}">Shop</a>@if($c = $product->categories->first()) / <a href="{{ route('shop', ['category' => $c->slug]) }}">{{ $c->name }}</a>@endif / {{ $product->name }}</div>
        @unless($product->is_published)<div class="alert alert-warning rounded-4">This product is a <b>draft</b> — only staff can see this page.</div>@endunless

        <div class="row g-4 g-lg-5">
            <div class="col-lg-6">
                <div class="gallery-main"><img src="{{ $images->first() }}" id="mainImg" alt="{{ $product->name }}"></div>
                @if($images->count() > 1)
                    <div class="gallery-thumbs">
                        @foreach($images as $i => $img)
                            <button type="button" class="{{ $i === 0 ? 'active' : '' }}" data-src="{{ $img }}" aria-label="Image {{ $i + 1 }}"><img src="{{ $img }}" alt="" loading="lazy"></button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="col-lg-6">
                @if($product->brands->count())<div class="text-uppercase small fw-semibold text-muted" style="letter-spacing:1.5px">{{ $product->brands->pluck('name')->implode(' · ') }}</div>@endif
                <h1 class="pd-title mt-1">{{ $product->name }}</h1>
                @if($rating > 0)
                    <a href="#reviews" class="d-inline-flex gap-2 align-items-center small text-muted mb-2"><span class="stars">@for($i = 1; $i <= 5; $i++)<i class="{{ $rating >= $i ? 'ri-star-fill' : ($rating >= $i - .5 ? 'ri-star-half-line' : 'ri-star-line') }}"></i>@endfor</span> {{ $rating }} · {{ $product->reviews->count() }} {{ \Illuminate\Support\Str::plural('review', $product->reviews->count()) }}</a>
                @endif
                <div class="pd-price my-3">
                    {{ money($product->price) }}
                    @if($product->compare_at_price)<del>{{ money($product->compare_at_price) }}</del> <span class="pbadge pbadge-sale align-middle ms-2">Save {{ $product->discount_percent }}%</span>@endif
                </div>

                @if($product->stock <= 0)
                    <p class="stock-note text-danger fw-semibold"><i class="ri-close-circle-line"></i> Sold out</p>
                @elseif($product->isLowStock())
                    <p class="stock-note text-warning fw-semibold"><i class="ri-fire-line"></i> Only {{ $product->stock }} left — order soon</p>
                @else
                    <p class="stock-note text-success fw-semibold"><i class="ri-checkbox-circle-line"></i> In stock, ready to ship</p>
                @endif

                @if($product->stock > 0)
                    <form id="addForm" class="d-flex flex-wrap gap-2 align-items-center mt-3">
                        <div class="qty-box">
                            <button type="button" data-step="-1" aria-label="Less">−</button>
                            <input type="number" id="qty" value="1" min="1" max="{{ max(1, $maxQty) }}" aria-label="Quantity">
                            <button type="button" data-step="1" aria-label="More">+</button>
                        </div>
                        <button type="submit" class="btn btn-ink btn-lg flex-grow-1" id="addBtn" @disabled($maxQty < 1)><i class="ri-shopping-bag-3-line me-1"></i> Add to bag</button>
                        <button type="button" class="btn btn-outline-ink btn-lg js-wish {{ $inWishlist ? 'saved' : '' }}" data-id="{{ $product->id }}" aria-label="Wishlist"><i class="{{ $inWishlist ? 'ri-heart-3-fill' : 'ri-heart-3-line' }}"></i></button>
                    </form>
                    <form method="POST" action="{{ route('cart.store') }}" class="mt-2">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="quantity" value="1" id="buyQty">
                        <input type="hidden" name="buy_now" value="1">
                        <button class="btn btn-gold btn-lg w-100" @disabled($maxQty < 1)>Buy it now</button>
                    </form>
                    @if($inCart)<p class="small text-muted mt-2"><i class="ri-information-line"></i> You have {{ $inCart }} in your bag.</p>@endif
                @else
                    <button type="button" class="btn btn-outline-ink btn-lg js-wish mt-2 {{ $inWishlist ? 'saved' : '' }}" data-id="{{ $product->id }}"><i class="{{ $inWishlist ? 'ri-heart-3-fill' : 'ri-heart-3-line' }} me-1"></i> Save for later</button>
                @endif

                <div class="d-flex flex-wrap gap-4 mt-4 small text-muted">
                    <span><i class="ri-truck-line text-dark"></i> @if(\App\Support\Store::freeShippingThreshold() > 0)Free delivery over {{ money(\App\Support\Store::freeShippingThreshold()) }}@else Nationwide delivery @endif</span>
                    <span><i class="ri-secure-payment-line text-dark"></i> Secure payment</span>
                    <span><i class="ri-hand-heart-line text-dark"></i> Handmade</span>
                </div>

                <div class="pd-meta">
                    <details open>
                        <summary>Description</summary>
                        <div class="mt-3 text-muted" style="line-height:1.7">{!! $product->description ? nl2br(strip_tags($product->description, '<b><strong><i><em><ul><ol><li><p><br>')) : 'Handmade with care.' !!}</div>
                    </details>
                    <details>
                        <summary>Details</summary>
                        <div class="mt-3 small">
                            <div class="d-flex justify-content-between py-1"><span class="text-muted">SKU</span><span>{{ $product->sku }}</span></div>
                            @if($product->categories->count())<div class="d-flex justify-content-between py-1"><span class="text-muted">Category</span><span>{{ $product->categories->pluck('name')->implode(', ') }}</span></div>@endif
                            @if($product->tags->count())<div class="d-flex justify-content-between py-1"><span class="text-muted">Tags</span><span>@foreach($product->tags as $t)<a href="{{ route('shop', ['tag' => $t->id]) }}" class="chip ms-1">{{ $t->name }}</a>@endforeach</span></div>@endif
                        </div>
                    </details>
                    <details>
                        <summary>Delivery &amp; returns</summary>
                        <p class="mt-3 small text-muted mb-0">Orders are packed within 1–2 working days. Delivery fee is shown at checkout{{ \App\Support\Store::freeShippingThreshold() > 0 ? ' and is free over ' . money(\App\Support\Store::freeShippingThreshold()) : '' }}. Questions? @if(\App\Support\Store::whatsappNumber())<a href="https://wa.me/{{ \App\Support\Store::whatsappNumber() }}" target="_blank" class="text-decoration-underline">Chat with us on WhatsApp</a>.@endif</p>
                    </details>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-sm" id="reviews">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <h2 class="mb-1">Reviews</h2>
                @if($rating > 0)
                    <div class="d-flex align-items-center gap-2"><span class="display-6 font-serif">{{ $rating }}</span><span class="stars">@for($i = 1; $i <= 5; $i++)<i class="{{ $rating >= $i ? 'ri-star-fill' : 'ri-star-line' }}"></i>@endfor</span></div>
                    <p class="text-muted small">Based on {{ $product->reviews->count() }} {{ \Illuminate\Support\Str::plural('review', $product->reviews->count()) }}</p>
                @else
                    <p class="text-muted">No reviews yet.</p>
                @endif

                @auth
                    @if($canReview || $userReview)
                        <form method="POST" action="{{ route('reviews.store', $product->id) }}" class="card-soft mt-3">
                            @csrf
                            <div class="fw-semibold mb-2">{{ $userReview ? 'Update your review' : 'Write a review' }}</div>
                            <div class="rating-input mb-2">
                                @for($i = 5; $i >= 1; $i--)
                                    <input type="radio" name="rating" id="r{{ $i }}" value="{{ $i }}" @checked(old('rating', $userReview->rating ?? 5) == $i)><label for="r{{ $i }}" title="{{ $i }} stars"><i class="ri-star-fill"></i></label>
                                @endfor
                            </div>
                            <textarea name="comment" rows="3" class="form-control mb-2" placeholder="What did you like about it?">{{ old('comment', $userReview->comment ?? '') }}</textarea>
                            <button class="btn btn-ink btn-sm">Post review</button>
                        </form>
                    @else
                        <p class="small text-muted">Reviews are open to customers who have bought this piece.</p>
                    @endif
                @else
                    <p class="small"><a href="{{ route('login') }}" class="text-decoration-underline">Sign in</a> to leave a review after your purchase.</p>
                @endauth
            </div>
            <div class="col-lg-8">
                @forelse($product->reviews as $r)
                    <div class="review">
                        <div class="d-flex justify-content-between">
                            <div><b>{{ $r->user->name ?? 'Customer' }}</b> <span class="badge bg-success-subtle text-success ms-1"><i class="ri-shield-check-line"></i> Verified</span></div>
                            <small class="text-muted">{{ $r->created_at->format('d M Y') }}</small>
                        </div>
                        <div class="stars small my-1">@for($i = 1; $i <= 5; $i++)<i class="{{ $r->rating >= $i ? 'ri-star-fill' : 'ri-star-line' }}"></i>@endfor</div>
                        @if($r->comment)<p class="mb-0 text-muted">{{ $r->comment }}</p>@endif
                    </div>
                @empty
                    <div class="empty-box py-4"><i class="ri-chat-heart-line"></i><p class="text-muted mb-0 mt-2">Be the first to share what you think.</p></div>
                @endforelse
            </div>
        </div>
    </div>
</section>

@if($related->count())
<section class="section bg-cream">
    <div class="container">
        <div class="section-head"><h2>You may also like</h2></div>
        <div class="row g-3 g-md-4">
            @foreach($related as $product)<div class="col-6 col-md-3">@include('frontend.partials.product-card')</div>@endforeach
        </div>
    </div>
</section>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var main = document.getElementById('mainImg');
    document.querySelectorAll('.gallery-thumbs button').forEach(function (b) {
        b.addEventListener('click', function () {
            main.src = b.dataset.src;
            document.querySelectorAll('.gallery-thumbs button').forEach(function (x) { x.classList.toggle('active', x === b); });
        });
    });
    if (main) {
        main.parentElement.addEventListener('mousemove', function (e) {
            var r = this.getBoundingClientRect();
            main.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + '% ' + ((e.clientY - r.top) / r.height * 100) + '%';
            main.style.transform = 'scale(1.6)';
        });
        main.parentElement.addEventListener('mouseleave', function () { main.style.transform = ''; });
    }
    var qty = document.getElementById('qty'), buy = document.getElementById('buyQty');
    if (qty) {
        var clamp = function () { var v = Math.max(1, Math.min(+qty.max, parseInt(qty.value, 10) || 1)); qty.value = v; if (buy) buy.value = v; };
        document.querySelectorAll('.qty-box button').forEach(function (b) { b.addEventListener('click', function () { qty.value = (+qty.value || 1) + (+b.dataset.step); clamp(); }); });
        qty.addEventListener('change', clamp);
        document.getElementById('addForm').addEventListener('submit', function (e) {
            e.preventDefault(); clamp();
            var btn = document.getElementById('addBtn');
            Shop.addToCart({{ $product->id }}, +qty.value, btn).then(function (d) {
                var left = {{ (int) $product->stock }} - (d.items.find(function (i) { return i.product_id === {{ $product->id }}; }) || { quantity: 0 }).quantity;
                qty.max = Math.max(1, left); if (left < 1) btn.disabled = true; clamp();
            }).catch(function () {});
        });
    }
})();
</script>
@endpush
