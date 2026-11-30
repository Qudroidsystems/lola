@extends('layouts.master')
@section('title', 'Staff users')
@section('content')
@include('layouts.partials.hero', [
    'title' => 'Staff users', 'icon' => 'ri-shield-user-line',
    'subtitle' => 'People who can sign in to this admin area at ' . route('admin.login') . '. Shoppers are under Customers.',
    'actions' => auth()->user()->can('user-create') ? '<button class="cb-hero-btn" data-bs-toggle="modal" data-bs-target="#newUserModal"><i class="ri-user-add-line"></i> Add staff</button>' : '',
])
<div class="cb-card">
    <form class="cb-toolbar" method="GET">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" name="q" value="{{ request('q') }}" placeholder="Name or email"></div>
        <select name="role" class="cb-select" onchange="this.form.submit()">
            <option value="">All roles</option>
            @foreach($roles as $r)<option value="{{ $r->name }}" @selected(request('role') === $r->name)>{{ $r->name }}</option>@endforeach
        </select>
        <span class="cb-count ms-auto">{{ $users->total() }} staff</span>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Name</th><th>Roles</th><th>Last sign in</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($users as $u)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if($u->avatar_url)<img src="{{ $u->avatar_url }}" class="rounded-circle" width="38" height="38" alt="">
                            @else<span class="avatar-xs"><span class="avatar-title rounded-circle bg-primary-subtle text-primary fw-semibold">{{ $u->initials }}</span></span>@endif
                            <div><a href="{{ route('user.overview', $u->id) }}" class="fw-semibold text-body">{{ $u->name }}</a>@if($u->id === auth()->id())<span class="badge bg-light text-body ms-1">You</span>@endif<div class="small text-muted">{{ $u->email }}</div></div>
                        </div>
                    </td>
                    <td>@foreach($u->roles as $r)<span class="badge bg-{{ $r->badge ?: 'primary' }}-subtle text-{{ $r->badge ?: 'primary' }} me-1">{{ $r->name }}</span>@endforeach</td>
                    <td class="small text-muted">{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Never' }}</td>
                    <td>@if($u->is_active ?? true)<span class="badge bg-success-subtle text-success status-badge">Active</span>@else<span class="badge bg-danger-subtle text-danger status-badge">Disabled</span>@endif</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('user.overview', $u->id) }}" class="action-btn btn-open"><i class="ri-pencil-line"></i> Manage</a>
                        @if($u->id !== auth()->id())
                            <button class="action-btn btn-danger-soft" data-delete-url="{{ route('users.destroy', $u->id) }}" data-name="{{ $u->name }}"><i class="ri-delete-bin-line"></i></button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr data-empty><td colspan="5">@include('layouts.partials.empty', ['icon' => 'ri-shield-user-line', 'title' => 'No staff found'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())<div class="p-3 border-top">{{ $users->links() }}</div>@endif
</div>

<div class="modal fade" id="newUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0" method="POST" action="{{ route('users.store') }}">
            @csrf
            <input type="hidden" name="_modal" value="newUserModal">
            <div class="modal-header bg-light p-3"><h5 class="modal-title">Add a staff member</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12"><label class="form-label fw-semibold">Full name *</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
                <div class="col-md-7"><label class="form-label fw-semibold">Email *</label><input type="email" name="email" class="form-control" value="{{ old('email') }}" required></div>
                <div class="col-md-5"><label class="form-label fw-semibold">Phone</label><input name="phone" class="form-control" value="{{ old('phone') }}"></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Password *</label><input type="password" name="password" class="form-control" required autocomplete="new-password"></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Confirm *</label><input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Roles *</label>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($roles as $r)
                            <input type="checkbox" class="btn-check" name="roles[]" value="{{ $r->name }}" id="nr{{ $r->id }}" @checked(in_array($r->name, old('roles', [])))>
                            <label class="btn btn-sm btn-outline-primary rounded-pill" for="nr{{ $r->id }}">{{ $r->name }}</label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create account</button></div>
        </form>
    </div>
</div>
@endsection
