@extends('layouts.master')
@section('title', 'User Overview')
@section('content')
@include('users.partials.profile-head', ['heading' => 'Overview', 'tabs' => [
    'personalDetails'  => ['ri-user-line', 'Profile & Details'],
    'rolesAccess'      => ['ri-shield-keyhole-line', 'Roles & Access'],
    'activityTimeline' => ['ri-history-line', 'Activity Timeline'],
]])

<div class="card">
    <div class="card-body">
        <div class="tab-content">

            <div class="tab-pane active" id="personalDetails" role="tabpanel">
                @include('users.partials.profile-avatar')
                <div class="row g-3">
                    <div class="col-12"><h5 class="mb-3 border-bottom pb-2">Personal Information</h5></div>
                    @foreach([
                        'First Name'     => $userbio?->firstname,
                        'Last Name'      => $userbio?->lastname,
                        'Other Names'    => $userbio?->othernames,
                        'Phone'          => $userbio?->phone ?? $user->phone,
                        'Gender'         => $userbio?->gender ? ucfirst($userbio->gender) : null,
                        'Marital Status' => $userbio?->maritalstatus ? ucfirst($userbio->maritalstatus) : null,
                        'Nationality'    => $userbio?->nationality,
                        'Date of Birth'  => $userbio?->dob ? \Illuminate\Support\Carbon::parse($userbio->dob)->format('d M Y') : null,
                    ] as $label => $value)
                    <div class="col-md-6">
                        <label class="form-label">{{ $label }}</label>
                        <input type="text" class="form-control" value="{{ $value ?: 'N/A' }}" readonly>
                    </div>
                    @endforeach
                    <div class="col-12">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" rows="3" readonly>{{ $userbio?->address ?: 'N/A' }}</textarea>
                    </div>
                </div>
            </div>

            <div class="tab-pane" id="rolesAccess" role="tabpanel">
                @if($user->isSuperAdmin())
                <div class="alert alert-info"><i class="ri-vip-crown-line me-1"></i> Super Admin has full access to everything, whatever is listed below.</div>
                @endif
                @forelse($user->roles as $role)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex align-items-center mb-2">
                        <h6 class="mb-0 flex-grow-1"><span class="badge bg-{{ role_color($role->badge) }} me-2">{{ $role->name }}</span>{{ $role->permissions->count() }} permission(s)</h6>
                        @can('View role')<a href="{{ route('roles.show', $role->id) }}" class="small">View role →</a>@endcan
                    </div>
                    @foreach($role->permissions->sortBy('name') as $p)
                        <span class="profile-perm" title="{{ \App\Support\PermissionMeta::for($p->name)['desc'] }}"><i class="ri-check-line"></i>{{ $p->name }}</span>
                    @endforeach
                </div>
                @empty
                <div class="text-center text-muted py-5"><i class="ri-shield-line fs-1 d-block mb-2"></i>This user has no role, so they can't open any admin page.</div>
                @endforelse
            </div>

            <div class="tab-pane" id="activityTimeline" role="tabpanel">
                <h5 class="mb-4">Account Activity Timeline</h5>
                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-date">{{ $user->last_login_at ? \Illuminate\Support\Carbon::parse($user->last_login_at)->format('d M Y, H:i') : '—' }}</div>
                        <div class="timeline-content">
                            <h6>Last Sign In</h6>
                            <p class="text-muted mb-0">{{ $user->last_login_at ? \Illuminate\Support\Carbon::parse($user->last_login_at)->diffForHumans() : 'Has not signed in yet' }}</p>
                        </div>
                    </div>
                    @foreach($activity as $a)
                    <div class="timeline-item">
                        <div class="timeline-date">{{ $a->created_at?->format('d M Y, H:i') }}</div>
                        <div class="timeline-content">
                            <h6>Order {{ $a->order?->order_number ?? '#'.$a->order_id }} → {{ ucfirst(str_replace('_', ' ', $a->status)) }}</h6>
                            @if($a->note)<p class="text-muted mb-0">{{ $a->note }}</p>@endif
                            @if($a->order && auth()->user()->can('View orders'))<a href="{{ route('orders.show', $a->order_id) }}" class="small">Open order</a>@endif
                        </div>
                    </div>
                    @endforeach
                    @if($userbio?->updated_at)
                    <div class="timeline-item">
                        <div class="timeline-date">{{ $userbio->updated_at->format('d M Y') }}</div>
                        <div class="timeline-content"><h6>Profile Updated</h6><p class="text-muted mb-0">Personal information was last modified</p></div>
                    </div>
                    @endif
                    @if($user->email_verified_at)
                    <div class="timeline-item">
                        <div class="timeline-date">{{ \Illuminate\Support\Carbon::parse($user->email_verified_at)->format('d M Y') }}</div>
                        <div class="timeline-content"><h6>Email Verified</h6><p class="text-muted mb-0">Email address was confirmed</p></div>
                    </div>
                    @endif
                    <div class="timeline-item">
                        <div class="timeline-date">{{ $user->created_at?->format('d M Y') }}</div>
                        <div class="timeline-content"><h6>Account Created</h6><p class="text-muted mb-0">{{ $user->google_id ? 'Signed up with Google' : 'Account was registered' }}</p></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
