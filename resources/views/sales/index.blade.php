@extends('layouts.master')
@section('title', 'Sales report')

@section('content')
@php
    $c = $summary['current']; $ch = $summary['change'];
    $ranges = ['today' => 'Today', 'yesterday' => 'Yesterday', '7d' => '7 days', '30d' => '30 days', 'this_month' => 'This month', 'last_month' => 'Last month', '90d' => '90 days', '12m' => '12 months', 'year' => 'This year'];
@endphp

@include('layouts.partials.hero', [
    'title' => 'Sales report',
    'subtitle' => 'Only paid orders count as sales. Cancelled, failed and refunded orders are excluded. ' . $label . ': ' . $from->format('d M Y') . ' – ' . $to->format('d M Y') . '.',
    'icon' => 'ri-line-chart-line',
    'actions' => '<a href="' . route('sales.export', request()->query()) . '" class="cb-hero-btn"><i class="ri-file-excel-2-line"></i> Export to Excel</a><button onclick="window.print()" class="cb-hero-btn"><i class="ri-printer-line"></i> Print</button>',
])

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 no-print">
    <div class="term-chips">
        @foreach($ranges as $key => $text)
            <a href="{{ route('sales.index', ['range' => $key]) }}" class="term-chip {{ $preset === $key ? 'active' : '' }}">{{ $text }}</a>
        @endforeach
    </div>
    <form class="d-flex gap-2 align-items-center" method="GET">
        <input type="hidden" name="range" value="custom">
        <input type="date" name="from" class="form-control form-control-sm" value="{{ $from->toDateString() }}">
        <span class="text-muted small">to</span>
        <input type="date" name="to" class="form-control form-control-sm" value="{{ $to->toDateString() }}">
        <button class="btn btn-sm btn-primary">Apply</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl col-sm-6">@include('layouts.partials.stat', ['label' => 'Net sales', 'value' => money($c['revenue']), 'icon' => 'ri-money-dollar-circle-line', 'accent' => 'green', 'change' => $ch['revenue']])</div>
    <div class="col-xl col-sm-6">@include('layouts.partials.stat', ['label' => 'Paid orders', 'value' => number_format($c['paid_orders']), 'icon' => 'ri-shopping-bag-3-line', 'accent' => 'sky', 'change' => $ch['paid_orders']])</div>
    <div class="col-xl col-sm-6">@include('layouts.partials.stat', ['label' => 'Items sold', 'value' => number_format($c['items']), 'icon' => 'ri-t-shirt-2-line', 'accent' => 'violet', 'change' => $ch['items']])</div>
    <div class="col-xl col-sm-6">@include('layouts.partials.stat', ['label' => 'Avg. order value', 'value' => money($c['aov']), 'icon' => 'ri-scales-3-line', 'accent' => 'amber', 'change' => $ch['aov']])</div>
    <div class="col-xl col-sm-6">@include('layouts.partials.stat', ['label' => 'Gross profit', 'value' => $profit !== null ? money($profit) : '—', 'icon' => 'ri-hand-coin-line', 'accent' => 'teal', 'hint' => $profit !== null ? 'Where cost price is set' : 'Add cost prices to products'])</div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="cb-card mb-0 h-100">
            <div class="cb-card-header"><h5><i class="ri-bar-chart-2-line"></i> Sales over time</h5><span class="small text-muted">{{ $series['monthly'] ? 'Monthly' : 'Daily' }}</span></div>
            <div class="cb-card-body"><div id="salesChart" class="chart-box"></div></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="cb-card mb-3">
            <div class="cb-card-header"><h5><i class="ri-pie-chart-2-line"></i> By category</h5></div>
            <div class="cb-card-body">
                @if(count($categories['values']))<div id="catChart" style="min-height:260px"></div>
                @else<p class="text-muted small mb-0">No paid sales in this period.</p>@endif
            </div>
        </div>
        <div class="cb-card mb-0">
            <div class="cb-card-header"><h5><i class="ri-bank-card-line"></i> By payment method</h5></div>
            <div class="cb-card-body">
                @forelse($byMethod as $m)
                    <div class="kv"><span>{{ \App\Models\Order::PAYMENT_METHODS[$m->payment_method] ?? ucfirst($m->payment_method ?? 'Unknown') }} <small class="text-muted">· {{ $m->orders }} orders</small></span><span class="fw-semibold money">{{ money($m->revenue) }}</span></div>
                @empty
                    <p class="text-muted small mb-0">No paid sales in this period.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="cb-card mb-0 h-100">
            <div class="cb-card-header"><h5><i class="ri-fire-line"></i> Top products</h5></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>#</th><th>Product</th><th class="text-end">Qty</th><th class="text-end">Revenue</th></tr></thead>
                    <tbody>
                    @forelse($topProducts as $i => $p)
                        <tr>
                            <td class="text-muted">{{ $i + 1 }}</td>
                            <td><div class="d-flex align-items-center gap-2"><img src="{{ product_image($p->product->thumbnail ?? null) }}" class="thumb-sm" alt=""><span class="fw-medium text-truncate" style="max-width:200px">{{ $p->product->name ?? $p->product_name }}</span></div></td>
                            <td class="text-end">{{ (int) $p->qty }}</td>
                            <td class="text-end money fw-semibold">{{ money($p->revenue) }}</td>
                        </tr>
                    @empty
                        <tr data-empty><td colspan="4" class="text-center text-muted py-4">No sales yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="cb-card mb-0">
            <div class="cb-card-header"><h5><i class="ri-list-check-2"></i> Sales lines</h5><span class="cb-count">{{ $sales->total() }}</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Order</th><th>Product</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    @forelse($sales as $line)
                        <tr>
                            <td class="small text-muted">{{ optional($line->order->paid_at ?? $line->order->created_at)->format('d M Y') }}</td>
                            <td><a href="{{ route('orders.show', $line->order_id) }}" class="fw-medium">{{ $line->order->reference }}</a><div class="small text-muted">{{ $line->order->customer_name }}</div></td>
                            <td class="text-truncate" style="max-width:200px">{{ $line->name }}</td>
                            <td class="text-end">{{ $line->quantity }}</td>
                            <td class="text-end money">{{ money($line->price) }}</td>
                            <td class="text-end money fw-semibold">{{ money($line->line_total) }}</td>
                        </tr>
                    @empty
                        <tr data-empty><td colspan="6">@include('layouts.partials.empty', ['icon' => 'ri-line-chart-line', 'title' => 'No sales in this period', 'text' => 'Try a wider date range.'])</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($sales->hasPages())<div class="p-3 border-top">{{ $sales->links() }}</div>@endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('admin-theme/libs/apexcharts/apexcharts.min.js') }}"></script>
<script>
(function () {
    var cur = @json(\App\Support\Store::symbol());
    var fmt = function (v) { return cur + Number(v || 0).toLocaleString(undefined, { maximumFractionDigits: 2 }); };
    var s = @json($series);
    var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    new ApexCharts(document.querySelector('#salesChart'), {
        chart: { type: 'bar', height: 320, toolbar: { show: false }, fontFamily: 'inherit', foreColor: dark ? '#94a3b8' : '#64748b' },
        series: [{ name: 'Net sales', data: s.revenue }, { name: 'Paid orders', data: s.paid }],
        labels: s.labels,
        colors: ['#0d9488', '#7c3aed'],
        plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
        dataLabels: { enabled: false },
        grid: { borderColor: dark ? '#2b3446' : '#eef2f7', strokeDashArray: 4 },
        xaxis: { tickAmount: Math.min(s.labels.length, 12), labels: { rotate: 0, hideOverlappingLabels: true } },
        yaxis: [{ labels: { formatter: fmt } }, { opposite: true, labels: { formatter: function (v) { return Math.round(v); } } }],
        tooltip: { shared: true, intersect: false, y: [{ formatter: fmt }, { formatter: function (v) { return v + ' orders'; } }] },
        legend: { position: 'top', horizontalAlign: 'right' }
    }).render();
    var cat = @json($categories);
    var el = document.querySelector('#catChart');
    if (el) new ApexCharts(el, {
        chart: { type: 'donut', height: 260, fontFamily: 'inherit', foreColor: dark ? '#94a3b8' : '#64748b' },
        series: cat.values, labels: cat.labels, legend: { position: 'bottom' }, dataLabels: { enabled: false },
        colors: ['#0d9488', '#0ea5e9', '#7c3aed', '#f59e0b', '#f43f5e', '#22c55e', '#1e4a7e', '#64748b'],
        tooltip: { y: { formatter: fmt } }, stroke: { width: 2, colors: [dark ? '#1e2432' : '#fff'] }
    }).render();
})();
</script>
@endpush
