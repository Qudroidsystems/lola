@extends('layouts.master')
@section('title', 'Products')

@section('content')
@include('layouts.partials.hero', [
    'title' => 'Products',
    'subtitle' => 'Your catalogue — prices, stock and visibility in the shop.',
    'icon' => 'ri-t-shirt-2-line',
    'pills' => ['<i class="ri-archive-line"></i> Stock value ' . money($stats['value'])],
    'actions' => '<a href="' . route('product.create') . '" class="cb-hero-btn"><i class="ri-add-line"></i> Add product</a>',
])

<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'All products', 'value' => number_format($stats['total']), 'icon' => 'ri-t-shirt-2-line', 'accent' => 'teal', 'href' => route('product.index')])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Published', 'value' => number_format($stats['published']), 'icon' => 'ri-eye-line', 'accent' => 'green', 'href' => route('product.index', ['status' => 'published'])])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Low stock', 'value' => number_format($stats['low']), 'icon' => 'ri-error-warning-line', 'accent' => 'amber', 'href' => route('product.index', ['stock' => 'low'])])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Out of stock', 'value' => number_format($stats['out']), 'icon' => 'ri-close-circle-line', 'accent' => 'rose', 'href' => route('product.index', ['stock' => 'out'])])</div>
</div>

<div class="cb-card">
    <form class="cb-toolbar" method="GET">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" name="q" value="{{ request('q') }}" placeholder="Name, SKU or barcode"></div>
        <select name="category" class="cb-select" onchange="this.form.submit()">
            <option value="">All categories</option>
            @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
        <select name="status" class="cb-select" onchange="this.form.submit()">
            <option value="">Any status</option>
            <option value="published" @selected(request('status') === 'published')>Published</option>
            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
            <option value="archived" @selected(request('status') === 'archived')>Archived ({{ $stats['archived'] }})</option>
        </select>
        <select name="stock" class="cb-select" onchange="this.form.submit()">
            <option value="">Any stock</option>
            <option value="in" @selected(request('stock') === 'in')>In stock</option>
            <option value="low" @selected(request('stock') === 'low')>Low stock</option>
            <option value="out" @selected(request('stock') === 'out')>Out of stock</option>
        </select>
        <select name="sort" class="cb-select" onchange="this.form.submit()">
            @foreach(['newest' => 'Newest', 'name' => 'Name A–Z', 'best' => 'Best selling', 'price_low' => 'Price: low → high', 'price_high' => 'Price: high → low', 'stock' => 'Lowest stock'] as $k => $v)<option value="{{ $k }}" @selected(request('sort', 'newest') === $k)>{{ $v }}</option>@endforeach
        </select>
        <button class="action-btn btn-primary-cb"><i class="ri-search-line"></i> Search</button>
        @if(request()->hasAny(['q', 'category', 'status', 'stock', 'sort']))<a href="{{ route('product.index') }}" class="action-btn btn-more">Reset</a>@endif
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Product</th><th>Category</th><th class="text-end">Price</th><th class="text-center">Stock</th><th class="text-center">Sold</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($products as $p)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="{{ $p->image_url }}" class="thumb-md" alt="" loading="lazy">
                            <div class="min-w-0">
                                <a href="{{ route('product.edit', $p) }}" class="fw-semibold text-body d-block text-truncate" style="max-width:280px">{{ $p->name }}</a>
                                <div class="small text-muted">SKU {{ $p->sku }}</div>
                                <div class="d-flex gap-1 mt-1">
                                    @if($p->is_featured)<span class="badge bg-primary-subtle text-primary">Featured</span>@endif
                                    @if($p->is_new)<span class="badge bg-info-subtle text-info">New</span>@endif
                                    @if($p->compare_at_price)<span class="badge bg-danger-subtle text-danger">−{{ $p->discount_percent }}%</span>@endif
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="small">{{ $p->categories->pluck('name')->implode(', ') ?: '—' }}</td>
                    <td class="text-end money">
                        <div class="fw-semibold">{{ money($p->price) }}</div>
                        @if($p->compare_at_price)<div class="small text-muted text-decoration-line-through">{{ money($p->compare_at_price) }}</div>@endif
                    </td>
                    <td class="text-center">
                        @if($p->stock <= 0)<span class="badge bg-danger">Out</span>
                        @elseif($p->isLowStock())<span class="badge bg-warning">{{ $p->stock }}</span>
                        @else<span class="badge bg-success-subtle text-success">{{ $p->stock }}</span>@endif
                    </td>
                    <td class="text-center">{{ (int) $p->sold }}</td>
                    <td>@if($p->trashed())<span class="badge bg-dark-subtle text-dark status-badge">Archived</span>@elseif($p->is_published)<span class="badge bg-success-subtle text-success status-badge">Published</span>@else<span class="badge bg-secondary-subtle text-secondary status-badge">Draft</span>@endif</td>
                    <td class="text-end text-nowrap">
                        @if($p->trashed())
                            <form method="POST" action="{{ route('product.restore', $p->id) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <button class="action-btn btn-open"><i class="ri-arrow-go-back-line"></i> Restore</button>
                            </form>
                        @else
                            <a href="{{ route('shop.show', $p) }}" target="_blank" class="action-btn btn-more" title="View in shop"><i class="ri-external-link-line"></i></a>
                            <a href="{{ route('product.edit', $p) }}" class="action-btn btn-open"><i class="ri-pencil-line"></i> Edit</a>
                            <button type="button" class="action-btn btn-danger-soft" data-delete-url="{{ route('product.destroy', $p) }}" data-name="{{ $p->name }}" data-confirm-text="{{ $p->sold || $p->order_items_exists ? 'It has past orders, so it will be archived: hidden from the shop and this list, but kept in your order history. You can restore it later.' : 'It will be removed permanently, with its images.' }}" title="Delete"><i class="ri-delete-bin-line"></i></button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr data-empty><td colspan="7">@include('layouts.partials.empty', ['icon' => 'ri-t-shirt-2-line', 'title' => 'No products found', 'text' => 'Add your first product or clear the filters.', 'action' => '<a href="' . route('product.create') . '" class="btn btn-primary mt-3">Add product</a>'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($products->hasPages())
        <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }}</small>
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
