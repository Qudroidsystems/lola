@extends('layouts.master')
@section('title', $user->name)
@section('content')
@include('layouts.partials.hero', [
    'title' => $isSelf ? 'My profile' : $user->name, 'icon' => 'ri-user-settings-line',
    'subtitle' => $user->email,
    'back' => route('users.index'), 'backLabel' => 'Staff users',
    'pills' => array_merge($user->roles->map(fn ($r) => '<i class="ri-shield-check-line"></i> ' . e($r->name))->all(), [
        '<i class="ri-calendar-line"></i> Joined ' . $user->created_at?->format('d M Y'),
        '<i class="ri-login-circle-line"></i> ' . ($user->last_login_at ? 'Last sign in ' . $user->last_login_at->diffForHumans() : 'Never signed in'),
    ]),
])
<div class="row g-3">
    <div class="col-xl-7">
        <form class="cb-card" method="POST" action="{{ route('users.update', $user->id) }}">
            @csrf @method('PUT')
            <div class="cb-card-header"><h5><i class="ri-user-3-line"></i> Details</h5></div>
            <div class="cb-card-body row g-3">
                <div class="col-md-6"><label class="form-label fw-semibold">Full name</label><input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
                <div class="col-12"><label class="form-label fw-semibold">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
                <div class="col-md-6"><label class="form-label fw-semibold">New password</label><input type="password" name="password" class="form-control" autocomplete="new-password" placeholder="Leave blank to keep"></div>
                <div class="col-md-6"><label class="form-label fw-semibold">Confirm new password</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
                @can('user-edit')
                    <div class="col-12">
                        <label class="form-label fw-semibold">Roles</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($roles as $r)
                                <input type="checkbox" class="btn-check" name="roles[]" value="{{ $r->name }}" id="r{{ $r->id }}" @checked($user->hasRole($r->name))>
                                <label class="btn btn-sm btn-outline-primary rounded-pill" for="r{{ $r->id }}">{{ $r->name }}</label>
                            @endforeach
                        </div>
                    </div>
                    @unless($isSelf)
                        <div class="col-12">
                            <input type="hidden" name="is_active" value="0">
                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked($user->is_active ?? true)><label class="form-check-label" for="is_active">Account active (can sign in)</label></div>
                        </div>
                    @endunless
                @endcan
            </div>
            <div class="p-3 border-top text-end"><button class="btn btn-primary"><i class="ri-save-3-line me-1"></i> Save</button></div>
        </form>
    </div>
    <div class="col-xl-5">
        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-key-2-line"></i> What they can do</h5></div>
            <div class="cb-card-body">
                @if($user->hasRole('Super Admin'))
                    <p class="mb-0"><i class="ri-shield-star-line text-warning"></i> <b>Super Admin</b> — full access to everything.</p>
                @else
                    @forelse($user->getAllPermissions()->sortBy('name') as $p)
                        <span class="badge bg-light text-body border me-1 mb-1">{{ $p->name }}</span>
                    @empty
                        <p class="text-muted small mb-0">No permissions beyond the basic admin area.</p>
                    @endforelse
                @endif
            </div>
        </div>
        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-history-line"></i> Recent order activity</h5></div>
            <div class="cb-card-body">
                @forelse($activity as $a)
                    <div class="kv"><span>{{ ucfirst($a->status) }} · @if($a->order)<a href="{{ route('orders.show', $a->order_id) }}">{{ $a->order->order_number }}</a>@endif</span><span class="small text-muted">{{ $a->created_at->diffForHumans() }}</span></div>
                @empty
                    <p class="text-muted small mb-0">No order updates yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
