<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->reference }} | {{ $storeName }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="{{ asset('admin-theme/css/bootstrap.min.css') }}" rel="stylesheet">
    <style>
        body { background: #f1f5f9; font-family: 'DM Sans', system-ui, sans-serif; color: #0f172a; }
        .sheet { max-width: 820px; margin: 32px auto; background: #fff; border-radius: 16px; padding: 44px; box-shadow: 0 10px 30px rgba(15,23,42,.08); }
        .muted { color: #64748b; }
        .table th { font-size: 12px; text-transform: uppercase; letter-spacing: .4px; color: #64748b; }
        .badge-st { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; }
        .paid { background: #dcfce7; color: #15803d; } .unpaid { background: #fef3c7; color: #92400e; }
        @media print { body { background: #fff; } .sheet { box-shadow: none; margin: 0; padding: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ \App\Support\Store::logoUrl() }}" alt="" style="width:56px;height:56px;border-radius:12px;object-fit:cover">
            <div>
                <h4 class="mb-0">{{ $storeName }}</h4>
                <div class="muted small">{{ store_setting('store_address') }}</div>
                <div class="muted small">{{ collect([store_setting('store_email'), store_setting('store_phone')])->filter()->implode(' · ') }}</div>
            </div>
        </div>
        <div class="text-end">
            <h3 class="mb-1">Invoice</h3>
            <div class="muted">{{ $order->reference }}</div>
            <div class="muted small">{{ $order->created_at->format('d M Y') }}</div>
            <span class="badge-st {{ $order->isPaid() ? 'paid' : 'unpaid' }} mt-2">{{ $order->payment_status_label }}</span>
        </div>
    </div>
    <div class="row mb-4">
        <div class="col-6">
            <div class="muted small text-uppercase fw-semibold mb-1">Bill to</div>
            <div class="fw-semibold">{{ $order->customer_name }}</div>
            <div>{{ $order->address }}</div>
            <div>{{ collect([$order->city, $order->state, $order->postal_code, $order->country])->filter()->implode(', ') }}</div>
            <div>{{ $order->customer_email }}</div>
            <div>{{ $order->phone }}</div>
        </div>
        <div class="col-6 text-end">
            <div class="muted small text-uppercase fw-semibold mb-1">Payment</div>
            <div>{{ $order->payment_method_label }}</div>
            @if($order->paid_at)<div class="muted small">Paid {{ $order->paid_at->format('d M Y, H:i') }}</div>@endif
        </div>
    </div>
    <table class="table">
        <thead><tr><th>Item</th><th class="text-end">Price</th><th class="text-center">Qty</th><th class="text-end">Total</th></tr></thead>
        <tbody>
        @foreach($order->items as $item)
            <tr><td>{{ $item->name }}@if($item->sku)<div class="muted small">SKU {{ $item->sku }}</div>@endif</td><td class="text-end">{{ money($item->price) }}</td><td class="text-center">{{ $item->quantity }}</td><td class="text-end">{{ money($item->line_total) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <div class="row justify-content-end">
        <div class="col-sm-6">
            <div class="d-flex justify-content-between py-1"><span class="muted">Subtotal</span><span>{{ money($order->subtotal ?: $order->items->sum('line_total')) }}</span></div>
            @if((float) $order->discount > 0)<div class="d-flex justify-content-between py-1"><span class="muted">Discount</span><span>−{{ money($order->discount) }}</span></div>@endif
            <div class="d-flex justify-content-between py-1"><span class="muted">Shipping</span><span>{{ (float) $order->shipping > 0 ? money($order->shipping) : 'Free' }}</span></div>
            @if((float) $order->tax > 0)<div class="d-flex justify-content-between py-1"><span class="muted">Tax</span><span>{{ money($order->tax) }}</span></div>@endif
            <div class="d-flex justify-content-between py-2 border-top mt-1 fw-bold fs-5"><span>Total</span><span>{{ money($order->total) }}</span></div>
            @if($order->isForeignCurrency())
                <div class="d-flex justify-content-between py-1"><span class="muted">Paid in {{ $order->charge_currency }}</span><span class="fw-semibold">{{ \App\Support\Store::format($order->chargeAmount(), $order->charge_currency) }}</span></div>
            @endif
        </div>
    </div>
    <p class="muted small mt-4 mb-0">Thank you for shopping with {{ $storeName }}.</p>
    <div class="text-center mt-4 no-print"><button class="btn btn-dark px-4" onclick="window.print()">Print / Save as PDF</button></div>
</div>
</body>
</html>
