@extends('layouts.master')
@section('title', 'Orders')

@section('content')
@php
    $tabs = ['all' => ['All', $stats['all']], 'pending' => ['Pending', $stats['pending']], 'processing' => ['Processing', $stats['processing']], 'shipped' => ['Shipped', $stats['shipped']], 'delivered' => ['Delivered', $stats['delivered']], 'cancelled' => ['Cancelled', $stats['cancelled']]];
    $activeTab = request('status', 'all');
@endphp

@include('layouts.partials.hero', [
    'title' => 'Orders',
    'subtitle' => 'Search, filter and fulfil customer orders. Click an order to update its status or confirm payment.',
    'icon' => 'ri-shopping-bag-3-line',
    'pills' => ['<i class="ri-money-dollar-circle-line"></i> Paid revenue ' . money($stats['revenue']), '<i class="ri-time-line"></i> ' . $stats['unpaid'] . ' awaiting payment'],
    'actions' => '<a href="' . route('orders.export', request()->query()) . '" class="cb-hero-btn"><i class="ri-file-excel-2-line"></i> Export</a>',
])

<div class="cb-card">
    <div class="cb-card-header">
        <div class="term-chips">
            @foreach($tabs as $key => [$text, $count])
                <a href="{{ route('orders.index', array_merge(request()->except('page', 'status'), $key === 'all' ? [] : ['status' => $key])) }}" class="term-chip {{ $activeTab === $key ? 'active' : '' }}">{{ $text }} <span class="opacity-75">({{ $count }})</span></a>
            @endforeach
        </div>
    </div>
    <form class="cb-toolbar" method="GET">
        @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <div class="cb-search"><i class="ri-search-line"></i><input type="search" name="q" value="{{ request('q') }}" placeholder="Order no., name, email or phone"></div>
        <select name="payment_status" class="cb-select" onchange="this.form.submit()">
            <option value="all">Any payment</option>
            @foreach(\App\Models\Order::PAYMENT_STATUSES as $k => $m)<option value="{{ $k }}" @selected(request('payment_status') === $k)>{{ $m['label'] }}</option>@endforeach
        </select>
        <select name="payment_method" class="cb-select" onchange="this.form.submit()">
            <option value="all">Any method</option>
            @foreach(\App\Models\Order::PAYMENT_METHODS as $k => $v)<option value="{{ $k }}" @selected(request('payment_method') === $k)>{{ $v }}</option>@endforeach
        </select>
        <input type="date" name="start_date" class="cb-select" value="{{ request('start_date') }}" title="From">
        <input type="date" name="end_date" class="cb-select" value="{{ request('end_date') }}" title="To">
        <select name="sort" class="cb-select" onchange="this.form.submit()">
            @foreach(['newest' => 'Newest first', 'oldest' => 'Oldest first', 'highest' => 'Highest total', 'lowest' => 'Lowest total'] as $k => $v)<option value="{{ $k }}" @selected(request('sort', 'newest') === $k)>{{ $v }}</option>@endforeach
        </select>
        <button class="action-btn btn-primary-cb"><i class="ri-filter-3-line"></i> Filter</button>
        @if(request()->hasAny(['q', 'payment_status', 'payment_method', 'start_date', 'end_date', 'sort']))<a href="{{ route('orders.index', request()->only('status')) }}" class="action-btn btn-more">Reset</a>@endif
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Order</th><th>Customer</th><th>Items</th><th class="text-end">Total</th><th>Payment</th><th>Status</th><th>Placed</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                <tr data-order="{{ $order->id }}">
                    <td><a href="{{ route('orders.show', $order) }}" class="fw-semibold">{{ $order->reference }}</a></td>
                    <td>
                        <div class="fw-medium">{{ $order->customer_name }}</div>
                        <div class="small text-muted">{{ $order->customer_email }}@if($order->phone) · {{ $order->phone }}@endif</div>
                    </td>
                    <td>{{ $order->items_count }}</td>
                    <td class="text-end money fw-semibold">{{ money($order->total) }}@if($order->isForeignCurrency())<div class="small text-muted fw-normal">{{ \App\Support\Store::format($order->chargeAmount(), $order->charge_currency) }}</div>@endif</td>
                    <td>
                        <span class="js-pay">@include('layouts.partials.status-pill', ['color' => $order->payment_status_color, 'label' => $order->payment_status_label])</span>
                        <div class="small text-muted mt-1">{{ $order->payment_method_label }}</div>
                    </td>
                    <td>
                        <select class="form-select form-select-sm js-status" style="min-width:130px" data-url="{{ route('orders.status', $order) }}" data-current="{{ $order->status }}" aria-label="Order status">
                            @foreach(\App\Models\Order::STATUSES as $k => $m)<option value="{{ $k }}" @selected($order->status === $k)>{{ $m['label'] }}</option>@endforeach
                        </select>
                    </td>
                    <td class="small text-muted">{{ $order->created_at->format('d M Y') }}<div>{{ $order->created_at->format('H:i') }}</div></td>
                    <td class="text-end">
                        <a href="{{ route('orders.show', $order) }}" class="action-btn btn-open"><i class="ri-eye-line"></i> View</a>
                        <a href="{{ route('orders.invoice', $order) }}" target="_blank" class="action-btn btn-more" title="Invoice"><i class="ri-printer-line"></i></a>
                    </td>
                </tr>
            @empty
                <tr data-empty><td colspan="8">@include('layouts.partials.empty', ['icon' => 'ri-shopping-bag-3-line', 'title' => 'No orders found', 'text' => request()->hasAny(['q', 'status', 'payment_status']) ? 'Try clearing the filters.' : 'Orders placed in your shop will appear here.'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
        <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</small>
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.js-status').forEach(function (sel) {
    sel.addEventListener('change', function () {
        var to = sel.value, from = sel.dataset.current, label = sel.options[sel.selectedIndex].text;
        var releasing = ['cancelled', 'failed', 'refunded'].indexOf(to) > -1;
        Lola.confirm({
            title: 'Mark order as ' + label + '?',
            text: releasing ? 'Items will be returned to stock.' : '',
            icon: 'question', confirmButtonColor: '#0d9488', confirmButtonText: 'Update'
        }).then(function (ok) {
            if (!ok) { sel.value = from; return; }
            sel.disabled = true;
            Lola.request(sel.dataset.url, 'PATCH', { status: to }).then(function (d) {
                sel.dataset.current = to;
                var pay = sel.closest('tr').querySelector('.js-pay');
                if (pay) pay.innerHTML = '<span class="badge bg-' + d.payment_color + '-subtle text-' + d.payment_color + ' status-badge">' + d.payment_label + '</span>';
                Lola.toast('success', d.message);
            }).catch(function (e) { sel.value = from; Lola.toast('error', e.message); })
              .finally(function () { sel.disabled = false; });
        });
    });
});
</script>
@endpush
