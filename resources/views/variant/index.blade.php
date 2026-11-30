@extends('layouts.master')
@section('title', 'Variants')
@section('content')
@include('layouts.partials.hero', [
    'title' => 'Variants', 'icon' => 'ri-palette-line',
    'subtitle' => 'Option groups such as Size, Colour or Metal, and their values.',
    'actions' => '<button class="cb-hero-btn" data-create data-action="' . route('variant.store') . '" data-title="New variant" data-bs-toggle="modal" data-bs-target="#variantModal"><i class="ri-add-line"></i> New variant</button>',
])
<div class="cb-card">
    <div class="cb-toolbar">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" data-table-filter="#variantTable" placeholder="Search"></div>
        <span class="cb-count ms-auto">{{ $variations->count() }} variants</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="variantTable">
            <thead class="table-light"><tr><th>Variant</th><th>Options</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($variations as $v)
                <tr>
                    <td class="fw-semibold">{{ $v->name }}</td>
                    <td>@foreach($v->values as $val)<span class="badge bg-light text-body border me-1 mb-1">{{ $val->value }}</span>@endforeach</td>
                    <td class="text-end text-nowrap">
                        <button class="action-btn btn-open" data-edit="{{ json_encode(['name' => $v->name, 'values' => $v->values->pluck('value')->implode(', ')]) }}" data-action="{{ route('variant.update', $v) }}" data-title="Edit variant" data-bs-toggle="modal" data-bs-target="#variantModal"><i class="ri-pencil-line"></i> Edit</button>
                        <button class="action-btn btn-danger-soft" data-delete-url="{{ route('variant.destroy', $v) }}" data-name="{{ $v->name }}"><i class="ri-delete-bin-line"></i></button>
                    </td>
                </tr>
            @empty
                <tr data-empty><td colspan="3">@include('layouts.partials.empty', ['icon' => 'ri-palette-line', 'title' => 'No variants yet'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('layouts.partials.crud-modal', ['id' => 'variantModal', 'title' => 'New variant', 'action' => route('variant.store'), 'fields' => 'variant.fields'])
@endsection
