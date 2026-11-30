@extends('layouts.master')
@section('title', 'Order ' . $order->reference)

@section('content')
@include('layouts.partials.hero', [
    'title' => 'Order ' . $order->reference,
    'subtitle' => 'Placed ' . $order->created_at->format('l, d M Y \a\t H:i') . ' (' . $order->created_at->diffForHumans() . ')',
    'icon' => 'ri-file-list-3-line',
    'back' => route('orders.index'),
    'backLabel' => 'All orders',
    'pills' => [
        '<i class="ri-flag-line"></i> ' . e($order->status_label),
        '<i class="ri-bank-card-line"></i> ' . e($order->payment_status_label) . ' · ' . e($order->payment_method_label),
        '<i class="ri-money-dollar-circle-line"></i> ' . money($order->total),
    ],
    'actions' => '<a href="' . route('orders.invoice', $order) . '" target="_blank" class="cb-hero-btn"><i class="ri-printer-line"></i> Invoice</a>'
        . ($order->customer_email ? '<a href="mailto:' . e($order->customer_email) . '?subject=' . rawurlencode('Your order ' . $order->reference) . '" class="cb-hero-btn"><i class="ri-mail-send-line"></i> Email customer</a>' : '')
        . ($order->phone ? '<a href="https://wa.me/' . preg_replace('/\D+/', '', $order->phone) . '" target="_blank" class="cb-hero-btn"><i class="ri-whatsapp-line"></i> WhatsApp</a>' : ''),
])

<div class="row g-3">
    <div class="col-xl-8">
        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-shopping-cart-2-line"></i> Items</h5><span class="cb-count">{{ $order->item_count }} items</span></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Product</th><th class="text-end">Price</th><th class="text-center">Qty</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="{{ product_image($item->product->thumbnail ?? null) }}" class="thumb-md" alt="">
                                    <div>
                                        @if($item->product)<a href="{{ route('product.edit', $item->product_id) }}" class="fw-semibold text-body">{{ $item->name }}</a>@else<span class="fw-semibold">{{ $item->name }}</span>@endif
                                        @if($item->sku)<div class="small text-muted">SKU {{ $item->sku }}</div>@endif
                                        @if($item->product)<div class="small {{ $item->product->stock > 0 ? 'text-muted' : 'text-danger' }}">{{ $item->product->stock }} left in stock</div>@endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-end money">{{ money($item->price) }}</td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-end money fw-semibold">{{ money($item->line_total) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3" class="text-end text-muted">Subtotal</td><td class="text-end money">{{ money($order->subtotal ?: $order->items->sum('line_total')) }}</td></tr>
                        @if((float) $order->discount > 0)<tr><td colspan="3" class="text-end text-muted">Discount</td><td class="text-end money text-success">−{{ money($order->discount) }}</td></tr>@endif
                        <tr><td colspan="3" class="text-end text-muted">Shipping</td><td class="text-end money">{{ (float) $order->shipping > 0 ? money($order->shipping) : 'Free' }}</td></tr>
                        @if((float) $order->tax > 0)<tr><td colspan="3" class="text-end text-muted">Tax</td><td class="text-end money">{{ money($order->tax) }}</td></tr>@endif
                        <tr><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end money fw-bold fs-5">{{ money($order->total) }}</td></tr>
                        @if($order->isForeignCurrency())
                            <tr><td colspan="3" class="text-end text-muted small">Customer paid in {{ $order->charge_currency }}<br><span class="text-muted">Rate: 1 {{ $order->charge_currency }} = {{ $order->baseMoney($order->exchange_rate) }}</span></td><td class="text-end money fw-semibold text-primary">{{ \App\Support\Store::format($order->chargeAmount(), $order->charge_currency) }}</td></tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-bank-card-line"></i> Payments</h5></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($order->payments->sortByDesc('created_at') as $p)
                        <tr>
                            <td class="small">{{ $p->created_at->format('d M Y, H:i') }}</td>
                            <td>{{ $p->method_label }}@if($p->channel)<div class="small text-muted">{{ ucfirst($p->channel) }}</div>@endif</td>
                            <td><code class="small">{{ $p->reference ?? $p->transaction_id }}</code></td>
                            <td class="text-end money">{{ $p->currency }} {{ number_format((float) $p->amount, 2) }}</td>
                            <td>@include('layouts.partials.status-pill', ['color' => $p->status_color, 'label' => ucfirst($p->status)])</td>
                        </tr>
                    @empty
                        <tr data-empty><td colspan="5" class="text-center text-muted py-4">No payment recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-history-line"></i> Timeline</h5></div>
            <div class="cb-card-body">
                <ul class="timeline-mini">
                    @forelse($order->histories as $h)
                        <li>
                            <span class="dot"></span>
                            <div class="fw-semibold">{{ \App\Models\Order::STATUSES[$h->status]['label'] ?? ucfirst($h->status) }}</div>
                            <div class="small text-muted">{{ $h->created_at->format('d M Y, H:i') }}@if($h->user) · by {{ $h->user->name }}@endif</div>
                            @if($h->note)<div class="small mt-1">{{ $h->note }}</div>@endif
                        </li>
                    @empty
                        <li><span class="dot"></span><div class="fw-semibold">Order placed</div><div class="small text-muted">{{ $order->created_at->format('d M Y, H:i') }}</div></li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-flag-line"></i> Fulfilment</h5>@include('layouts.partials.status-pill', ['color' => $order->status_color, 'label' => $order->status_label])</div>
            <div class="cb-card-body">
                <form method="POST" action="{{ route('orders.status', $order) }}" data-confirm="Update this order's status?">
                    @csrf @method('PATCH')
                    <label class="form-label small fw-semibold">Change status</label>
                    <select name="status" class="form-select mb-2">
                        @foreach(\App\Models\Order::STATUSES as $k => $m)<option value="{{ $k }}" @selected($order->status === $k)>{{ $m['label'] }}</option>@endforeach
                    </select>
                    <input type="text" name="note" class="form-control mb-2" placeholder="Note (optional) e.g. tracking number">
                    <p class="small text-muted mb-2"><i class="ri-information-line"></i> Cancelled, failed or refunded orders put their items back in stock automatically.</p>
                    <button class="btn btn-primary w-100">Update status</button>
                </form>
            </div>
        </div>

        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-secure-payment-line"></i> Payment</h5>@include('layouts.partials.status-pill', ['color' => $order->payment_status_color, 'label' => $order->payment_status_label])</div>
            <div class="cb-card-body">
                <div class="kv"><span>Method</span><span>{{ $order->payment_method_label }}</span></div>
                <div class="kv"><span>Currency</span><span>{{ $order->currency ?? \App\Support\Store::currency() }}</span></div>
                @if($order->paid_at)<div class="kv"><span>Paid at</span><span>{{ $order->paid_at->format('d M Y, H:i') }}</span></div>@endif

                @if(!$order->isPaid() && !in_array($order->status, \App\Models\Order::RELEASED_STATUSES))
                    @if(in_array($order->payment_method, ['paystack', 'stripe']))
                        <form method="POST" action="{{ route('orders.verify-payment', $order) }}" class="mt-3">
                            @csrf
                            <button class="btn btn-soft-info w-100"><i class="ri-refresh-line"></i> Re-check with {{ $order->payment_method_label }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('orders.payment', $order) }}" class="mt-3" data-confirm="Confirm you have received this payment?">
                        @csrf @method('PATCH')
                        <input type="hidden" name="payment_status" value="paid">
                        <input type="text" name="reference" class="form-control mb-2" placeholder="Bank / receipt reference (optional)">
                        <button class="btn btn-success w-100"><i class="ri-checkbox-circle-line"></i> Mark as paid</button>
                    </form>
                @elseif($order->isPaid())
                    <form method="POST" action="{{ route('orders.payment', $order) }}" class="mt-3" data-confirm="Mark this order as refunded? Items return to stock.">
                        @csrf @method('PATCH')
                        <input type="hidden" name="payment_status" value="refunded">
                        <button class="btn btn-soft-danger w-100"><i class="ri-refund-2-line"></i> Mark as refunded</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="cb-card">
            <div class="cb-card-header"><h5><i class="ri-user-3-line"></i> Customer</h5>
                @if($order->user && !$order->user->isStaff())<a href="{{ route('shop-customers.show', $order->user) }}" class="small">Profile</a>@endif
            </div>
            <div class="cb-card-body">
                <div class="fw-semibold">{{ $order->customer_name }}</div>
                @if($order->customer_email)<div><a href="mailto:{{ $order->customer_email }}">{{ $order->customer_email }}</a></div>@endif
                @if($order->phone)<div><a href="tel:{{ $order->phone }}">{{ $order->phone }}</a></div>@endif
                <hr>
                <div class="small text-muted fw-semibold text-uppercase mb-1">Delivery address</div>
                <div>{{ $order->address ?: '—' }}</div>
                <div>{{ collect([$order->city, $order->state, $order->postal_code])->filter()->implode(', ') }}</div>
                <div>{{ $order->country }}</div>
                @if($order->notes)
                    <hr><div class="small text-muted fw-semibold text-uppercase mb-1">Customer note</div>
                    <div class="small">{{ $order->notes }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
