{{-- Shared header for users.overview / users.settings: avatar, name, roles, and the tab nav. --}}
@php
    $isMe = $user->id === auth()->id();
    $canManage = auth()->user()->can('Update user') && (!$user->isSuperAdmin() || auth()->user()->isSuperAdmin());
    $canEdit = $isMe || $canManage;
@endphp
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0">{{ $heading }} - {{ $user->name }}</h4>
            <div class="page-title-right">
                <ol class="breadcrumb m-0">
                    @can('View user')<li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>@endcan
                    <li class="breadcrumb-item active">{{ $heading }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>

@if(!($user->is_active ?? true))
<div class="alert alert-warning"><i class="ri-forbid-line me-1"></i> This account is disabled and cannot sign in.</div>
@endif

<div class="d-flex align-items-center flex-wrap gap-2 mb-4">
    <ul class="nav nav-pills arrow-navtabs nav-secondary gap-2 flex-grow-1" role="tablist">
        @foreach($tabs as $tabId => [$icon, $label])
        <li class="nav-item">
            <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" href="#{{ $tabId }}"><i class="{{ $icon }} me-1"></i> {{ $label }}</a>
        </li>
        @endforeach
    </ul>
    <div class="flex-shrink-0 ms-auto d-flex gap-2">
        @if($heading === 'Overview' && $canEdit)
        <a href="{{ route('users.settings', $user->id) }}" class="btn btn-primary"><i class="ri-settings-3-line me-1"></i> Edit profile</a>
        @elseif($heading !== 'Overview')
        <a href="{{ route('users.show', $user->id) }}" class="btn btn-soft-primary"><i class="ri-user-line me-1"></i> Overview</a>
        @endif
        @can('View user')
        <a href="{{ route('users.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left me-1"></i> Back to Users</a>
        @endcan
    </div>
</div>

@once
@push('styles')
<style>
.timeline { position:relative; padding-left:40px; }
.timeline::before { content:''; position:absolute; left:18px; top:0; bottom:0; width:4px; background:var(--bs-border-color,#e9ecef); }
.timeline-item { position:relative; margin-bottom:30px; }
.timeline-item::before { content:''; position:absolute; left:-24px; top:8px; width:12px; height:12px; border-radius:50%; background:#4e73df; border:3px solid #fff; box-shadow:0 0 0 4px #e3e8ff; }
.timeline-date { font-size:.85rem; color:#6c757d; margin-bottom:5px; }
.timeline-content h6 { margin:0 0 5px 0; }
.avatar-xxl { width:150px; height:150px; }
.avatar-xxl img { width:100%; height:100%; object-fit:cover; }
.profile-perm { display:inline-flex; align-items:center; gap:5px; font-size:12px; padding:4px 10px; border-radius:20px; background:var(--bs-tertiary-bg,#f1f5f9); margin:0 6px 6px 0; }
.profile-perm i { color:#16a34a; }
</style>
@endpush
@endonce
