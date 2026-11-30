@extends('frontend.master')
@section('title', 'Wishlist')
@section('content')
<section class="page-hero"><div class="container"><div class="crumbs"><a href="{{ route('account') }}">My account</a> / Wishlist</div><h1>Your wishlist</h1></div></section>
<section class="section-sm">
    <div class="container">
        @if($wishlistItems->isEmpty())
            <div class="empty-box"><i class="ri-heart-3-line"></i><h4 class="font-serif mt-2">Nothing saved yet</h4><p class="text-muted">Tap the heart on any piece to save it here.</p><a href="{{ route('shop') }}" class="btn btn-ink">Browse the shop</a></div>
        @else
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted">{{ $wishlistItems->count() }} saved</span>
                <form method="POST" action="{{ route('wishlist.destroy.all') }}" onsubmit="return confirm('Clear your wishlist?')">@csrf<button class="btn btn-link btn-sm text-muted">Clear all</button></form>
            </div>
            <div class="row g-3 g-md-4">
                @foreach($wishlistItems as $item)
                    @php $product = $item->product; @endphp
                    <div class="col-6 col-md-4 col-xl-3">@include('frontend.partials.product-card')</div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
