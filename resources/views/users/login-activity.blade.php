@extends('layouts.master')
@section('title', 'Login activity')

@section('content')
@include('layouts.partials.hero', [
    'title' => 'Login activity',
    'subtitle' => 'Every sign-in to the shop and the admin: who it was, whether they are a customer or staff, how they signed in and from which device.',
    'icon' => 'ri-shield-user-line',
])

<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Admin sign-ins (24h)', 'value' => number_format($stats['admin_today']), 'icon' => 'ri-shield-user-line', 'accent' => 'violet'])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Customer sign-ins (24h)', 'value' => number_format($stats['shop_today']), 'icon' => 'ri-user-heart-line', 'accent' => 'teal'])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Wrong passwords (24h)', 'value' => number_format($stats['failed_today']), 'icon' => 'ri-error-warning-line', 'accent' => 'amber'])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Refused (24h)', 'value' => number_format($stats['blocked_today']), 'icon' => 'ri-forbid-line', 'accent' => 'rose', 'hint' => 'Customer at admin login, staff at shop login, or deactivated'])</div>
</div>

<div class="cb-card">
    <form class="cb-toolbar" method="GET">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email or IP address"></div>
        <select name="area" class="cb-select" onchange="this.form.submit()">
            <option value="">Shop &amp; admin</option>
            <option value="admin" @selected(request('area') === 'admin')>Admin sign-ins</option>
            <option value="shop" @selected(request('area') === 'shop')>Shop sign-ins</option>
        </select>
        <select name="status" class="cb-select" onchange="this.form.submit()">
            <option value="">Any result</option>
            @foreach(['success' => 'Signed in', 'failed' => 'Wrong password', 'blocked' => 'Refused', 'logout' => 'Signed out'] as $k => $v)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <button class="action-btn btn-primary-cb"><i class="ri-search-line"></i> Search</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>When</th><th>Who</th><th>Account</th><th>Where</th><th>How</th><th>Result</th><th>Device</th><th>IP</th></tr></thead>
            <tbody>
            @forelse($activities as $a)
                <tr>
                    <td class="text-nowrap"><div>{{ $a->created_at?->format('d M Y, H:i') }}</div><div class="small text-muted">{{ $a->created_at?->diffForHumans() }}</div></td>
                    <td>
                        @if($a->user)
                            <div class="fw-semibold">{{ $a->user->name }}</div>
                        @endif
                        <div class="small text-muted">{{ $a->email ?? $a->user?->email ?? '—' }}</div>
                    </td>
                    <td>
                        @if($a->account === 'admin')
                            <span class="badge bg-primary-subtle text-primary">Admin · {{ $a->user?->roles->first()->name ?? 'Staff' }}</span>
                        @elseif($a->account === 'customer')
                            <span class="badge bg-info-subtle text-info">Customer</span>
                        @else
                            <span class="badge bg-light text-muted">Unknown email</span>
                        @endif
                    </td>
                    <td>{{ $a->area === 'admin' ? 'Admin login' : 'Shop login' }}</td>
                    <td>@if($a->method === 'google')<i class="ri-google-fill text-danger"></i> Google @else<i class="ri-lock-password-line text-muted"></i> Password @endif</td>
                    <td><span class="badge bg-{{ $a->status_color }}-subtle text-{{ $a->status_color }}">{{ $a->status_label }}</span>@if($a->note)<div class="small text-muted">{{ $a->note }}</div>@endif</td>
                    <td class="small">{{ $a->device }}</td>
                    <td class="small text-muted">{{ $a->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="8">@include('layouts.partials.empty', ['icon' => 'ri-shield-user-line', 'title' => 'No sign-ins recorded yet', 'text' => 'Sign-ins are recorded from now on.'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($activities->hasPages())<div class="p-3">{{ $activities->links() }}</div>@endif
</div>
@endsection
