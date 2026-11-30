@extends('frontend.master')
@section('title', 'My account')

@section('content')
<section class="page-hero"><div class="container"><div class="crumbs"><a href="{{ route('home') }}">Home</a> / My account</div><h1>Hello, {{ \Illuminate\Support\Str::before($user->name, ' ') }}</h1><p class="text-muted mb-0 mt-1">Manage your orders, details and saved address.</p></div></section>

<section class="section-sm">
    <div class="container">
        <div class="row g-4">
            <aside class="col-lg-3">
                <div class="card-soft p-2 acct-nav">
                    <a href="#orders" class="active"><i class="ri-shopping-bag-3-line"></i> Orders</a>
                    <a href="#details"><i class="ri-user-3-line"></i> My details</a>
                    <a href="#address"><i class="ri-map-pin-line"></i> Address</a>
                    <a href="#security"><i class="ri-lock-2-line"></i> Password</a>
                    <a href="{{ route('wishlist.index') }}"><i class="ri-heart-3-line"></i> Wishlist</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-link text-danger text-decoration-none w-100 text-start px-3"><i class="ri-logout-box-r-line me-2"></i>Sign out</button></form>
                </div>
            </aside>
            <div class="col-lg-9">
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3"><div class="stat-box"><b>{{ $stats['orders'] }}</b><span>Orders</span></div></div>
                    <div class="col-6 col-md-3"><div class="stat-box"><b>{{ $stats['open'] }}</b><span>In progress</span></div></div>
                    <div class="col-6 col-md-3"><div class="stat-box"><b>{{ money($stats['spent']) }}</b><span>Total spent</span></div></div>
                    <div class="col-6 col-md-3"><a href="{{ route('wishlist.index') }}" class="stat-box d-block"><b>{{ $stats['wishlist'] }}</b><span>Saved items</span></a></div>
                </div>

                <div class="card-soft mb-4" id="orders">
                    <h4 class="font-serif mb-3">Your orders</h4>
                    @forelse($orders as $o)
                        <a href="{{ route('account.orders.show', $o) }}" class="d-flex flex-wrap align-items-center gap-3 py-3 border-bottom">
                            <div class="flex-grow-1">
                                <div class="fw-semibold">{{ $o->order_number }}</div>
                                <div class="small text-muted">{{ $o->created_at->format('d M Y') }} · {{ $o->items_count }} {{ \Illuminate\Support\Str::plural('item', $o->items_count) }}</div>
                            </div>
                            @include('frontend.partials.order-status', ['color' => $o->payment_status_color, 'label' => $o->payment_status_label])
                            @include('frontend.partials.order-status', ['color' => $o->status_color, 'label' => $o->status_label])
                            <div class="fw-bold" style="min-width:110px;text-align:right">{{ $o->money($o->total) }}</div>
                            <i class="ri-arrow-right-s-line text-muted"></i>
                        </a>
                    @empty
                        <div class="text-center py-4"><i class="ri-shopping-bag-3-line display-6 text-muted"></i><p class="text-muted mt-2">No orders yet.</p><a href="{{ route('shop') }}" class="btn btn-ink">Start shopping</a></div>
                    @endforelse
                    @if($orders->hasPages())<div class="mt-3">{{ $orders->fragment('orders')->links() }}</div>@endif
                </div>

                <div class="row g-4">
                    <div class="col-md-6" id="details">
                        <form class="card-soft h-100" method="POST" action="{{ route('account.profile') }}">
                            @csrf @method('PUT')
                            <h4 class="font-serif mb-3">My details</h4>
                            <div class="mb-3"><label class="form-label">Full name</label><input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
                            @if($user->google_id)<p class="small text-muted"><i class="ri-google-fill text-danger"></i> Linked to your Google account</p>@endif
                            <button class="btn btn-ink">Save details</button>
                        </form>
                    </div>
                    <div class="col-md-6" id="address">
                        <form class="card-soft h-100" method="POST" action="{{ route('user.address.update') }}">
                            @csrf
                            <h4 class="font-serif mb-3">Delivery address</h4>
                            <div class="mb-3"><label class="form-label">Street</label><input name="street" class="form-control" value="{{ old('street', $billing->street ?? '') }}" required></div>
                            <div class="row g-2 mb-3">
                                <div class="col-6"><label class="form-label">City</label><input name="city" class="form-control" value="{{ old('city', $billing->city ?? '') }}" required></div>
                                <div class="col-6"><label class="form-label">State</label><input name="state" class="form-control" value="{{ old('state', $billing->state ?? '') }}" required></div>
                                <div class="col-6"><label class="form-label">Postcode</label><input name="zip" class="form-control" value="{{ old('zip', $billing->zip ?? '') }}"></div>
                                <div class="col-6"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $billing->phone ?? $user->phone) }}"></div>
                            </div>
                            <button class="btn btn-ink">Save address</button>
                        </form>
                    </div>
                    <div class="col-12" id="security">
                        <form class="card-soft" method="POST" action="{{ route('account.password') }}">
                            @csrf @method('PUT')
                            <h4 class="font-serif mb-1">Password</h4>
                            @if($user->google_id)<p class="small text-muted">You sign in with Google. You can also set a password to sign in with your email.</p>@endif
                            @if($errors->password->any())<div class="alert alert-danger rounded-4 small">{{ $errors->password->first() }}</div>@endif
                            <div class="row g-3">
                                @unless($user->google_id)<div class="col-md-4"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" autocomplete="current-password" required></div>@endunless
                                <div class="col-md-4"><label class="form-label">New password</label><input type="password" name="password" class="form-control" autocomplete="new-password" required></div>
                                <div class="col-md-4"><label class="form-label">Confirm new password</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></div>
                            </div>
                            <button class="btn btn-ink mt-3">Update password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
