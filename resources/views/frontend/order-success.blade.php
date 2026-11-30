@extends('frontend.master')
@section('title', 'Thank you for your order')

@section('content')
<section class="section">
    <div class="container" style="max-width:780px">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:80px;height:80px;background:#ecfdf3;color:#16a34a;font-size:40px"><i class="ri-check-line"></i></div>
            <h1 class="display-5">Thank you, {{ \Illuminate\Support\Str::before($order->customer_name, ' ') }}!</h1>
            <p class="text-muted fs-5">Your order <b class="text-dark">{{ $order->order_number }}</b> has been received.</p>
        </div>

        @if($order->isPaid())
            <div class="alert alert-success rounded-4 d-flex gap-2"><i class="ri-secure-payment-line fs-4"></i><div><b>Payment confirmed.</b> We're preparing your order and will let you know when it ships.</div></div>
        @elseif($order->payment_method === 'bank_transfer')
            <div class="alert alert-info rounded-4">
                <b>Please complete your bank transfer</b> of <b>{{ $order->money($order->total) }}</b>:
                <div class="mt-2">{{ store_setting('bank_name') }} · {{ store_setting('bank_account_name') }} · <b>{{ store_setting('bank_account_number') }}</b></div>
                <div class="small mt-1">Use <b>{{ $order->order_number }}</b> as the reference. We'll confirm as soon as it arrives.</div>
            </div>
        @elseif(in_array($order->payment_method, ['paystack', 'stripe']))
            <div class="alert alert-warning rounded-4 d-flex flex-wrap gap-2 align-items-center"><i class="ri-time-line fs-4"></i><div class="flex-grow-1">We're waiting for payment confirmation.</div><a href="{{ route('checkout.pay', $order) }}" class="btn btn-ink btn-sm">Pay now</a></div>
        @else
            <div class="alert alert-light border rounded-4">You'll pay on delivery. We'll contact you on <b>{{ $order->phone }}</b> to confirm.</div>
        @endif

        @if($whatsappUrl)
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-lg w-100 mb-4 text-white" style="background:#25d366"><i class="ri-whatsapp-line me-1"></i> Confirm my order on WhatsApp</a>
        @endif

        <div class="card-soft">
            <div class="d-flex justify-content-between mb-2"><h4 class="font-serif mb-0">Order summary</h4><span class="text-muted small">{{ $order->created_at->format('d M Y, H:i') }}</span></div>
            @foreach($order->items as $item)
                <div class="mini-line">
                    <img src="{{ product_image($item->product->thumbnail ?? null) }}" alt="">
                    <div class="flex-grow-1 min-w-0"><div class="fw-medium text-truncate">{{ $item->name }}</div><div class="small text-muted">{{ $item->quantity }} × {{ $order->money($item->price) }}</div></div>
                    <div class="fw-semibold">{{ $order->money($item->line_total) }}</div>
                </div>
            @endforeach
            <div class="summary-row mt-2"><span>Subtotal</span><span>{{ $order->money($order->subtotal) }}</span></div>
            <div class="summary-row"><span>Delivery</span><span>{{ (float) $order->shipping > 0 ? $order->money($order->shipping) : 'Free' }}</span></div>
            @if((float) $order->tax > 0)<div class="summary-row"><span>Tax</span><span>{{ $order->money($order->tax) }}</span></div>@endif
            <div class="summary-row summary-total"><span>Total</span><span>{{ $order->money($order->total) }}</span></div>
            <div class="row mt-3 small">
                <div class="col-sm-6"><div class="text-muted text-uppercase fw-semibold mb-1" style="font-size:11px;letter-spacing:1px">Delivering to</div>{{ $order->name }}<br>{{ $order->address }}<br>{{ collect([$order->city, $order->state])->filter()->implode(', ') }}</div>
                <div class="col-sm-6 mt-3 mt-sm-0"><div class="text-muted text-uppercase fw-semibold mb-1" style="font-size:11px;letter-spacing:1px">Payment</div>{{ $order->payment_method_label }} · {{ $order->payment_status_label }}</div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
            <a href="{{ route('account.orders.show', $order) }}" class="btn btn-ink">Track this order</a>
            <a href="{{ route('shop') }}" class="btn btn-outline-ink">Continue shopping</a>
        </div>
    </div>
</section>
@endsection
