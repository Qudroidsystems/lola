@forelse($lines as $line)
    <div class="mini-line">
        <a href="{{ route('shop.show', $line->product_id) }}"><img src="{{ $line->product->image_url }}" alt=""></a>
        <div class="flex-grow-1 min-w-0">
            <a href="{{ route('shop.show', $line->product_id) }}" class="d-block fw-medium text-truncate">{{ $line->product->name }}</a>
            <div class="small text-muted">{{ $line->quantity }} × {{ money($line->price) }}</div>
        </div>
        <button class="btn btn-sm btn-link text-muted js-cart-remove" data-id="{{ $line->product_id }}" aria-label="Remove"><i class="ri-close-line"></i></button>
    </div>
@empty
    <div class="text-center py-5">
        <i class="ri-shopping-bag-3-line display-5 text-muted"></i>
        <p class="mt-2 mb-3">Your bag is empty.</p>
        <a href="{{ route('shop') }}" class="btn btn-outline-ink">Start shopping</a>
    </div>
@endforelse
