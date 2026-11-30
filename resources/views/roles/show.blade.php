@extends('layouts.master')
@section('title', 'Role: ' . $role->name)
@section('content')
@include('layouts.partials.hero', [
    'title' => $role->name, 'icon' => 'ri-shield-keyhole-line',
    'subtitle' => $role->name === 'Super Admin' ? 'Super Admins can do everything regardless of the boxes below.' : 'Tick what people with this role can do.',
    'back' => route('roles.index'), 'backLabel' => 'Roles',
])
<div class="row g-3">
    <div class="col-xl-8">
        <form class="cb-card" method="POST" action="{{ route('roles.update', $role->id) }}">
            @csrf @method('PUT')
            <div class="cb-card-header"><h5><i class="ri-key-2-line"></i> Permissions</h5></div>
            <div class="cb-card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-8"><label class="form-label fw-semibold">Role name</label><input name="name" class="form-control" value="{{ old('name', $role->name) }}" required @readonly($role->name === 'Super Admin')></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Colour</label>
                        <select name="badge" class="form-select">@foreach(['primary', 'success', 'info', 'warning', 'danger', 'secondary'] as $c)<option value="{{ $c }}" @selected(role_color($role->badge) === $c)>{{ ucfirst($c) }}</option>@endforeach</select>
                    </div>
                </div>
                @include('roles.partials-permissions', ['checked' => old('permission', $role->permissions->pluck('id')->all())])
            </div>
            @can('role-edit')<div class="p-3 border-top text-end"><button class="btn btn-primary"><i class="ri-save-3-line me-1"></i> Save role</button></div>@endcan
        </form>
    </div>
    <div class="col-xl-4">
        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-group-line"></i> People with this role</h5><span class="cb-count">{{ $users->count() }}</span></div>
            <div class="cb-card-body">
                @can('role-updateuserrole')
                    @if($candidates->count())
                        <form method="POST" action="{{ route('roles.updateuserrole') }}" class="d-flex gap-2 mb-3">
                            @csrf
                            <input type="hidden" name="role_id" value="{{ $role->id }}">
                            <select name="user_id" class="form-select form-select-sm" required>
                                <option value="">Add a staff member…</option>
                                @foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->email }})</option>@endforeach
                            </select>
                            <button class="btn btn-sm btn-primary">Add</button>
                        </form>
                    @endif
                @endcan
                @forelse($users as $u)
                    <div class="d-flex align-items-center gap-2 mb-2" data-row>
                        <span class="avatar-xs"><span class="avatar-title rounded-circle bg-primary-subtle text-primary fw-semibold">{{ $u->initials }}</span></span>
                        <div class="min-w-0 flex-grow-1"><a href="{{ route('user.overview', $u->id) }}" class="fw-medium text-body d-block text-truncate">{{ $u->name }}</a><small class="text-muted">{{ $u->email }}</small></div>
                        @can('role-delete')<button class="btn btn-sm btn-ghost-danger" data-delete-url="{{ route('roles.removeuserrole', ['userid' => $u->id, 'roleid' => $role->id]) }}" data-name="{{ $u->name }} from {{ $role->name }}" title="Remove from role"><i class="ri-close-line"></i></button>@endcan
                    </div>
                @empty
                    <p class="text-muted small mb-0">Nobody has this role yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
