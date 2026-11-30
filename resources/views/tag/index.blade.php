@extends('layouts.master')
@section('title', 'Tags')
@section('content')
@include('layouts.partials.hero', [
    'title' => 'Tags', 'icon' => 'ri-price-tag-3-line',
    'subtitle' => 'Labels that help shoppers filter products (e.g. Summer, Bridal, Gold).',
    'actions' => '<button class="cb-hero-btn" data-create data-action="' . route('tag.store') . '" data-title="New tag" data-bs-toggle="modal" data-bs-target="#tagModal"><i class="ri-add-line"></i> New tag</button>',
])
<div class="cb-card">
    <div class="cb-toolbar">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" data-table-filter="#tagTable" placeholder="Search tags"></div>
        <span class="cb-count ms-auto">{{ $tags->count() }} tags</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tagTable">
            <thead class="table-light"><tr><th>Name</th><th class="text-center">Products</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($tags as $t)
                <tr>
                    <td class="fw-semibold">{{ $t->name }}</td>
                    <td class="text-center">{{ $t->products_count }}</td>
                    <td class="small text-muted">{{ $t->created_at?->format('d M Y') }}</td>
                    <td class="text-end text-nowrap">
                        <button class="action-btn btn-open" data-edit="{{ json_encode(['name' => $t->name]) }}" data-action="{{ route('tag.update', $t) }}" data-title="Edit tag" data-bs-toggle="modal" data-bs-target="#tagModal"><i class="ri-pencil-line"></i> Edit</button>
                        <button class="action-btn btn-danger-soft" data-delete-url="{{ route('tag.destroy', $t) }}" data-name="{{ $t->name }}"><i class="ri-delete-bin-line"></i></button>
                    </td>
                </tr>
            @empty
                <tr data-empty><td colspan="4">@include('layouts.partials.empty', ['icon' => 'ri-price-tag-3-line', 'title' => 'No tags yet', 'text' => 'Create tags to group products.'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('layouts.partials.crud-modal', ['id' => 'tagModal', 'title' => 'New tag', 'action' => route('tag.store'), 'fields' => 'tag.fields'])
@endsection
