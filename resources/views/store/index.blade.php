@extends('layouts.master')
@section('title', 'Stores & warehouses')
@section('content')
@include('layouts.partials.hero', [
    'title' => 'Stores & warehouses', 'icon' => 'ri-building-4-line',
    'subtitle' => 'Where your stock is kept.',
    'actions' => '<button class="cb-hero-btn" data-create data-action="' . route('store.store') . '" data-title="New store" data-bs-toggle="modal" data-bs-target="#storeModal"><i class="ri-add-line"></i> New store</button>',
])
<div class="cb-card">
    <div class="cb-toolbar">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" data-table-filter="#storeTable" placeholder="Search"></div>
        <span class="cb-count ms-auto">{{ $warehouses->count() }} locations</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="storeTable">
            <thead class="table-light"><tr><th>Name</th><th>Location</th><th class="text-center">Capacity</th><th class="text-center">Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($warehouses as $w)
                <tr>
                    <td class="fw-semibold">{{ $w->name }}</td>
                    <td class="small">{{ $w->location ?: '—' }}</td>
                    <td class="text-center">{{ number_format($w->capacity) }}</td>
                    <td class="text-center">{{ $w->products_count }}</td>
                    <td>@include('layouts.partials.status-pill', ['color' => $w->status === 'Active' ? 'success' : 'secondary', 'label' => $w->status])</td>
                    <td class="text-end text-nowrap">
                        <button class="action-btn btn-open" data-edit="{{ json_encode($w->only(['name', 'location', 'capacity', 'status'])) }}" data-action="{{ route('store.update', $w) }}" data-title="Edit store" data-bs-toggle="modal" data-bs-target="#storeModal"><i class="ri-pencil-line"></i> Edit</button>
                        <button class="action-btn btn-danger-soft" data-delete-url="{{ route('store.destroy', $w) }}" data-name="{{ $w->name }}"><i class="ri-delete-bin-line"></i></button>
                    </td>
                </tr>
            @empty
                <tr data-empty><td colspan="6">@include('layouts.partials.empty', ['icon' => 'ri-building-4-line', 'title' => 'No stores yet'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('layouts.partials.crud-modal', ['id' => 'storeModal', 'title' => 'New store', 'action' => route('store.store'), 'fields' => 'store.fields'])
@endsection
