<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ $storeName }}</title>
    <meta name="description" content="@yield('meta_description', $storeName . ' — handmade jewellery and fashion accessories. Shop online with secure payment and delivery.')">
    <meta property="og:site_name" content="{{ $storeName }}">
    <meta property="og:title" content="@yield('title', $storeName)">
    @stack('meta')
    <link rel="icon" href="{{ \App\Support\Store::logoUrl() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('shop-theme/shop.css') }}?v={{ @filemtime(public_path('shop-theme/shop.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php
    $nav = \App\Models\Category::where('status', 'published')->orderByDesc('is_featured')->orderBy('name')->take(6)->get(['id', 'name', 'slug']);
    $user = auth('web')->user();
    $wishCount = $user ? $user->wishlistItems()->count() : 0;
    $staffUser = auth('admin')->user();
    $shopCurrencies = \App\Support\Store::enabledCurrencies();
    $shopCurrency = \App\Support\Store::displayCurrency();
@endphp

@if($staffUser)
    {{-- Staff browsing the shop: make it obvious they are NOT signed in as a customer here. --}}
    <div style="background:#1e293b;color:#e2e8f0;font-size:.8rem" class="py-1">
        <div class="container d-flex justify-content-between align-items-center gap-2">
            <span><i class="ri-shield-user-line"></i> Signed in to the <b>admin</b> as {{ $staffUser->name }} ({{ $staffUser->roles->first()->name ?? 'Staff' }}). You're viewing the shop {{ $user ? 'as customer ' . $user->email : 'as a guest' }}.</span>
            <a href="{{ route('dashboard') }}" class="text-white fw-semibold text-decoration-underline text-nowrap">Back to dashboard</a>
        </div>
    </div>
@endif

<div class="announce">
    <div class="container d-flex justify-content-center justify-content-md-between align-items-center gap-3">
        <span class="d-none d-md-inline"><i class="ri-hand-heart-line"></i> Handmade with love</span>
        <span>
            @if(\App\Support\Store::freeShippingThreshold() > 0)
                <i class="ri-truck-line"></i> Free delivery on orders over {{ money(\App\Support\Store::freeShippingThreshold()) }}
            @else
                <i class="ri-secure-payment-line"></i> Secure checkout · Paystack &amp; card payments
            @endif
        </span>
        <span class="d-none d-md-inline">
            @if(store_setting('whatsapp_number'))<a href="https://wa.me/{{ \App\Support\Store::whatsappNumber() }}" target="_blank" rel="noopener"><i class="ri-whatsapp-line"></i> Chat with us</a>@endif
        </span>
    </div>
</div>

<header class="site-header" id="siteHeader">
    <div class="container">
        <div class="d-flex align-items-center gap-3 py-3">
            <button class="icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-label="Menu"><i class="ri-menu-line"></i></button>
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ \App\Support\Store::logoUrl() }}" alt="{{ $storeName }}">
                <span>{{ $storeName }}</span>
            </a>
            <nav class="main-nav d-none d-lg-flex">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
                <a href="{{ route('shop') }}" class="{{ request()->routeIs('shop') && !request('category') ? 'active' : '' }}">Shop all</a>
                @foreach($nav->take(4) as $c)
                    <a href="{{ route('shop', ['category' => $c->slug]) }}" class="{{ request('category') === $c->slug ? 'active' : '' }}">{{ $c->name }}</a>
                @endforeach
                <a href="{{ route('shop', ['sale' => 1]) }}" class="text-sale">Sale</a>
                <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">Our story</a>
            </nav>
            <div class="ms-auto d-flex align-items-center gap-1">
                @if(count($shopCurrencies) > 1)
                    <div class="dropdown">
                        <button class="icon-btn px-2 fw-semibold small" style="width:auto" data-bs-toggle="dropdown" aria-label="Currency" title="Change currency">{{ trim(\App\Support\Store::symbolFor($shopCurrency)) }} {{ $shopCurrency }}</button>
                        <div class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-2">
                            <div class="px-3 py-1 small text-muted">Show prices in</div>
                            @foreach($shopCurrencies as $code)
                                <form method="POST" action="{{ route('currency.switch') }}">@csrf<input type="hidden" name="currency" value="{{ $code }}">
                                    <button class="dropdown-item rounded-3 d-flex justify-content-between gap-3 {{ $code === $shopCurrency ? 'active' : '' }}"><span>{{ \App\Support\Store::CURRENCIES[$code]['name'] ?? $code }}</span><span class="text-muted">{{ trim(\App\Support\Store::symbolFor($code)) }}</span></button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endif
                <button class="icon-btn" type="button" data-bs-toggle="collapse" data-bs-target="#searchBar" aria-label="Search"><i class="ri-search-line"></i></button>
                @auth('web')
                    <a href="{{ route('wishlist.index') }}" class="icon-btn position-relative d-none d-sm-inline-flex" aria-label="Wishlist"><i class="ri-heart-3-line"></i><span class="bubble js-wish-count {{ $wishCount ? '' : 'd-none' }}">{{ $wishCount }}</span></a>
                    <div class="dropdown">
                        <button class="icon-btn" data-bs-toggle="dropdown" aria-label="Account">
                            @if($user->avatar_url)<img src="{{ $user->avatar_url }}" class="rounded-circle" width="28" height="28" alt="">@else<i class="ri-user-3-line"></i>@endif
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-2">
                            <div class="px-3 py-2 small"><div class="text-muted">Signed in as customer</div><div class="fw-semibold text-truncate" style="max-width:220px">{{ $user->name }}</div><div class="text-muted text-truncate" style="max-width:220px">{{ $user->email }}</div></div>
                            <a class="dropdown-item rounded-3" href="{{ route('account') }}"><i class="ri-user-line me-2"></i>My account</a>
                            <a class="dropdown-item rounded-3" href="{{ route('account') }}#orders"><i class="ri-shopping-bag-line me-2"></i>My orders</a>
                            <a class="dropdown-item rounded-3" href="{{ route('wishlist.index') }}"><i class="ri-heart-3-line me-2"></i>Wishlist</a>
                            <div class="dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item rounded-3 text-danger"><i class="ri-logout-box-r-line me-2"></i>Sign out</button></form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="icon-btn" aria-label="Sign in" title="Sign in"><i class="ri-user-3-line"></i></a>
                @endauth
                <button class="icon-btn position-relative" type="button" data-bs-toggle="offcanvas" data-bs-target="#miniCart" aria-label="Cart">
                    <i class="ri-shopping-bag-3-line"></i><span class="bubble js-cart-count {{ $cartCount ? '' : 'd-none' }}">{{ $cartCount }}</span>
                </button>
            </div>
        </div>
    </div>
    <div class="collapse" id="searchBar">
        <div class="container pb-3">
            <form action="{{ route('shop') }}" method="GET" class="search-box position-relative" autocomplete="off">
                <i class="ri-search-line"></i>
                <input type="search" name="search" id="liveSearch" value="{{ request('search') }}" placeholder="Search necklaces, earrings, bracelets…" data-url="{{ route('products.search') }}">
                <div class="search-results shadow" id="liveResults"></div>
            </form>
        </div>
    </div>
</header>

{{-- Mobile nav --}}
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileNav">
    <div class="offcanvas-header"><a href="{{ route('home') }}" class="brand"><img src="{{ \App\Support\Store::logoUrl() }}" alt=""><span>{{ $storeName }}</span></a><button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button></div>
    <div class="offcanvas-body">
        <nav class="mobile-nav">
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('shop') }}">Shop all</a>
            @foreach($nav as $c)<a href="{{ route('shop', ['category' => $c->slug]) }}">{{ $c->name }}</a>@endforeach
            <a href="{{ route('shop', ['sale' => 1]) }}" class="text-sale">Sale</a>
            <a href="{{ route('about') }}">Our story</a>
            <hr>
            @auth('web')
                <a href="{{ route('account') }}">My account</a>
                <a href="{{ route('wishlist.index') }}">Wishlist</a>
            @else
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('register') }}">Create account</a>
            @endauth
        </nav>
    </div>
</div>

{{-- Mini cart --}}
<div class="offcanvas offcanvas-end mini-cart" tabindex="-1" id="miniCart">
    <div class="offcanvas-header border-bottom"><h5 class="offcanvas-title font-serif">Your bag <span class="text-muted fs-6 js-cart-count-text">({{ $cartCount }})</span></h5><button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button></div>
    <div class="offcanvas-body d-flex flex-column p-0">
        <div class="flex-grow-1 overflow-auto p-3" id="miniCartItems">
            @include('frontend.partials.mini-cart-items', ['lines' => $cartLines])
        </div>
        <div class="border-top p-3">
            <div class="d-flex justify-content-between fw-semibold mb-1"><span>Subtotal</span><span class="js-cart-subtotal">{{ money($cartTotal) }}</span></div>
            <p class="small text-muted mb-3">Delivery and taxes calculated at checkout.</p>
            <a href="{{ route('checkout') }}" class="btn btn-ink w-100 mb-2">Checkout</a>
            <a href="{{ route('cart.index') }}" class="btn btn-outline-ink w-100">View bag</a>
        </div>
    </div>
</div>

<main>
    @yield('content')
</main>

<section class="perks">
    <div class="container">
        <div class="row g-4 text-center text-md-start">
            <div class="col-6 col-md-3"><i class="ri-hand-heart-line"></i><div><b>Handcrafted</b><span>Made by skilled artisans</span></div></div>
            <div class="col-6 col-md-3"><i class="ri-truck-line"></i><div><b>Nationwide delivery</b><span>Tracked to your door</span></div></div>
            <div class="col-6 col-md-3"><i class="ri-secure-payment-line"></i><div><b>Secure payment</b><span>Paystack &amp; card</span></div></div>
            <div class="col-6 col-md-3"><i class="ri-customer-service-2-line"></i><div><b>Real support</b><span>Chat with us any time</span></div></div>
        </div>
    </div>
</section>

<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a href="{{ route('home') }}" class="brand brand-light mb-3"><img src="{{ \App\Support\Store::logoUrl() }}" alt=""><span>{{ $storeName }}</span></a>
                <p class="opacity-75 small">Handmade beaded jewellery and accessories celebrating Nigerian craftsmanship — designed to make you feel like royalty.</p>
                <div class="d-flex gap-2 social">
                    <a href="https://www.instagram.com/lorlahtate" target="_blank" rel="noopener" aria-label="Instagram"><i class="ri-instagram-line"></i></a>
                    <a href="https://www.facebook.com/share/16tzffW7Qw/" target="_blank" rel="noopener" aria-label="Facebook"><i class="ri-facebook-circle-line"></i></a>
                    @if(\App\Support\Store::whatsappNumber())<a href="https://wa.me/{{ \App\Support\Store::whatsappNumber() }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="ri-whatsapp-line"></i></a>@endif
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Shop</h6>
                <a href="{{ route('shop') }}">All products</a>
                @foreach($nav->take(4) as $c)<a href="{{ route('shop', ['category' => $c->slug]) }}">{{ $c->name }}</a>@endforeach
                <a href="{{ route('shop', ['sale' => 1]) }}">Sale</a>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Account</h6>
                @auth('web')<a href="{{ route('account') }}">My account</a><a href="{{ route('account') }}#orders">Track an order</a><a href="{{ route('wishlist.index') }}">Wishlist</a>
                @else<a href="{{ route('login') }}">Sign in</a><a href="{{ route('register') }}">Create account</a>@endauth
                <a href="{{ route('cart.index') }}">Shopping bag</a>
            </div>
            <div class="col-lg-4">
                <h6>Get in touch</h6>
                @if(store_setting('store_address'))<p class="small opacity-75 mb-1"><i class="ri-map-pin-line me-1"></i>{{ store_setting('store_address') }}</p>@endif
                @if(store_setting('store_phone'))<p class="small mb-1"><a href="tel:{{ store_setting('store_phone') }}"><i class="ri-phone-line me-1"></i>{{ store_setting('store_phone') }}</a></p>@endif
                @if(store_setting('store_email'))<p class="small mb-1"><a href="mailto:{{ store_setting('store_email') }}"><i class="ri-mail-line me-1"></i>{{ store_setting('store_email') }}</a></p>@endif
                <a href="{{ route('about') }}">Our story</a>
            </div>
        </div>
        <div class="d-flex flex-wrap justify-content-between gap-2 pt-4 mt-4 border-top border-white border-opacity-10 small opacity-75">
            <span>© {{ now()->year }} {{ $storeName }}. All rights reserved.</span>
            <span><i class="ri-lock-line"></i> Payments secured by Paystack &amp; Stripe</span>
        </div>
    </div>
</footer>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastBox" style="z-index:2000"></div>

<script src="{{ asset('admin-theme/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script>
    window.Shop = {
        csrf: document.querySelector('meta[name="csrf-token"]').content,
        loginUrl: @json(route('login')),
        cartUrl: @json(route('cart.store')),
        cartBase: @json(url('cart')),
        wishlistUrl: @json(route('wishlist.store')),
        signedIn: @json(auth('web')->check()),
        flash: {!! json_encode(array_filter(['success' => session('success'), 'error' => session('error'), 'info' => session('info') ?? session('status'), 'warning' => session('warning')]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    };
</script>
<script src="{{ asset('shop-theme/shop.js') }}?v={{ @filemtime(public_path('shop-theme/shop.js')) }}"></script>
@stack('scripts')
</body>
</html>
