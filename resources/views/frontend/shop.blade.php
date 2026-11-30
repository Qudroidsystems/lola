@extends('frontend.master')
@section('title', $activeCategory->name ?? (request('search') ? 'Search: ' . request('search') : 'Shop'))

@php
    $filters = request()->only(['search', 'category', 'brand', 'min', 'max', 'in_stock', 'sale', 'sort', 'tag']);
    $url = fn (array $merge) => route('shop', array_filter(array_merge($filters, $merge), fn ($v) => $v !== null && $v !== ''));
@endphp

@section('content')
<section class="page-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> / <a href="{{ route('shop') }}">Shop</a>@if($activeCategory) / {{ $activeCategory->name }}@endif</div>
        <h1>{{ $activeCategory->name ?? (request('search') ? '“' . request('search') . '”' : (request('sale') ? 'On sale' : 'Shop all')) }}</h1>
        @if($activeCategory && $activeCategory->description)<p class="text-muted mt-2 mb-0" style="max-width:640px">{{ $activeCategory->description }}</p>@endif
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="row g-4">
            <aside class="col-lg-3">
                <button class="btn btn-outline-ink w-100 d-lg-none mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#filters"><i class="ri-equalizer-line me-1"></i> Filters</button>
                <div class="filters collapse d-lg-block" id="filters">
                    <form method="GET" action="{{ route('shop') }}">
                        @foreach(['category', 'brand', 'sort', 'tag'] as $keep)@if(request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
                        <div class="position-relative">
                            <input type="search" name="search" class="form-control" placeholder="Search the shop" value="{{ request('search') }}">
                        </div>

                        <h6>Categories</h6>
                        <a href="{{ $url(['category' => null]) }}" class="f-link {{ !request('category') ? 'active' : '' }}">All products</a>
                        @foreach($categories as $c)
                            <a href="{{ $url(['category' => $c->slug]) }}" class="f-link {{ request('category') === $c->slug ? 'active' : '' }}">{{ $c->name }} <span>{{ $c->products_count }}</span></a>
                        @endforeach

                        @if($brands->count())
                            <h6>Brand</h6>
                            @foreach($brands as $b)
                                <a href="{{ $url(['brand' => request('brand') === $b->slug ? null : $b->slug]) }}" class="f-link {{ request('brand') === $b->slug ? 'active' : '' }}">{{ $b->name }} <span>{{ $b->products_count }}</span></a>
                            @endforeach
                        @endif

                        <h6>Price ({{ \App\Support\Store::symbol() }})</h6>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="number" min="0" name="min" class="form-control form-control-sm" placeholder="{{ (int) \App\Support\Store::convert($priceRange->lo ?? 0) }}" value="{{ request('min') }}">
                            <span class="text-muted">–</span>
                            <input type="number" min="0" name="max" class="form-control form-control-sm" placeholder="{{ (int) ceil(\App\Support\Store::convert($priceRange->hi ?? 0)) }}" value="{{ request('max') }}">
                        </div>

                        <h6>Availability</h6>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="in_stock" value="1" id="fInStock" @checked(request('in_stock'))><label class="form-check-label" for="fInStock">In stock only</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="sale" value="1" id="fSale" @checked(request('sale'))><label class="form-check-label" for="fSale">On sale</label></div>

                        <button class="btn btn-ink w-100 mt-4">Apply filters</button>
                        @if(count($filters))<a href="{{ route('shop') }}" class="btn btn-link w-100 text-muted mt-1">Clear all</a>@endif
                    </form>
                </div>
            </aside>

            <div class="col-lg-9">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <span class="text-muted small">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</span>
                        @if(request('search'))<a href="{{ $url(['search' => null]) }}" class="chip">“{{ request('search') }}” <i class="ri-close-line"></i></a>@endif
                        @if(request('brand'))<a href="{{ $url(['brand' => null]) }}" class="chip">{{ $brands->firstWhere('slug', request('brand'))->name ?? request('brand') }} <i class="ri-close-line"></i></a>@endif
                        @if(request('min') || request('max'))<a href="{{ $url(['min' => null, 'max' => null]) }}" class="chip">{{ money(request('min', 0)) }} – {{ request('max') ? money(request('max')) : 'any' }} <i class="ri-close-line"></i></a>@endif
                        @if(request('in_stock'))<a href="{{ $url(['in_stock' => null]) }}" class="chip">In stock <i class="ri-close-line"></i></a>@endif
                        @if(request('sale'))<a href="{{ $url(['sale' => null]) }}" class="chip">On sale <i class="ri-close-line"></i></a>@endif
                    </div>
                    <form method="GET" class="d-flex align-items-center gap-2">
                        @foreach($filters as $k => $v)@if($k !== 'sort')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                        <label class="small text-muted text-nowrap" for="sortSel">Sort by</label>
                        <select id="sortSel" name="sort" class="form-select form-select-sm" style="min-width:170px" onchange="this.form.submit()">
                            @foreach(['newest' => 'Featured & newest', 'popular' => 'Best selling', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'rating' => 'Top rated', 'name_asc' => 'Name A–Z'] as $k => $v)
                                <option value="{{ $k }}" @selected(request('sort', 'newest') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                @include('frontend.partials.product-grid')
            </div>
        </div>
    </div>
</section>
@endsection
