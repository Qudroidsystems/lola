@extends('layouts.master')
@section('title', 'Customers')

@section('content')
@include('layouts.partials.hero', [
    'title' => 'Customers',
    'subtitle' => 'People who created an account in your shop (email or Google). Staff accounts are managed under Staff & access.',
    'icon' => 'ri-user-heart-line',
])

<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Total customers', 'value' => number_format($stats['total']), 'icon' => 'ri-group-line', 'accent' => 'teal'])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Joined this month', 'value' => number_format($stats['this_month']), 'icon' => 'ri-user-add-line', 'accent' => 'sky'])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Have ordered', 'value' => number_format($stats['buyers']), 'icon' => 'ri-shopping-bag-3-line', 'accent' => 'green', 'hint' => $stats['total'] ? round($stats['buyers'] / $stats['total'] * 100) . '% of customers' : null])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Signed up with Google', 'value' => number_format($stats['google']), 'icon' => 'ri-google-line', 'accent' => 'rose'])</div>
</div>

<div class="cb-card">
    <form class="cb-toolbar" method="GET">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email or phone"></div>
        <select name="filter" class="cb-select" onchange="this.form.submit()">
            <option value="">Everyone</option>
            <option value="buyers" @selected(request('filter') === 'buyers')>Have ordered</option>
            <option value="google" @selected(request('filter') === 'google')>Google sign-ups</option>
        </select>
        <select name="sort" class="cb-select" onchange="this.form.submit()">
            @foreach(['newest' => 'Newest', 'spent' => 'Top spenders', 'orders' => 'Most orders', 'name' => 'Name A–Z'] as $k => $v)<option value="{{ $k }}" @selected(request('sort', 'newest') === $k)>{{ $v }}</option>@endforeach
        </select>
        <button class="action-btn btn-primary-cb"><i class="ri-search-line"></i> Search</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Customer</th><th>Phone</th><th class="text-center">Orders</th><th class="text-end">Total spent</th><th>Last order</th><th>Joined</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($customers as $u)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if($u->avatar_url)<img src="{{ $u->avatar_url }}" class="rounded-circle" width="38" height="38" alt="">
                            @else<span class="avatar-xs"><span class="avatar-title rounded-circle bg-primary-subtle text-primary fw-semibold">{{ $u->initials }}</span></span>@endif
                            <div><a href="{{ route('shop-customers.show', $u) }}" class="fw-semibold text-body">{{ $u->name }}</a> @if($u->google_id)<i class="ri-google-fill text-danger" title="Google account"></i>@endif<div class="small text-muted">{{ $u->email }}</div></div>
                        </div>
                    </td>
                    <td>{{ $u->phone ?? '—' }}</td>
                    <td class="text-center">{{ $u->orders_count }}</td>
                    <td class="text-end money fw-semibold">{{ money($u->spent ?? 0) }}</td>
                    <td class="small text-muted">{{ $u->last_order_at ? \Carbon\Carbon::parse($u->last_order_at)->diffForHumans() : '—' }}</td>
                    <td class="small text-muted">{{ $u->created_at?->format('d M Y') }}</td>
                    <td>@if($u->is_active ?? true)<span class="badge bg-success-subtle text-success status-badge">Active</span>@else<span class="badge bg-danger-subtle text-danger status-badge">Disabled</span>@endif</td>
                    <td class="text-end"><a href="{{ route('shop-customers.show', $u) }}" class="action-btn btn-open"><i class="ri-eye-line"></i> View</a></td>
                </tr>
            @empty
                <tr data-empty><td colspan="8">@include('layouts.partials.empty', ['icon' => 'ri-user-heart-line', 'title' => 'No customers found', 'text' => 'Shoppers appear here once they create an account.'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())<div class="p-3 border-top">{{ $customers->links() }}</div>@endif
</div>
@endsection
