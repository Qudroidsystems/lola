@extends('layouts.master')
@section('title', 'Transactions')

@section('content')
@include('layouts.partials.hero', [
    'title' => 'Transactions',
    'subtitle' => 'Every payment attempt — Paystack, Stripe and manually confirmed bank transfers / pay on delivery.',
    'icon' => 'ri-bank-card-line',
    'actions' => '<a href="' . route('transactions.export', request()->query()) . '" class="cb-hero-btn"><i class="ri-file-excel-2-line"></i> Export</a>',
])

<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Total received', 'value' => money($stats['received']), 'icon' => 'ri-money-dollar-circle-line', 'accent' => 'green', 'hint' => number_format($stats['count']) . ' successful payments'])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'This month', 'value' => money($stats['this_month']), 'icon' => 'ri-calendar-check-line', 'accent' => 'sky'])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Pending / failed', 'value' => $stats['pending'] . ' / ' . $stats['failed'], 'icon' => 'ri-time-line', 'accent' => 'amber', 'hint' => 'Abandoned or unconfirmed attempts'])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Refunded', 'value' => money($stats['refunded']), 'icon' => 'ri-refund-2-line', 'accent' => 'rose'])</div>
</div>

<div class="cb-card">
    <form class="cb-toolbar" method="GET">
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" name="q" value="{{ request('q') }}" placeholder="Reference, order number, customer…"></div>
        <select name="status" class="cb-select" onchange="this.form.submit()">
            <option value="all">All statuses</option>
            @foreach(['success' => 'Successful', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $k => $v)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <select name="method" class="cb-select" onchange="this.form.submit()">
            <option value="all">All methods</option>
            @foreach($methods as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach
        </select>
        <input type="date" name="start_date" class="cb-select" value="{{ request('start_date') }}">
        <input type="date" name="end_date" class="cb-select" value="{{ request('end_date') }}">
        <button class="action-btn btn-primary-cb"><i class="ri-filter-3-line"></i> Filter</button>
        @if(request()->hasAny(['q', 'status', 'method', 'start_date', 'end_date']))<a href="{{ route('transactions.index') }}" class="action-btn btn-more">Reset</a>@endif
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Reference</th><th>Order</th><th>Customer</th><th>Method</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($payments as $p)
                <tr>
                    <td class="small text-muted">{{ $p->created_at->format('d M Y, H:i') }}</td>
                    <td><code class="small">{{ $p->reference ?? $p->transaction_id ?? '—' }}</code>@if($p->transaction_id && $p->reference)<div class="small text-muted">ID {{ $p->transaction_id }}</div>@endif</td>
                    <td>@if($p->order)<a href="{{ route('orders.show', $p->order) }}" class="fw-medium">{{ $p->order->reference }}</a>@else <span class="text-muted">#{{ $p->order_id }}</span>@endif</td>
                    <td>{{ $p->order->customer_name ?? '—' }}<div class="small text-muted">{{ $p->order->customer_email ?? '' }}</div></td>
                    <td>{{ $p->method_label }}@if($p->channel)<div class="small text-muted">{{ ucfirst(str_replace('_', ' ', $p->channel)) }}</div>@endif</td>
                    <td class="text-end money fw-semibold">{{ \App\Support\Store::format($p->amount, $p->currency ?: \App\Support\Store::currency()) }}@if($p->currency && strtoupper($p->currency) !== \App\Support\Store::currency() && $p->base_amount)<div class="small text-muted fw-normal">≈ {{ money($p->base_amount) }}</div>@endif</td>
                    <td>@include('layouts.partials.status-pill', ['color' => $p->status_color, 'label' => ucfirst($p->status)])@if($p->paid_at)<div class="small text-muted mt-1">{{ $p->paid_at->format('d M, H:i') }}</div>@endif</td>
                </tr>
            @empty
                <tr data-empty><td colspan="7">@include('layouts.partials.empty', ['icon' => 'ri-bank-card-line', 'title' => 'No transactions found', 'text' => 'Payments appear here as soon as a customer pays or you confirm a payment on an order.'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($payments->hasPages())<div class="p-3 border-top">{{ $payments->links() }}</div>@endif
</div>
@endsection
