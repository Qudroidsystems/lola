<div class="row g-3 g-md-4">
    @forelse($products as $product)
        <div class="col-6 col-md-4 col-xl-3">@include('frontend.partials.product-card')</div>
    @empty
        <div class="col-12">
            <div class="empty-box">
                <i class="ri-search-eye-line"></i>
                <h5 class="font-serif">Nothing matches those filters</h5>
                <p class="text-muted">Try removing a filter or searching for something else.</p>
                <a href="{{ route('shop') }}" class="btn btn-outline-ink">Clear filters</a>
            </div>
        </div>
    @endforelse
</div>
@if($products->hasPages())<div class="d-flex justify-content-center mt-5">{{ $products->links() }}</div>@endif
