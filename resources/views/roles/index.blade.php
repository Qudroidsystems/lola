@extends('layouts.master')
@section('title', 'Roles')
@section('content')
@include('layouts.partials.hero', [
    'title' => 'Roles', 'icon' => 'ri-shield-keyhole-line',
    'subtitle' => 'Bundle permissions into roles, then give roles to staff. Super Admin always has full access.',
    'actions' => auth()->user()->can('role-create') ? '<button class="cb-hero-btn" data-bs-toggle="modal" data-bs-target="#roleModal"><i class="ri-add-line"></i> New role</button>' : '',
])
<div class="row g-3">
    @forelse($roles as $r)
        <div class="col-xl-4 col-md-6">
            <div class="cb-card h-100 mb-0">
                <div class="cb-card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="mb-1">{{ $r->name }}</h5>
                            <div class="small text-muted">{{ $r->users_count }} {{ \Illuminate\Support\Str::plural('user', $r->users_count) }} · {{ $r->name === 'Super Admin' ? 'all' : $r->permissions_count }} permissions</div>
                        </div>
                        <span class="avatar-sm"><span class="avatar-title rounded-3 bg-{{ $r->badge ?: 'primary' }}-subtle text-{{ $r->badge ?: 'primary' }} fs-4"><i class="ri-shield-user-line"></i></span></span>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('roles.show', $r->id) }}" class="action-btn btn-open"><i class="ri-settings-3-line"></i> Manage</a>
                        @if($r->name !== 'Super Admin' && auth()->user()->can('role-delete'))
                            <button class="action-btn btn-danger-soft" data-delete-url="{{ route('roles.destroy', $r->id) }}" data-name="role {{ $r->name }}" data-row><i class="ri-delete-bin-line"></i></button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">@include('layouts.partials.empty', ['icon' => 'ri-shield-keyhole-line', 'title' => 'No roles yet'])</div>
    @endforelse
</div>

<div class="modal fade" id="roleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <form class="modal-content border-0" method="POST" action="{{ route('roles.store') }}">
            @csrf
            <input type="hidden" name="_modal" value="roleModal">
            <div class="modal-header bg-light p-3"><h5 class="modal-title">New role</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-8"><label class="form-label fw-semibold">Role name *</label><input name="name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. Store manager"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Colour</label>
                        <select name="badge" class="form-select">@foreach(['primary', 'success', 'info', 'warning', 'danger', 'secondary'] as $c)<option value="{{ $c }}">{{ ucfirst($c) }}</option>@endforeach</select>
                    </div>
                </div>
                @include('roles.partials-permissions', ['checked' => old('permission', []), 'prefix' => 'np'])
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create role</button></div>
        </form>
    </div>
</div>
@endsection
