@extends('layouts.master')
@section('title', 'Permissions')
@section('content')
@include('layouts.partials.hero', [
    'title' => 'Permissions', 'icon' => 'ri-key-2-line',
    'subtitle' => 'Individual abilities that roles are built from.',
    'actions' => auth()->user()->can('permission-create') ? '<button class="cb-hero-btn" data-create data-action="' . route('permissions.store') . '" data-title="New permission" data-bs-toggle="modal" data-bs-target="#permModal"><i class="ri-add-line"></i> New permission</button>' : '',
])
<div class="cb-card">
    <div class="cb-toolbar">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" data-table-filter="#permTable" placeholder="Search permissions"></div>
        <span class="cb-count ms-auto">{{ $permissions->count() }} permissions</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="permTable">
            <thead class="table-light"><tr><th>Permission</th><th>Group</th><th>Used by roles</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($permissions as $p)
                <tr>
                    <td><code>{{ $p->name }}</code></td>
                    <td class="text-capitalize small">{{ $p->title ?: \Illuminate\Support\Str::before($p->name, '-') }}</td>
                    <td>@foreach($p->roles as $r)<span class="badge bg-light text-body border me-1">{{ $r->name }}</span>@endforeach @if(!$p->roles_count)<span class="small text-muted">—</span>@endif</td>
                    <td class="text-end text-nowrap">
                        <button class="action-btn btn-open" data-edit="{{ json_encode($p->only(['name', 'title'])) }}" data-action="{{ route('permissions.update', $p->id) }}" data-title="Edit permission" data-bs-toggle="modal" data-bs-target="#permModal"><i class="ri-pencil-line"></i> Edit</button>
                        <button class="action-btn btn-danger-soft" data-delete-url="{{ route('permissions.destroy', $p->id) }}" data-name="{{ $p->name }}"><i class="ri-delete-bin-line"></i></button>
                    </td>
                </tr>
            @empty
                <tr data-empty><td colspan="4">@include('layouts.partials.empty', ['icon' => 'ri-key-2-line', 'title' => 'No permissions'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('layouts.partials.crud-modal', ['id' => 'permModal', 'title' => 'New permission', 'action' => route('permissions.store'), 'fields' => 'permissions.fields'])
@endsection
