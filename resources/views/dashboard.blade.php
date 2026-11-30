@extends('layouts.master')
@section('title', 'Dashboard')

@section('content')
@php
    $c = $summary['current']; $ch = $summary['change'];
    $ranges = ['today' => 'Today', '7d' => '7 days', '30d' => '30 days', 'this_month' => 'This month', '90d' => '90 days', '12m' => '12 months'];
    $currentRange = request('range', '30d');
@endphp

@include('layouts.partials.hero', [
    'title' => 'Good ' . (now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')) . ', ' . \Illuminate\Support\Str::before(auth()->user()->name, ' '),
    'subtitle' => "Here's how " . $storeName . ' is doing — ' . strtolower($label) . ' (' . $from->format('d M') . ' – ' . $to->format('d M Y') . ').',
    'icon' => 'ri-dashboard-2-line',
    'pills' => [
        '<i class="ri-money-dollar-circle-line"></i> All-time revenue ' . money($allTime['revenue']),
        '<i class="ri-shopping-bag-3-line"></i> ' . number_format($allTime['orders']) . ' orders',
        '<i class="ri-user-heart-line"></i> ' . number_format($allTime['customers']) . ' customers',
        '<i class="ri-t-shirt-2-line"></i> ' . number_format($allTime['products']) . ' products',
    ],
    'actions' => '<a href="' . route('orders.index') . '" class="cb-hero-btn"><i class="ri-shopping-bag-3-line"></i> Orders</a><a href="' . route('product.create') . '" class="cb-hero-btn"><i class="ri-add-line"></i> Add product</a>',
])

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="term-chips">
        @foreach($ranges as $key => $text)
            <a href="{{ route('dashboard', ['range' => $key]) }}" class="term-chip {{ $currentRange === $key ? 'active' : '' }}">{{ $text }}</a>
        @endforeach
    </div>
    <form class="d-flex gap-2 align-items-center" method="GET" action="{{ route('dashboard') }}">
        <input type="hidden" name="range" value="custom">
        <input type="date" name="from" class="form-control form-control-sm" value="{{ $from->toDateString() }}" max="{{ now()->toDateString() }}">
        <span class="text-muted small">to</span>
        <input type="date" name="to" class="form-control form-control-sm" value="{{ $to->toDateString() }}" max="{{ now()->toDateString() }}">
        <button class="btn btn-sm btn-primary">Apply</button>
    </form>
</div>

{{-- Attention bar --}}
@if($attention['pending'] || $attention['to_ship'] || $attention['awaiting_pay'] || $attention['low_stock'] || $attention['out_of_stock'])
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="cb-banner warning mb-0 flex-wrap">
            <i class="ri-alarm-warning-line"></i>
            <div class="d-flex flex-wrap gap-3 align-items-center">
                <strong>Needs attention:</strong>
                @if($attention['pending'])<a class="text-reset" href="{{ route('orders.index', ['status' => 'pending']) }}"><b>{{ $attention['pending'] }}</b> new orders</a>@endif
                @if($attention['to_ship'])<a class="text-reset" href="{{ route('orders.index', ['status' => 'processing', 'payment_status' => 'paid']) }}"><b>{{ $attention['to_ship'] }}</b> paid &amp; ready to ship</a>@endif
                @if($attention['awaiting_pay'])<a class="text-reset" href="{{ route('orders.index', ['payment_status' => 'unpaid']) }}"><b>{{ $attention['awaiting_pay'] }}</b> awaiting payment</a>@endif
                @if($attention['low_stock'])<a class="text-reset" href="{{ route('product.index', ['stock' => 'low']) }}"><b>{{ $attention['low_stock'] }}</b> low on stock</a>@endif
                @if($attention['out_of_stock'])<a class="text-reset" href="{{ route('product.index', ['stock' => 'out']) }}"><b>{{ $attention['out_of_stock'] }}</b> out of stock</a>@endif
            </div>
        </div>
    </div>
</div>
@endif

{{-- KPI cards --}}
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Revenue (paid)', 'value' => money($c['revenue']), 'icon' => 'ri-money-dollar-circle-line', 'accent' => 'green', 'change' => $ch['revenue']])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Orders placed', 'value' => number_format($c['orders']), 'icon' => 'ri-shopping-bag-3-line', 'accent' => 'sky', 'change' => $ch['orders'], 'href' => route('orders.index')])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'Average order value', 'value' => money($c['aov']), 'icon' => 'ri-scales-3-line', 'accent' => 'violet', 'change' => $ch['aov']])</div>
    <div class="col-xl-3 col-sm-6">@include('layouts.partials.stat', ['label' => 'New customers', 'value' => number_format($c['customers']), 'icon' => 'ri-user-add-line', 'accent' => 'amber', 'change' => $ch['customers'], 'href' => route('shop-customers.index')])</div>
</div>

<div class="row g-3">
    {{-- Revenue chart --}}
    <div class="col-xl-8">
        <div class="cb-card h-100 mb-0">
            <div class="cb-card-header">
                <h5><i class="ri-line-chart-line"></i> Revenue &amp; orders</h5>
                <div class="d-flex gap-3 small text-muted">
                    <span><b class="text-body">{{ number_format($c['paid_orders']) }}</b> paid orders</span>
                    <span><b class="text-body">{{ number_format($c['items']) }}</b> items sold</span>
                    @if($profit !== null)<span>Gross profit <b class="text-success">{{ money($profit) }}</b></span>@endif
                </div>
            </div>
            <div class="cb-card-body">
                <div id="revenueChart" class="chart-box"></div>
            </div>
        </div>
    </div>

    {{-- Category donut --}}
    <div class="col-xl-4">
        <div class="cb-card h-100 mb-0">
            <div class="cb-card-header"><h5><i class="ri-pie-chart-2-line"></i> Sales by category</h5></div>
            <div class="cb-card-body">
                @if(count($categories['values']))
                    <div id="categoryChart" style="min-height:300px"></div>
                @else
                    @include('layouts.partials.empty', ['icon' => 'ri-pie-chart-2-line', 'title' => 'No paid sales yet', 'text' => 'Category share appears once orders are paid.'])
                @endif
            </div>
        </div>
    </div>

    {{-- Recent orders --}}
    <div class="col-xl-8">
        <div class="cb-card mb-0">
            <div class="cb-card-header">
                <h5><i class="ri-shopping-bag-3-line"></i> Recent orders</h5>
                <a href="{{ route('orders.index') }}" class="action-btn btn-open">View all <i class="ri-arrow-right-line"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-nowrap align-middle mb-0">
                    <thead class="table-light"><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    @forelse($recentOrders as $o)
                        <tr onclick="location.href='{{ route('orders.show', $o) }}'" style="cursor:pointer">
                            <td><a href="{{ route('orders.show', $o) }}" class="fw-semibold">{{ $o->reference }}</a></td>
                            <td><div class="fw-medium">{{ $o->customer_name }}</div><div class="text-muted small">{{ $o->customer_email }}</div></td>
                            <td>{{ $o->items_count }}</td>
                            <td class="money fw-semibold">{{ money($o->total) }}</td>
                            <td>@include('layouts.partials.status-pill', ['color' => $o->payment_status_color, 'label' => $o->payment_status_label])<div class="text-muted small mt-1">{{ $o->payment_method_label }}</div></td>
                            <td>@include('layouts.partials.status-pill', ['color' => $o->status_color, 'label' => $o->status_label])</td>
                            <td class="text-muted small">{{ $o->created_at->format('d M, H:i') }}<div>{{ $o->created_at->diffForHumans() }}</div></td>
                        </tr>
                    @empty
                        <tr data-empty><td colspan="7">@include('layouts.partials.empty', ['icon' => 'ri-shopping-bag-3-line', 'title' => 'No orders yet', 'text' => 'Orders from your shop will show up here.'])</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Order status + payment methods --}}
    <div class="col-xl-4">
        <div class="cb-card mb-3">
            <div class="cb-card-header"><h5><i class="ri-donut-chart-line"></i> Order status</h5><span class="text-muted small">{{ $label }}</span></div>
            <div class="cb-card-body">
                @php $statusTotal = max(1, $statusBreakdown->sum()); @endphp
                @forelse(\App\Models\Order::STATUSES as $key => $meta)
                    @continue(!isset($statusBreakdown[$key]))
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-medium">{{ $meta['label'] }}</span>
                            <span class="text-muted">{{ $statusBreakdown[$key] }} · {{ round($statusBreakdown[$key] / $statusTotal * 100) }}%</span>
                        </div>
                        <div class="progress" style="height:7px"><div class="progress-bar bg-{{ $meta['color'] }}" style="width: {{ $statusBreakdown[$key] / $statusTotal * 100 }}%"></div></div>
                    </div>
                @empty
                @endforelse
                @if($statusBreakdown->isEmpty())<p class="text-muted small mb-0">No orders in this period.</p>@endif
            </div>
        </div>
        <div class="cb-card mb-0">
            <div class="cb-card-header"><h5><i class="ri-bank-card-line"></i> Revenue by payment method</h5></div>
            <div class="cb-card-body">
                @forelse($byMethod as $m)
                    <div class="kv"><span>{{ \App\Models\Order::PAYMENT_METHODS[$m->payment_method] ?? ucfirst($m->payment_method ?? 'Unknown') }} <small class="text-muted">({{ $m->orders }})</small></span><span class="fw-semibold money">{{ money($m->revenue) }}</span></div>
                @empty
                    <p class="text-muted small mb-0">No paid orders in this period.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Top products --}}
    <div class="col-xl-6">
        <div class="cb-card mb-0 h-100">
            <div class="cb-card-header"><h5><i class="ri-fire-line"></i> Best sellers</h5><a href="{{ route('sales.index', ['range' => $currentRange]) }}" class="action-btn btn-open">Sales report</a></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Product</th><th class="text-end">Sold</th><th class="text-end">Revenue</th><th class="text-end">Stock</th></tr></thead>
                    <tbody>
                    @forelse($topProducts as $p)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ product_image($p->product->thumbnail ?? null) }}" class="thumb-sm" alt="">
                                    <a href="{{ $p->product ? route('product.edit', $p->product_id) : '#' }}" class="fw-medium text-body text-truncate" style="max-width:220px">{{ $p->product->name ?? $p->product_name ?? 'Deleted product' }}</a>
                                </div>
                            </td>
                            <td class="text-end">{{ (int) $p->qty }}</td>
                            <td class="text-end money fw-semibold">{{ money($p->revenue) }}</td>
                            <td class="text-end">@if($p->product)<span class="badge {{ $p->product->stock > 0 ? 'bg-light text-body' : 'bg-danger-subtle text-danger' }}">{{ $p->product->stock }}</span>@endif</td>
                        </tr>
                    @empty
                        <tr data-empty><td colspan="4" class="text-center text-muted py-4">No paid sales in this period.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Low stock + new customers --}}
    <div class="col-xl-3 col-md-6">
        <div class="cb-card mb-0 h-100">
            <div class="cb-card-header"><h5><i class="ri-error-warning-line"></i> Low stock</h5><a href="{{ route('product.index', ['stock' => 'low']) }}" class="small">All</a></div>
            <div class="cb-card-body">
                @forelse($lowStock as $p)
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img src="{{ product_image($p->thumbnail) }}" class="thumb-sm" alt="">
                        <div class="min-w-0 flex-grow-1"><a href="{{ route('product.edit', $p->id) }}" class="d-block text-body fw-medium text-truncate">{{ $p->name }}</a><small class="text-muted">Alert at {{ $p->stock_alert }}</small></div>
                        <span class="badge {{ $p->stock <= 0 ? 'bg-danger' : 'bg-warning' }}">{{ $p->stock }}</span>
                    </div>
                @empty
                    <p class="text-muted small mb-0"><i class="ri-checkbox-circle-line text-success"></i> All products are well stocked.</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="cb-card mb-0 h-100">
            <div class="cb-card-header"><h5><i class="ri-user-heart-line"></i> New customers</h5><a href="{{ route('shop-customers.index') }}" class="small">All</a></div>
            <div class="cb-card-body">
                @forelse($newCustomers as $u)
                    <a href="{{ route('shop-customers.show', $u) }}" class="d-flex align-items-center gap-2 mb-3 text-body">
                        @if($u->avatar_url)<img src="{{ $u->avatar_url }}" class="rounded-circle" width="36" height="36" alt="">
                        @else<span class="avatar-xs"><span class="avatar-title rounded-circle bg-primary-subtle text-primary fw-semibold">{{ $u->initials }}</span></span>@endif
                        <div class="min-w-0"><div class="fw-medium text-truncate">{{ $u->name }}</div><small class="text-muted">{{ $u->created_at->diffForHumans() }}</small></div>
                        @if($u->google_id)<i class="ri-google-fill text-danger ms-auto" title="Signed up with Google"></i>@endif
                    </a>
                @empty
                    <p class="text-muted small mb-0">No customers yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('admin-theme/libs/apexcharts/apexcharts.min.js') }}"></script>
<script>
(function () {
    var cur = @json(\App\Support\Store::symbol());
    var fmt = function (v) { return cur + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }); };
    var series = @json($series);
    var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';

    new ApexCharts(document.querySelector('#revenueChart'), {
        chart: { height: 320, type: 'line', toolbar: { show: false }, fontFamily: 'inherit', foreColor: dark ? '#94a3b8' : '#64748b' },
        series: [
            { name: 'Revenue', type: 'area', data: series.revenue },
            { name: 'Orders', type: 'column', data: series.orders }
        ],
        stroke: { width: [3, 0], curve: 'smooth' },
        fill: { type: ['gradient', 'solid'], gradient: { shadeIntensity: 1, opacityFrom: .35, opacityTo: .02 } },
        plotOptions: { bar: { columnWidth: '38%', borderRadius: 4 } },
        colors: ['#0d9488', '#93c5fd'],
        labels: series.labels,
        dataLabels: { enabled: false },
        grid: { borderColor: dark ? '#2b3446' : '#eef2f7', strokeDashArray: 4 },
        xaxis: { tickAmount: Math.min(series.labels.length, 12), labels: { rotate: 0, hideOverlappingLabels: true } },
        yaxis: [
            { title: { text: 'Revenue' }, labels: { formatter: function (v) { return fmt(v); } } },
            { opposite: true, title: { text: 'Orders' }, labels: { formatter: function (v) { return Math.round(v); } } }
        ],
        tooltip: { shared: true, intersect: false, y: [{ formatter: fmt }, { formatter: function (v) { return v + ' orders'; } }] },
        legend: { position: 'top', horizontalAlign: 'right' }
    }).render();

    var cat = @json($categories);
    var el = document.querySelector('#categoryChart');
    if (el && cat.values.length) {
        new ApexCharts(el, {
            chart: { type: 'donut', height: 300, fontFamily: 'inherit', foreColor: dark ? '#94a3b8' : '#64748b' },
            series: cat.values, labels: cat.labels,
            colors: ['#0d9488', '#0ea5e9', '#7c3aed', '#f59e0b', '#f43f5e', '#22c55e', '#1e4a7e', '#64748b'],
            legend: { position: 'bottom' },
            dataLabels: { enabled: false },
            plotOptions: { pie: { donut: { size: '70%', labels: { show: true, total: { show: true, label: 'Total', formatter: function (w) { return fmt(w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0)); } } } } } },
            tooltip: { y: { formatter: fmt } },
            stroke: { width: 2, colors: [dark ? '#1e2432' : '#fff'] }
        }).render();
    }
})();
</script>
@endpush
