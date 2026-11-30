@extends('layouts.master')
@section('title', 'Permissions')
@section('content')
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0">Permission</h4>
            <div class="page-title-right">
                <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Permission Management</a></li>
                    <li class="breadcrumb-item active">Permission</li>
                </ol>
            </div>
        </div>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div id="permissionList" class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        <h5 class="card-title mb-0 flex-grow-1">Permissions <span class="badge bg-dark-subtle text-dark ms-1">{{ $data->count() }}</span></h5>
        <div class="search-box" style="min-width:240px">
            <input type="search" class="form-control" placeholder="Search permissions…" data-table-filter="#permTable">
            <i class="ri-search-line search-icon"></i>
        </div>
        <select class="form-select" style="width:auto" id="permGroupFilter">
            <option value="">All groups</option>
            @foreach($groups as $g)<option value="{{ strtolower($g) }}">{{ $g }}</option>@endforeach
        </select>
        @can('Create permission')
        <button class="btn btn-primary" data-create data-action="{{ route('permissions.store') }}" data-title="New permission" data-bs-toggle="modal" data-bs-target="#permModal"><i class="ri-add-line me-1"></i> New permission</button>
        @endcan
    </div>
    <div class="card-body">
        <div class="alert alert-info small mb-3"><i class="ri-information-line me-1"></i>Permissions are what roles are built from. To change who can do what, edit a <a href="{{ route('roles.index') }}">role</a>. Only add a permission here if new code checks for it.</div>
        <div class="table-responsive">
            <table class="table table-centered align-middle table-nowrap mb-0" id="permTable">
                <thead class="table-active">
                    <tr>
                        <th>Name</th>
                        <th>Group</th>
                        <th>Role</th>
                        <th>Date Registered</th>
                        @canany(['Update permission','Delete permission'])<th class="text-end">Actions</th>@endcanany
                    </tr>
                </thead>
                <tbody>
                @forelse ($data as $permission)
                    @php $meta = \App\Support\PermissionMeta::for($permission->name); @endphp
                    <tr data-group="{{ strtolower($permission->title ?: 'Other') }}">
                        <td class="text-wrap">
                            <span class="pm-chip {{ \App\Support\PermissionMeta::chipClass($meta['action']) }} me-1" style="font-size:9.5px;font-weight:800;text-transform:uppercase;padding:2px 7px;border-radius:5px">{{ $meta['action'] }}</span>
                            <span class="fw-semibold">{{ $permission->name }}</span>
                            <div class="small text-muted">{{ $meta['desc'] }}</div>
                        </td>
                        <td>{{ $permission->title ?: 'Other' }}</td>
                        <td class="text-wrap">
                            @forelse ($permission->roles as $r)
                                <a href="{{ route('roles.show', $r->id) }}" class="badge bg-{{ role_color($r->badge) }}-subtle text-{{ role_color($r->badge) }} fs-7 m-1">{{ $r->name }}</a>
                            @empty
                                <span class="small text-muted">Not used by any role</span>
                            @endforelse
                        </td>
                        <td class="small">{{ $permission->created_at?->format('Y-m-d') }}</td>
                        @canany(['Update permission','Delete permission'])
                        <td class="text-end text-nowrap">
                            @can('Update permission')
                            <button class="btn btn-sm btn-soft-primary" data-edit="{{ json_encode($permission->only(['name', 'title'])) }}" data-action="{{ route('permissions.update', $permission->id) }}" data-title="Edit permission" data-bs-toggle="modal" data-bs-target="#permModal"><i class="ri-pencil-line"></i></button>
                            @endcan
                            @can('Delete permission')
                            <button class="btn btn-sm btn-soft-danger" data-delete-url="{{ route('permissions.destroy', $permission->id) }}" data-name="{{ $permission->name }}" data-confirm-text="Roles that use it will lose it, and any screen that checks for it will be hidden from everyone except Super Admin."><i class="ri-delete-bin-line"></i></button>
                            @endcan
                        </td>
                        @endcanany
                    </tr>
                @empty
                    <tr data-empty><td colspan="5" class="text-center text-muted py-4">No results found</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<style>
.pm-chip-view{background:#e0f2fe;color:#0369a1} .pm-chip-create{background:#dcfce7;color:#15803d}
.pm-chip-edit{background:#fef9c3;color:#a16207} .pm-chip-manage{background:#ede9fe;color:#6d28d9}
.pm-chip-delete{background:#fee2e2;color:#b91c1c} .pm-chip-approve{background:#cffafe;color:#0e7490}
.pm-chip-money{background:#fae8ff;color:#a21caf} .pm-chip-other{background:#e2e8f0;color:#475569}
</style>
@include('layouts.partials.crud-modal', ['id' => 'permModal', 'title' => 'New permission', 'action' => route('permissions.store'), 'fields' => 'permissions.fields'])
@endsection

@push('scripts')
<script>
document.getElementById('permGroupFilter')?.addEventListener('change', function () {
    const g = this.value;
    document.querySelectorAll('#permTable tbody tr[data-group]').forEach(tr => { tr.hidden = !!g && tr.dataset.group !== g; });
});
</script>
@endpush
