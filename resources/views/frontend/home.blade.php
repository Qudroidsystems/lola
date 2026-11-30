@extends('frontend.master')
@section('title', 'Handmade jewellery & accessories')

@section('content')
<section class="hero">
    <div class="container py-5">
        <div class="row align-items-center g-5 py-lg-4">
            <div class="col-lg-6">
                <span class="hero-eyebrow"><i class="ri-sparkling-2-line"></i> New collection</span>
                <h1>Jewellery made to<br><em>feel like royalty.</em></h1>
                <p class="lead">Handcrafted beaded necklaces, earrings and bracelets — rooted in Nigerian heritage and made for every day.</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="{{ route('shop') }}" class="btn btn-ink btn-lg">Shop the collection</a>
                    <a href="{{ route('about') }}" class="btn btn-outline-ink btn-lg">Our story</a>
                </div>
                <div class="d-flex gap-4 mt-5 small text-muted">
                    <span><i class="ri-hand-heart-line text-dark"></i> Handmade</span>
                    <span><i class="ri-secure-payment-line text-dark"></i> Secure checkout</span>
                    <span><i class="ri-truck-line text-dark"></i> Fast delivery</span>
                </div>
            </div>
            <div class="col-lg-6 position-relative">
                <div class="hero-img"><img src="{{ asset('ruby/ruby/assets/img/about-image.jpeg') }}" alt="Handmade beaded jewellery"></div>
                <div class="hero-float"><i class="ri-award-line"></i><div><b class="d-block">Crafted since 2010</b><small class="text-muted">Every piece made by hand</small></div></div>
            </div>
        </div>
    </div>
</section>

@if($featuredCategories->count())
<section class="section">
    <div class="container">
        <div class="section-head">
            <div><h2>Shop by category</h2><p>Find the piece that tells your story.</p></div>
            <a href="{{ route('shop') }}" class="link-arrow">View all</a>
        </div>
        <div class="row g-3 g-md-4">
            @foreach($featuredCategories as $cat)
                <div class="col-6 col-md-4 col-xl-2">
                    <a href="{{ route('shop', ['category' => $cat->slug]) }}" class="cat-tile">
                        <img src="{{ $cat->image_url }}" alt="{{ $cat->name }}" loading="lazy">
                        <span class="cat-label"><b>{{ $cat->name }}</b><span>{{ $cat->products_count }} {{ \Illuminate\Support\Str::plural('piece', $cat->products_count) }}</span></span>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($featured->count())
<section class="section bg-cream">
    <div class="container">
        <div class="section-head"><div><h2>Featured pieces</h2><p>Hand-picked favourites from the studio.</p></div><a href="{{ route('shop') }}" class="link-arrow">Shop all</a></div>
        <div class="row g-3 g-md-4">
            @foreach($featured as $product)<div class="col-6 col-md-4 col-xl-3">@include('frontend.partials.product-card')</div>@endforeach
        </div>
    </div>
</section>
@endif

<section class="section">
    <div class="container">
        <div class="section-head"><div><h2>Just arrived</h2><p>The newest additions to the collection.</p></div><a href="{{ route('shop', ['sort' => 'newest']) }}" class="link-arrow">See what's new</a></div>
        <div class="row g-3 g-md-4">
            @forelse($newProducts as $product)
                <div class="col-6 col-md-4 col-xl-3">@include('frontend.partials.product-card')</div>
            @empty
                <div class="col-12"><div class="empty-box"><i class="ri-store-2-line"></i><h5 class="font-serif mt-2">New pieces are on the way</h5><p class="text-muted mb-0">Check back soon.</p></div></div>
            @endforelse
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="row g-4 align-items-center rounded-5 overflow-hidden mx-0" style="background:#1c1714;color:#f5ede4">
            <div class="col-lg-6 p-0"><img src="{{ asset('ruby/ruby/assets/img/craft1.jpg') }}" alt="" class="w-100" style="height:100%;max-height:420px;object-fit:cover"></div>
            <div class="col-lg-6 p-4 p-lg-5">
                <span class="hero-eyebrow" style="color:#d9b98f">Made by hand</span>
                <h2 class="display-6 mt-2">Every bead, placed with intention.</h2>
                <p class="opacity-75">Our artisans thread each piece by hand using premium beads and findings — so no two pieces are ever quite the same.</p>
                <a href="{{ route('about') }}" class="btn btn-gold mt-2">Meet the makers</a>
            </div>
        </div>
    </div>
</section>

@if($onSale->count())
<section class="section">
    <div class="container">
        <div class="section-head"><div><h2>On sale</h2><p>Limited-time prices on selected pieces.</p></div><a href="{{ route('shop', ['sale' => 1]) }}" class="link-arrow">All offers</a></div>
        <div class="row g-3 g-md-4">
            @foreach($onSale as $product)<div class="col-6 col-md-3">@include('frontend.partials.product-card')</div>@endforeach
        </div>
    </div>
</section>
@endif

@if($bestSellers->count())
<section class="section bg-cream">
    <div class="container">
        <div class="section-head"><div><h2>Best sellers</h2><p>What everyone is loving right now.</p></div><a href="{{ route('shop', ['sort' => 'popular']) }}" class="link-arrow">Shop best sellers</a></div>
        <div class="row g-3 g-md-4">
            @foreach($bestSellers as $product)<div class="col-6 col-md-3">@include('frontend.partials.product-card')</div>@endforeach
        </div>
    </div>
</section>
@endif
@endsection
