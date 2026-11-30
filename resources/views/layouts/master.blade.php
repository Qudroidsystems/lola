<!doctype html>
<html lang="en" data-layout="vertical" data-sidebar="dark" data-sidebar-size="lg" data-preloader="disable" data-theme="default" data-topbar="light" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <title>@yield('title', $pagetitle ?? 'Admin') | {{ $storeName ?? config('app.name') }} Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ \App\Support\Store::logoUrl() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com/">
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="{{ asset('admin-theme/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/app.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/custom.min.css') }}" rel="stylesheet">
    <script src="{{ asset('admin-theme/js/layout.js') }}"></script>
    <script src="{{ asset('admin-theme/js/portal-theme.js') }}"></script>
    <link href="{{ asset('admin-theme/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/cb-ui.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/portal-theme.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/lola-admin.css') }}?v={{ @filemtime(public_path('admin-theme/css/lola-admin.css')) }}" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    @stack('styles')
</head>

<body class="cb-ui">
@php
    $authUser = auth()->user();
    $navPending = \App\Models\Order::where('status', 'pending')->count();
    $navToShip = \App\Models\Order::where('payment_status', 'paid')->where('status', 'processing')->count();
    $navLowStock = \App\Models\Product::lowStock()->count();
    $navAlerts = $navPending + $navToShip + $navLowStock;
    $is = fn (...$patterns) => request()->routeIs(...$patterns);
@endphp

<div id="layout-wrapper">

    {{-- ========== SIDEBAR ========== --}}
    <div class="app-menu navbar-menu">
        <div class="navbar-brand-box">
            <a href="{{ route('dashboard') }}" class="logo logo-dark">
                <span class="logo-sm"><img src="{{ \App\Support\Store::logoUrl() }}" alt="" class="brand-logo-sm"></span>
                <span class="logo-lg brand-lockup"><img src="{{ \App\Support\Store::logoUrl() }}" alt="" class="brand-logo"><span>{{ $storeName }}</span></span>
            </a>
            <a href="{{ route('dashboard') }}" class="logo logo-light">
                <span class="logo-sm"><img src="{{ \App\Support\Store::logoUrl() }}" alt="" class="brand-logo-sm"></span>
                <span class="logo-lg brand-lockup"><img src="{{ \App\Support\Store::logoUrl() }}" alt="" class="brand-logo"><span>{{ $storeName }}</span></span>
            </a>
            <button type="button" class="btn btn-sm p-0 fs-3xl header-item float-end btn-vertical-sm-hover" id="vertical-hover">
                <i class="ri-record-circle-line"></i>
            </button>
        </div>

        <div id="scrollbar">
            <div class="container-fluid">
                <div id="two-column-menu"></div>
                <ul class="navbar-nav" id="navbar-nav">
                    <li class="menu-title"><span>Overview</span></li>
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $is('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="ri-dashboard-2-line"></i> <span>Dashboard</span>
                        </a>
                    </li>

                    <li class="menu-title"><span>Sales</span></li>
@if($authUser->can('View orders') || $authUser->can('Update orders'))
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $is('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">
                            <i class="ri-shopping-bag-3-line"></i> <span>Orders</span>
                            @if($navPending)<span class="badge rounded-pill bg-danger ms-auto">{{ $navPending }}</span>@endif
                        </a>
                    </li>
                    @endif
@if($authUser->can('View transactions'))
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $is('transactions.*') ? 'active' : '' }}" href="{{ route('transactions.index') }}">
                            <i class="ri-bank-card-line"></i> <span>Transactions</span>
                        </a>
                    </li>
                    @endif
@if($authUser->can('Use point of sale'))
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $is('pos.*') ? 'active' : '' }}" href="{{ route('pos.index') }}">
                            <i class="ri-store-3-line"></i> <span>Point of sale</span>
                        </a>
                    </li>
                    @endif
@if($authUser->can('View sales report'))
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $is('sales.*') ? 'active' : '' }}" href="{{ route('sales.index') }}">
                            <i class="ri-line-chart-line"></i> <span>Sales report</span>
                        </a>
                    </li>
                    @endif

@if($authUser->can('View products') || $authUser->can('Create products') || $authUser->can('Manage catalogue') || $authUser->can('Update stock'))
                    <li class="menu-title"><span>Catalogue</span></li>
                    @php $catOpen = $is('product.*', 'stocks.*', 'category.*', 'brand.*', 'tag.*', 'unit.*', 'variant.*', 'store.*'); @endphp
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $catOpen ? '' : 'collapsed' }}" href="#sidebarCatalogue" data-bs-toggle="collapse" role="button" aria-expanded="{{ $catOpen ? 'true' : 'false' }}">
                            <i class="ri-t-shirt-2-line"></i> <span>Products</span>
                        </a>
                        <div class="collapse menu-dropdown {{ $catOpen ? 'show' : '' }}" id="sidebarCatalogue">
                            <ul class="nav nav-sm flex-column">
                                @if($authUser->can('View products') || $authUser->can('Update products'))<li class="nav-item"><a href="{{ route('product.index') }}" class="nav-link {{ $is('product.index', 'product.edit', 'product.show') && !request('stock') ? 'active' : '' }}">All products</a></li>@endif
                                @can('Create products')<li class="nav-item"><a href="{{ route('product.create') }}" class="nav-link {{ $is('product.create') ? 'active' : '' }}">Add product</a></li>@endcan
                                <li class="nav-item"><a href="{{ route('product.index', ['stock' => 'low']) }}" class="nav-link {{ request('stock') === 'low' ? 'active' : '' }}">Low stock @if($navLowStock)<span class="badge bg-warning-subtle text-warning ms-1">{{ $navLowStock }}</span>@endif</a></li>
                                <li class="nav-item"><a href="{{ route('stocks.index') }}" class="nav-link {{ $is('stocks.*') ? 'active' : '' }}">Stock movements</a></li>
                                @can('Manage catalogue')<li class="nav-item"><a href="{{ route('category.index') }}" class="nav-link {{ $is('category.*') ? 'active' : '' }}">Categories</a></li>@endcan
                                @can('Manage catalogue')<li class="nav-item"><a href="{{ route('brand.index') }}" class="nav-link {{ $is('brand.*') ? 'active' : '' }}">Brands</a></li>@endcan
                                @can('Manage catalogue')<li class="nav-item"><a href="{{ route('tag.index') }}" class="nav-link {{ $is('tag.*') ? 'active' : '' }}">Tags</a></li>@endcan
                                @can('Manage catalogue')<li class="nav-item"><a href="{{ route('variant.index') }}" class="nav-link {{ $is('variant.*') ? 'active' : '' }}">Variants</a></li>@endcan
                                @can('Manage catalogue')<li class="nav-item"><a href="{{ route('unit.index') }}" class="nav-link {{ $is('unit.*') ? 'active' : '' }}">Units</a></li>@endcan
                                @can('Manage catalogue')<li class="nav-item"><a href="{{ route('store.index') }}" class="nav-link {{ $is('store.*') ? 'active' : '' }}">Stores / warehouses</a></li>@endcan
                            </ul>
                        </div>
                    </li>

                    @endif
                    <li class="menu-title"><span>People</span></li>
@if($authUser->can('View customers') || $authUser->can('Update customers'))
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $is('shop-customers.*') ? 'active' : '' }}" href="{{ route('shop-customers.index') }}">
                            <i class="ri-user-heart-line"></i> <span>Customers</span>
                        </a>
                    </li>
                    @endif
@if($authUser->can('View user') || $authUser->can('View role') || $authUser->can('View permission'))
                    @php $usersOpen = $is('users.*', 'roles.*', 'permissions.*', 'login-activity.*', 'user.overview', 'user.settings', 'users.overview', 'users.settings'); @endphp
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $usersOpen ? '' : 'collapsed' }}" href="#sidebarUsers" data-bs-toggle="collapse" role="button" aria-expanded="{{ $usersOpen ? 'true' : 'false' }}">
                            <i class="ri-shield-user-line"></i> <span>Staff &amp; access</span>
                        </a>
                        <div class="collapse menu-dropdown {{ $usersOpen ? 'show' : '' }}" id="sidebarUsers">
                            <ul class="nav nav-sm flex-column">
                                @can('View user')<li class="nav-item"><a href="{{ route('users.index') }}" class="nav-link {{ $is('users.*') ? 'active' : '' }}">Users</a></li>@endcan
                                @can('View role')<li class="nav-item"><a href="{{ route('roles.index') }}" class="nav-link {{ $is('roles.*') ? 'active' : '' }}">Roles</a></li>@endcan
                                @can('View permission')<li class="nav-item"><a href="{{ route('permissions.index') }}" class="nav-link {{ $is('permissions.*') ? 'active' : '' }}">Permissions</a></li>@endcan
                                @can('View user')<li class="nav-item"><a href="{{ route('login-activity.index') }}" class="nav-link {{ $is('login-activity.*') ? 'active' : '' }}">Login activity</a></li>@endcan
                            </ul>
                        </div>
                    </li>

                    @endif
                    <li class="menu-title"><span>Store</span></li>
@if($authUser->can('Manage store settings'))
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $is('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                            <i class="ri-settings-4-line"></i> <span>Store settings</span>
                        </a>
                    </li>
                    @endif
                    <li class="nav-item">
                        <a class="nav-link menu-link" href="{{ route('home') }}" target="_blank" rel="noopener">
                            <i class="ri-store-2-line"></i> <span>View shop</span> <i class="ri-external-link-line ms-auto fs-sm opacity-50"></i>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="sidebar-footer">
            <div class="sidebar-footer-user">
                @if($authUser->avatar_url)
                    <img src="{{ $authUser->avatar_url }}" alt="">
                @else
                    <span class="sidebar-footer-avatar-initials">{{ $authUser->initials }}</span>
                @endif
                <div class="sidebar-footer-user-info">
                    <div class="sidebar-footer-user-name">{{ $authUser->name }}</div>
                    <div class="sidebar-footer-user-role">{{ $authUser->roles->first()->name ?? 'Staff' }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="sidebar-logout-btn"><i class="mdi mdi-logout"></i><span>Sign out</span></button>
            </form>
        </div>
        <div class="sidebar-background"></div>
    </div>
    <div class="vertical-overlay" id="vertical-overlay"></div>

    {{-- ========== TOPBAR ========== --}}
    <header id="page-topbar">
        <div class="layout-width">
            <div class="navbar-header">
                <div class="d-flex align-items-center">
                    <button type="button" class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger shadow-none" id="topnav-hamburger-icon" aria-label="Toggle menu">
                        <span class="hamburger-icon"><span></span><span></span><span></span></span>
                    </button>
                    <form class="app-search d-none d-md-block" action="{{ route('orders.index') }}" method="GET" role="search">
                        <div class="position-relative">
                            <input type="search" class="form-control" name="q" placeholder="Find an order, customer, email…" value="{{ request()->routeIs('orders.index') ? request('q') : '' }}" autocomplete="off">
                            <span class="mdi mdi-magnify search-widget-icon"></span>
                        </div>
                    </form>
                </div>

                <div class="d-flex align-items-center gap-1">
                    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-sm btn-soft-secondary d-none d-sm-inline-flex align-items-center gap-1 me-2">
                        <i class="ri-store-2-line"></i> View shop
                    </a>

                    <button type="button" class="btn btn-icon btn-topbar btn-ghost-dark rounded-circle" id="theme-toggle-btn" title="Toggle dark mode" aria-label="Toggle dark mode">
                        <i class="ri-moon-line fs-3xl" id="theme-icon"></i>
                    </button>

                    <div class="dropdown topbar-head-dropdown header-item">
                        <button type="button" class="btn btn-icon btn-topbar btn-ghost-dark rounded-circle position-relative" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                            <i class="ri-notification-3-line fs-3xl"></i>
                            @if($navAlerts)<span class="position-absolute topbar-badge fs-3xs translate-middle badge rounded-pill bg-danger">{{ $navAlerts }}</span>@endif
                        </button>
                        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end p-0">
                            <div class="p-3 border-bottom"><h6 class="m-0 fs-md">Needs attention</h6></div>
                            <div class="list-group list-group-flush">
                                <a href="{{ route('orders.index', ['status' => 'pending']) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3">
                                    <span class="avatar-xs"><span class="avatar-title rounded-circle bg-warning-subtle text-warning"><i class="ri-time-line"></i></span></span>
                                    <span class="flex-grow-1">New / pending orders</span><span class="badge bg-warning">{{ $navPending }}</span>
                                </a>
                                <a href="{{ route('orders.index', ['status' => 'processing', 'payment_status' => 'paid']) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3">
                                    <span class="avatar-xs"><span class="avatar-title rounded-circle bg-info-subtle text-info"><i class="ri-truck-line"></i></span></span>
                                    <span class="flex-grow-1">Paid, ready to ship</span><span class="badge bg-info">{{ $navToShip }}</span>
                                </a>
                                <a href="{{ route('product.index', ['stock' => 'low']) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3">
                                    <span class="avatar-xs"><span class="avatar-title rounded-circle bg-danger-subtle text-danger"><i class="ri-error-warning-line"></i></span></span>
                                    <span class="flex-grow-1">Low stock products</span><span class="badge bg-danger">{{ $navLowStock }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="dropdown ms-sm-2 header-item topbar-user">
                        <button type="button" class="btn shadow-none" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="d-flex align-items-center">
                                @if($authUser->avatar_url)
                                    <img class="rounded-circle header-profile-user" src="{{ $authUser->avatar_url }}" alt="">
                                @else
                                    <span class="avatar-xs"><span class="avatar-title rounded-circle bg-primary text-white fw-semibold">{{ $authUser->initials }}</span></span>
                                @endif
                                <span class="text-start ms-xl-2">
                                    <span class="d-none d-xl-inline-block ms-1 fw-medium user-name-text">{{ $authUser->name }}</span>
                                    <span class="d-none d-xl-block ms-1 fs-xs text-muted user-name-sub-text">{{ $authUser->roles->first()->name ?? 'Staff' }}</span>
                                </span>
                            </span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <h6 class="dropdown-header">Admin account · {{ $authUser->email }}</h6>
                            @if($authUser->last_login_at)<div class="px-3 pb-2 small text-muted">Signed in {{ $authUser->last_login_at->diffForHumans() }}</div>@endif
                            <a class="dropdown-item" href="{{ route('users.show', $authUser->id) }}"><i class="mdi mdi-account-circle text-muted fs-lg align-middle me-1"></i> My profile</a>
                            <a class="dropdown-item" href="{{ route('users.settings', $authUser->id) }}"><i class="mdi mdi-account-cog-outline text-muted fs-lg align-middle me-1"></i> Profile settings</a>
                            @can('Manage store settings')<a class="dropdown-item" href="{{ route('settings.index') }}"><i class="mdi mdi-cog-outline text-muted fs-lg align-middle me-1"></i> Store settings</a>@endcan
                            @can('View user')<a class="dropdown-item" href="{{ route('login-activity.index') }}"><i class="mdi mdi-shield-account-outline text-muted fs-lg align-middle me-1"></i> Login activity</a>@endcan
                            <a class="dropdown-item" href="{{ route('home') }}" target="_blank"><i class="mdi mdi-storefront-outline text-muted fs-lg align-middle me-1"></i> View shop</a>
                            <div class="dropdown-divider"></div>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button class="dropdown-item" type="submit"><i class="mdi mdi-logout text-muted fs-lg align-middle me-1"></i> Sign out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- ========== CONTENT ========== --}}
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('layouts.partials.flash')
                @yield('content')
            </div>
        </div>
        <footer class="footer">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">{{ now()->year }} © {{ $storeName }}</div>
                    <div class="col-sm-6"><div class="text-sm-end d-none d-sm-block">Built by <a href="https://qudroids.com" target="_blank" rel="noopener" class="fw-semibold">Qudroid Systems</a></div></div>
                </div>
            </div>
        </footer>
    </div>
</div>

<button class="btn btn-dark btn-icon" id="back-to-top" aria-label="Back to top"><i class="ri-arrow-up-line"></i></button>
<div id="preloader"><div id="status"><div class="spinner-border text-primary avatar-sm" role="status"><span class="visually-hidden">Loading...</span></div></div></div>

<script src="{{ asset('admin-theme/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('admin-theme/libs/simplebar/simplebar.min.js') }}"></script>
<script src="{{ asset('admin-theme/js/app.js') }}"></script>
<script src="{{ asset('admin-theme/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<script>
// Shared photo check for every upload in the admin (size + type), before anything is sent.
window.lolaUpload = {
    max: {{ \App\Support\Uploads::maxKilobytes() * 1024 }},
    label: @json(\App\Support\Uploads::maxLabel()),
    types: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
    problem: function (f) {
        if (!f) return null;
        if (this.types.indexOf(f.type) === -1) {
            return /hei[cf]/i.test(f.name + f.type)
                ? f.name + ' is an iPhone HEIC photo. Please convert it to JPG first (or set Camera → Formats → Most Compatible).'
                : f.name + ' is not a JPG, PNG, WebP or GIF image.';
        }
        if (f.size > this.max) return f.name + ' is ' + (f.size / 1048576).toFixed(1) + ' MB — the limit is ' + this.label + '.';
        return null;
    },
    /** Returns true if the input's file is fine; otherwise warns, clears it and returns false. */
    check: function (input) {
        var msg = this.problem(input.files && input.files[0]);
        if (msg) {
            if (window.Swal) { Swal.fire('Photo not accepted', msg, 'warning'); } else { alert(msg); }
            input.value = '';
            return false;
        }
        return true;
    }
};
</script>
<script>
    window.Lola = {
        csrf: document.querySelector('meta[name="csrf-token"]').content,
        currency: @json(\App\Support\Store::symbol()),
        reopen: @json($errors->any() ? old('_modal') : null),
        flash: {!! json_encode(array_filter(['success' => session('success'), 'error' => session('error'), 'warning' => session('warning'), 'info' => session('status')]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
    };
</script>
<script src="{{ asset('admin-theme/js/lola-admin.js') }}?v={{ @filemtime(public_path('admin-theme/js/lola-admin.js')) }}"></script>
@stack('scripts')
</body>
</html>
