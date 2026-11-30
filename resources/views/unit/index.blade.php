@extends('layouts.master')
@section('title', 'Units')
@section('content')
@include('layouts.partials.hero', [
    'title' => 'Units', 'icon' => 'ri-ruler-2-line',
    'subtitle' => 'How products are sold — piece, pair, set, yard…',
    'actions' => '<button class="cb-hero-btn" data-create data-action="' . route('unit.store') . '" data-title="New unit" data-bs-toggle="modal" data-bs-target="#unitModal"><i class="ri-add-line"></i> New unit</button>',
])
<div class="cb-card">
    <div class="cb-toolbar">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" data-table-filter="#unitTable" placeholder="Search units"></div>
        <span class="cb-count ms-auto">{{ $units->count() }} units</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="unitTable">
            <thead class="table-light"><tr><th>Name</th><th>Short</th><th>Description</th><th class="text-center">Products</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($units as $u)
                <tr>
                    <td class="fw-semibold">{{ $u->name }}</td>
                    <td><span class="badge bg-light text-body">{{ $u->abbreviation ?: '—' }}</span></td>
                    <td class="small text-muted">{{ $u->description }}</td>
                    <td class="text-center">{{ $u->products_count }}</td>
                    <td class="text-end text-nowrap">
                        <button class="action-btn btn-open" data-edit="{{ json_encode($u->only(['name', 'abbreviation', 'description'])) }}" data-action="{{ route('unit.update', $u) }}" data-title="Edit unit" data-bs-toggle="modal" data-bs-target="#unitModal"><i class="ri-pencil-line"></i> Edit</button>
                        <button class="action-btn btn-danger-soft" data-delete-url="{{ route('unit.destroy', $u) }}" data-name="{{ $u->name }}"><i class="ri-delete-bin-line"></i></button>
                    </td>
                </tr>
            @empty
                <tr data-empty><td colspan="5">@include('layouts.partials.empty', ['icon' => 'ri-ruler-2-line', 'title' => 'No units yet'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('layouts.partials.crud-modal', ['id' => 'unitModal', 'title' => 'New unit', 'action' => route('unit.store'), 'fields' => 'unit.fields'])
@endsection
