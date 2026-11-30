@php $rating = round((float) ($product->reviews_avg_rating ?? 0), 1); @endphp
<div class="product-card">
    <a href="{{ route('shop.show', $product) }}" class="product-media">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
        <div class="product-badges">
            @if($product->stock <= 0)<span class="pbadge pbadge-dark">Sold out</span>
            @elseif($product->discount_percent)<span class="pbadge pbadge-sale">−{{ $product->discount_percent }}%</span>@endif
            @if($product->is_new)<span class="pbadge">New</span>@endif
        </div>
    </a>
    @php $saved = in_array($product->id, $wishIds ?? []); @endphp
    <button type="button" class="wish-btn js-wish {{ $saved ? 'saved' : '' }}" data-id="{{ $product->id }}" aria-label="Save to wishlist"><i class="{{ $saved ? 'ri-heart-3-fill' : 'ri-heart-3-line' }}"></i></button>
    <div class="product-body">
        <a href="{{ route('shop.show', $product) }}" class="product-name">{{ $product->name }}</a>
        @if($rating > 0)<div class="stars small" title="{{ $rating }} / 5">@for($i = 1; $i <= 5; $i++)<i class="{{ $rating >= $i ? 'ri-star-fill' : ($rating >= $i - .5 ? 'ri-star-half-line' : 'ri-star-line') }}"></i>@endfor</div>@endif
        <div class="product-price">
            <span>{{ money($product->price) }}</span>
            @if($product->compare_at_price)<del>{{ money($product->compare_at_price) }}</del>@endif
        </div>
        @if($product->stock > 0)
            <button type="button" class="btn btn-ink btn-sm w-100 mt-2 js-add" data-id="{{ $product->id }}"><i class="ri-shopping-bag-3-line me-1"></i> Add to bag</button>
        @else
            <button type="button" class="btn btn-light btn-sm w-100 mt-2" disabled>Sold out</button>
        @endif
    </div>
</div>
