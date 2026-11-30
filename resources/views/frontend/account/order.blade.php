@extends('frontend.master')
@section('title', 'Order ' . $order->order_number)

@php
    $steps = ['pending' => ['Placed', 'ri-file-list-3-line'], 'processing' => ['Preparing', 'ri-gift-line'], 'shipped' => ['Shipped', 'ri-truck-line'], 'delivered' => ['Delivered', 'ri-home-smile-line']];
    $order_ = ['pending' => 0, 'processing' => 1, 'shipped' => 2, 'delivered' => 3, 'completed' => 3];
    $at = $order_[$order->status] ?? -1;
    $stopped = in_array($order->status, \App\Models\Order::RELEASED_STATUSES);
@endphp

@section('content')
<section class="page-hero"><div class="container"><div class="crumbs"><a href="{{ route('account') }}">My account</a> / Orders</div><h1>Order {{ $order->order_number }}</h1><p class="text-muted mb-0 mt-1">Placed {{ $order->created_at->format('d M Y \a\t H:i') }}</p></div></section>

<section class="section-sm">
    <div class="container" style="max-width:980px">
        <div class="card-soft mb-4">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                @include('frontend.partials.order-status', ['color' => $order->status_color, 'label' => $order->status_label])
                @include('frontend.partials.order-status', ['color' => $order->payment_status_color, 'label' => $order->payment_status_label])
                <div class="ms-auto d-flex gap-2">
                    @if($order->canBePaid() && in_array($order->payment_method, ['paystack', 'stripe']))
                        <a href="{{ route('checkout.pay', $order) }}" class="btn btn-ink btn-sm"><i class="ri-secure-payment-line"></i> Pay now</a>
                    @endif
                    @if(!$order->isPaid() && $order->status === 'pending')
                        <form method="POST" action="{{ route('account.orders.cancel', $order) }}" onsubmit="return confirm('Cancel this order?')">@csrf<button class="btn btn-outline-ink btn-sm">Cancel order</button></form>
                    @endif
                </div>
            </div>
            @if($stopped)
                <p class="mt-3 mb-0 text-muted">This order was {{ strtolower($order->status_label) }}.</p>
            @else
                <div class="track">
                    <span class="bar" style="width: {{ max(0, $at) / 3 * 88 }}%"></span>
                    @foreach($steps as $k => [$text, $icon])
                        <div class="{{ $at >= $loop->index ? 'done' : '' }}"><i class="{{ $icon }}"></i><br>{{ $text }}</div>
                    @endforeach
                </div>
            @endif
            @if($order->payment_method === 'bank_transfer' && !$order->isPaid() && !$stopped && store_setting('bank_account_number'))
                <div class="alert alert-info rounded-4 mt-3 mb-0 small">Transfer <b>{{ $order->money($order->total) }}</b> to {{ store_setting('bank_name') }} · {{ store_setting('bank_account_name') }} · <b>{{ store_setting('bank_account_number') }}</b> with reference <b>{{ $order->order_number }}</b>.</div>
            @endif
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card-soft">
                    <h4 class="font-serif mb-2">Items</h4>
                    @foreach($order->items as $item)
                        <div class="mini-line">
                            <a href="{{ $item->product ? route('shop.show', $item->product_id) : '#' }}"><img src="{{ product_image($item->product->thumbnail ?? null) }}" alt=""></a>
                            <div class="flex-grow-1 min-w-0"><div class="fw-medium text-truncate">{{ $item->name }}</div><div class="small text-muted">{{ $item->quantity }} × {{ $order->money($item->price) }}</div></div>
                            <div class="fw-semibold">{{ $order->money($item->line_total) }}</div>
                        </div>
                    @endforeach
                    <div class="summary-row mt-2"><span>Subtotal</span><span>{{ $order->money($order->subtotal ?: $order->items->sum('line_total')) }}</span></div>
                    @if((float) $order->discount > 0)<div class="summary-row"><span>Discount</span><span>−{{ $order->money($order->discount) }}</span></div>@endif
                    <div class="summary-row"><span>Delivery</span><span>{{ (float) $order->shipping > 0 ? $order->money($order->shipping) : 'Free' }}</span></div>
                    @if((float) $order->tax > 0)<div class="summary-row"><span>Tax</span><span>{{ $order->money($order->tax) }}</span></div>@endif
                    <div class="summary-row summary-total"><span>Total</span><span>{{ $order->money($order->total) }}</span></div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card-soft mb-4">
                    <h5 class="font-serif">Delivery</h5>
                    <p class="mb-0 small">{{ $order->name }}<br>{{ $order->address }}<br>{{ collect([$order->city, $order->state, $order->postal_code])->filter()->implode(', ') }}<br>{{ $order->phone }}</p>
                </div>
                <div class="card-soft">
                    <h5 class="font-serif">Updates</h5>
                    @forelse($order->histories as $h)
                        <div class="d-flex gap-2 small py-2 border-bottom"><i class="ri-checkbox-blank-circle-fill text-warning" style="font-size:9px;margin-top:5px"></i><div><b>{{ \App\Models\Order::STATUSES[$h->status]['label'] ?? ucfirst($h->status) }}</b>@if($h->note) — {{ $h->note }}@endif<div class="text-muted">{{ $h->created_at->format('d M Y, H:i') }}</div></div></div>
                    @empty
                        <p class="small text-muted mb-0">No updates yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
