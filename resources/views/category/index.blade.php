@extends('layouts.master')
@section('title', 'Categories')
@section('content')
@include('layouts.partials.hero', [
    'title' => 'Categories', 'icon' => 'ri-folders-line',
    'subtitle' => 'Shop departments — e.g. Rings, Necklaces, Dresses. Featured categories show on the home page.',
    'actions' => '<button class="cb-hero-btn" data-create data-action="' . route('category.store') . '" data-title="New category" data-bs-toggle="modal" data-bs-target="#categoryModal"><i class="ri-add-line"></i> New category</button>',
])
<div class="cb-card">
    <div class="cb-toolbar">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" data-table-filter="#catTable" placeholder="Search categories"></div>
        <span class="cb-count ms-auto">{{ $categories->count() }} categories</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="catTable">
            <thead class="table-light"><tr><th>Category</th><th class="text-center">Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($categories as $c)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="{{ $c->image_url }}" class="thumb-md" alt="">
                            <div class="min-w-0">
                                <div class="fw-semibold">{{ $c->name }} @if($c->is_featured)<span class="badge bg-primary-subtle text-primary ms-1">Featured</span>@endif</div>
                                <div class="small text-muted text-truncate" style="max-width:380px">{{ $c->description }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="text-center"><a href="{{ route('product.index', ['category' => $c->id]) }}">{{ $c->products_count }}</a></td>
                    <td>@include('layouts.partials.status-pill', ['color' => $c->status === 'published' ? 'success' : 'secondary', 'label' => $c->status === 'published' ? 'Published' : 'Hidden'])</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('shop', ['category' => $c->slug]) }}" target="_blank" class="action-btn btn-more" title="View in shop"><i class="ri-external-link-line"></i></a>
                        <button class="action-btn btn-open" data-edit="{{ json_encode(array_merge($c->only(['name', 'description', 'status', 'is_featured', 'meta_tag_title']), ['_image' => $c->image_url])) }}" data-action="{{ route('category.update', $c) }}" data-title="Edit category" data-bs-toggle="modal" data-bs-target="#categoryModal"><i class="ri-pencil-line"></i> Edit</button>
                        <button class="action-btn btn-danger-soft" data-delete-url="{{ route('category.destroy', $c) }}" data-name="{{ $c->name }}"><i class="ri-delete-bin-line"></i></button>
                    </td>
                </tr>
            @empty
                <tr data-empty><td colspan="4">@include('layouts.partials.empty', ['icon' => 'ri-folders-line', 'title' => 'No categories yet', 'text' => 'Create categories before adding products.'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('layouts.partials.crud-modal', ['id' => 'categoryModal', 'title' => 'New category', 'action' => route('category.store'), 'fields' => 'category.fields', 'files' => true, 'size' => 'modal-lg'])
@endsection
