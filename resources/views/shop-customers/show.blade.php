@extends('layouts.master')
@section('title', $user->name)

@section('content')
@include('layouts.partials.hero', [
    'title' => $user->name,
    'subtitle' => $user->email . ($user->phone ? ' · ' . $user->phone : ''),
    'icon' => 'ri-user-3-line',
    'back' => route('shop-customers.index'),
    'backLabel' => 'Customers',
    'pills' => array_filter([
        '<i class="ri-calendar-line"></i> Joined ' . $user->created_at?->format('d M Y'),
        $user->google_id ? '<i class="ri-google-line"></i> Google account' : null,
        $user->last_login_at ? '<i class="ri-login-circle-line"></i> Last seen ' . $user->last_login_at->diffForHumans() : null,
    ]),
    'actions' => '<a href="mailto:' . e($user->email) . '" class="cb-hero-btn"><i class="ri-mail-send-line"></i> Email</a>',
])

<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">@include('layouts.partials.stat', ['label' => 'Orders', 'value' => $stats['orders'], 'icon' => 'ri-shopping-bag-3-line', 'accent' => 'sky'])</div>
    <div class="col-md-3 col-6">@include('layouts.partials.stat', ['label' => 'Total spent', 'value' => money($stats['spent']), 'icon' => 'ri-money-dollar-circle-line', 'accent' => 'green'])</div>
    <div class="col-md-3 col-6">@include('layouts.partials.stat', ['label' => 'Avg. order', 'value' => money($stats['aov'] ?? 0), 'icon' => 'ri-scales-3-line', 'accent' => 'violet'])</div>
    <div class="col-md-3 col-6">@include('layouts.partials.stat', ['label' => 'Last order', 'value' => $stats['last'] ? \Carbon\Carbon::parse($stats['last'])->format('d M Y') : '—', 'icon' => 'ri-time-line', 'accent' => 'amber'])</div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-shopping-bag-3-line"></i> Order history</h5></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Order</th><th>Date</th><th>Items</th><th class="text-end">Total</th><th>Payment</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($orders as $o)
                        <tr>
                            <td><a href="{{ route('orders.show', $o) }}" class="fw-semibold">{{ $o->reference }}</a></td>
                            <td class="small text-muted">{{ $o->created_at->format('d M Y') }}</td>
                            <td>{{ $o->items_count }}</td>
                            <td class="text-end money">{{ money($o->total) }}</td>
                            <td>@include('layouts.partials.status-pill', ['color' => $o->payment_status_color, 'label' => $o->payment_status_label])</td>
                            <td>@include('layouts.partials.status-pill', ['color' => $o->status_color, 'label' => $o->status_label])</td>
                        </tr>
                    @empty
                        <tr data-empty><td colspan="6" class="text-center text-muted py-4">No orders yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($orders->hasPages())<div class="p-3 border-top">{{ $orders->links() }}</div>@endif
        </div>
    </div>
    <div class="col-xl-4">
        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-map-pin-line"></i> Saved address</h5></div>
            <div class="cb-card-body">
                @if($billing)
                    <div>{{ $billing->street }}</div>
                    <div>{{ collect([$billing->city, $billing->state, $billing->zip])->filter()->implode(', ') }}</div>
                    <div>{{ $billing->phone }}</div>
                @else
                    <p class="text-muted small mb-0">No saved address.</p>
                @endif
            </div>
        </div>
        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-shield-user-line"></i> Account</h5></div>
            <div class="cb-card-body">
                <p class="small text-muted">Disabling an account signs the customer out and stops them signing in. Their orders are kept.</p>
                <form method="POST" action="{{ route('shop-customers.toggle', $user) }}" data-confirm="{{ ($user->is_active ?? true) ? 'Disable this customer account?' : 'Re-activate this customer?' }}">
                    @csrf @method('PATCH')
                    @if($user->is_active ?? true)
                        <button class="btn btn-soft-danger w-100"><i class="ri-user-unfollow-line"></i> Disable account</button>
                    @else
                        <button class="btn btn-soft-success w-100"><i class="ri-user-follow-line"></i> Re-activate account</button>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
