@php($isAdmin = $isAdmin ?? false)
<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <title>@yield('title') | {{ $storeName ?? config('app.name') }}{{ $isAdmin ? ' Admin' : '' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ \App\Support\Store::logoUrl() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com/">
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/icons.min.css') }}" rel="stylesheet">
    <style>
        :root { --brand: {{ $isAdmin ? '#0d9488' : '#b0896a' }}; --brand-dark: {{ $isAdmin ? '#0f766e' : '#8a6a50' }}; --ink: #0f172a; --muted: #64748b; --line: #e2e8f0; }
        * { box-sizing: border-box; }
        body { font-family: 'DM Sans', system-ui, sans-serif; color: var(--ink); background: {{ $isAdmin ? '#f1f5f9' : '#faf7f4' }}; min-height: 100vh; margin: 0; }
        .auth-shell { min-height: 100vh; display: grid; grid-template-columns: 1.05fr 1fr; }
        .auth-aside { position: relative; overflow: hidden; color: #fff; padding: 48px 56px; display: flex; flex-direction: column; justify-content: space-between;
            background: {{ $isAdmin ? 'linear-gradient(135deg, #0f2342 0%, #1e4a7e 55%, #0d9488 100%)' : 'linear-gradient(160deg, rgba(25,18,14,.78), rgba(25,18,14,.35)), url(' . asset('ruby/ruby/assets/img/home_6_slide_1.jpg') . ') center/cover, #2b211b' }}; }
        .auth-aside::before { content: ''; position: absolute; top: -120px; right: -120px; width: 380px; height: 380px; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,.10), transparent 70%); }
        .auth-brand { display: flex; align-items: center; gap: 12px; font-weight: 700; font-size: 20px; color: #fff; text-decoration: none; position: relative; }
        .auth-brand img { width: 44px; height: 44px; border-radius: 12px; object-fit: cover; background: #fff; }
        .auth-aside h1 { font-family: 'Playfair Display', Georgia, serif; font-size: 40px; line-height: 1.15; margin: 0 0 14px; position: relative; }
        .auth-aside p { color: rgba(255,255,255,.78); font-size: 15px; max-width: 440px; position: relative; }
        .auth-points { list-style: none; padding: 0; margin: 26px 0 0; position: relative; }
        .auth-points li { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; font-size: 14px; color: rgba(255,255,255,.88); }
        .auth-points i { width: 30px; height: 30px; border-radius: 9px; background: rgba(255,255,255,.14); display: inline-flex; align-items: center; justify-content: center; font-size: 15px; }
        .auth-main { display: flex; align-items: center; justify-content: center; padding: 40px 24px; }
        .auth-card { width: 100%; max-width: 430px; }
        .auth-card h2 { font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: 30px; margin-bottom: 6px; }
        .auth-card .lead-sub { color: var(--muted); font-size: 14px; margin-bottom: 26px; }
        .form-label { font-weight: 600; font-size: 13px; margin-bottom: 6px; }
        .form-control { border: 1.5px solid var(--line); border-radius: 12px; padding: 11px 14px; font-size: 14px; }
        .form-control:focus { border-color: var(--brand); box-shadow: 0 0 0 4px color-mix(in srgb, var(--brand) 15%, transparent); }
        .input-icon { position: relative; }
        .input-icon > i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 17px; pointer-events: none; }
        .input-icon .form-control { padding-left: 42px; }
        .input-icon .toggle-pass { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); border: 0; background: none; color: var(--muted); padding: 6px 8px; }
        .btn-brand { background: var(--brand); border: 0; color: #fff; border-radius: 12px; padding: 12px 16px; font-weight: 600; font-size: 15px; width: 100%; transition: background .15s, transform .15s; }
        .btn-brand:hover, .btn-brand:focus { background: var(--brand-dark); color: #fff; transform: translateY(-1px); }
        .btn-google { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; border: 1.5px solid var(--line); background: #fff; color: var(--ink); border-radius: 12px; padding: 11px 16px; font-weight: 600; font-size: 14px; text-decoration: none; transition: border-color .15s, box-shadow .15s; }
        .btn-google:hover { border-color: #cbd5e1; box-shadow: 0 4px 14px rgba(15,23,42,.08); color: var(--ink); }
        .divider { display: flex; align-items: center; gap: 12px; color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: .6px; margin: 22px 0; }
        .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: var(--line); }
        .auth-link { color: var(--brand-dark); font-weight: 600; text-decoration: none; }
        .auth-link:hover { text-decoration: underline; color: var(--brand-dark); }
        .alert { border-radius: 12px; font-size: 13.5px; }
        .switch-note { font-size: 13px; color: var(--muted); border-top: 1px solid var(--line); margin-top: 26px; padding-top: 18px; }
        .form-check-input:checked { background-color: var(--brand); border-color: var(--brand); }
        @media (max-width: 991.98px) {
            .auth-shell { grid-template-columns: 1fr; }
            .auth-aside { padding: 28px 24px; min-height: auto; }
            .auth-aside h1 { font-size: 26px; }
            .auth-aside .auth-points, .auth-aside .aside-foot { display: none; }
        }
    </style>
</head>
<body>
<div class="auth-shell">
    <aside class="auth-aside">
        <a class="auth-brand" href="{{ $isAdmin ? route('admin.login') : route('home') }}">
            <img src="{{ \App\Support\Store::logoUrl() }}" alt="">
            <span>{{ $storeName ?? config('app.name') }}@if($isAdmin)<small class="d-block fw-normal opacity-75" style="font-size:12px">Admin console</small>@endif</span>
        </a>
        <div class="mt-4">
            @if($isAdmin)
                <h1>Run your store with confidence.</h1>
                <p>Orders, payments, stock and sales — all in one place.</p>
                <ul class="auth-points">
                    <li><i class="ri-shopping-bag-3-line"></i> Track and fulfil every order</li>
                    <li><i class="ri-bank-card-line"></i> Reconcile Paystack &amp; Stripe payments</li>
                    <li><i class="ri-line-chart-line"></i> Accurate sales and revenue reports</li>
                </ul>
            @else
                <h1>Style that feels like you.</h1>
                <p>Sign in to check out faster, track your orders and keep your wishlist in one place.</p>
                <ul class="auth-points">
                    <li><i class="ri-truck-line"></i> Track every order from checkout to delivery</li>
                    <li><i class="ri-secure-payment-line"></i> Secure payments with Paystack &amp; Stripe</li>
                    <li><i class="ri-heart-3-line"></i> Save favourites to your wishlist</li>
                </ul>
            @endif
        </div>
        <div class="aside-foot small opacity-75 position-relative">© {{ now()->year }} {{ $storeName ?? config('app.name') }}</div>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            @if (session('status'))
                <div class="alert alert-success d-flex gap-2"><i class="ri-checkbox-circle-line fs-5"></i><div>{{ session('status') }}</div></div>
            @endif
            @if (session('success'))
                <div class="alert alert-success d-flex gap-2"><i class="ri-checkbox-circle-line fs-5"></i><div>{{ session('success') }}</div></div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger d-flex gap-2"><i class="ri-error-warning-line fs-5"></i><div>{{ session('error') }}</div></div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
<script>
    document.querySelectorAll('.toggle-pass').forEach(function (b) {
        b.addEventListener('click', function () {
            var i = b.parentElement.querySelector('input');
            var show = i.type === 'password';
            i.type = show ? 'text' : 'password';
            b.innerHTML = show ? '<i class="ri-eye-off-line"></i>' : '<i class="ri-eye-line"></i>';
        });
    });
    document.querySelectorAll('form[data-once]').forEach(function (f) {
        f.addEventListener('submit', function () {
            var b = f.querySelector('button[type=submit]');
            if (b) { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Please wait…'; }
        });
    });
</script>
</body>
</html>
