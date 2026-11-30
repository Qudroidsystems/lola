@extends('layouts.master')
@section('title', 'Brands')
@section('content')
@include('layouts.partials.hero', [
    'title' => 'Brands', 'icon' => 'ri-award-line',
    'subtitle' => 'Designers and labels you stock.',
    'actions' => '<button class="cb-hero-btn" data-create data-action="' . route('brand.store') . '" data-title="New brand" data-bs-toggle="modal" data-bs-target="#brandModal"><i class="ri-add-line"></i> New brand</button>',
])
<div class="cb-card">
    <div class="cb-toolbar">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" data-table-filter="#brandTable" placeholder="Search brands"></div>
        <span class="cb-count ms-auto">{{ $brands->count() }} brands</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="brandTable">
            <thead class="table-light"><tr><th>Brand</th><th>Slug</th><th class="text-center">Products</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($brands as $b)
                <tr>
                    <td><div class="fw-semibold">{{ $b->name }}</div><div class="small text-muted text-truncate" style="max-width:360px">{{ $b->description }}</div></td>
                    <td><code class="small">{{ $b->slug }}</code></td>
                    <td class="text-center">{{ $b->products_count }}</td>
                    <td class="text-end text-nowrap">
                        <button class="action-btn btn-open" data-edit="{{ json_encode($b->only(['name', 'slug', 'description'])) }}" data-action="{{ route('brand.update', $b) }}" data-title="Edit brand" data-bs-toggle="modal" data-bs-target="#brandModal"><i class="ri-pencil-line"></i> Edit</button>
                        <button class="action-btn btn-danger-soft" data-delete-url="{{ route('brand.destroy', $b) }}" data-name="{{ $b->name }}"><i class="ri-delete-bin-line"></i></button>
                    </td>
                </tr>
            @empty
                <tr data-empty><td colspan="4">@include('layouts.partials.empty', ['icon' => 'ri-award-line', 'title' => 'No brands yet'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('layouts.partials.crud-modal', ['id' => 'brandModal', 'title' => 'New brand', 'action' => route('brand.store'), 'fields' => 'brand.fields'])
@endsection
