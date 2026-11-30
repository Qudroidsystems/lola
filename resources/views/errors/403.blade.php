@php
    $u = auth()->user();
    $staff = $u && method_exists($u, 'isStaff') && $u->isStaff();
    $msg = $exception->getMessage();
    $msg = (!$msg || str_contains($msg, 'necessary access rights') || str_contains($msg, 'does not have the right permissions')) ? "Your role doesn't include access to this page." : $msg;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>No access</title>
    <link href="{{ asset('admin-theme/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-theme/css/icons.min.css') }}" rel="stylesheet">
    <style>body{min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f1f5f9;font-family:system-ui,sans-serif}.box{max-width:440px;background:#fff;border-radius:20px;padding:40px;text-align:center;box-shadow:0 10px 30px rgba(15,23,42,.08)}.ico{width:72px;height:72px;border-radius:50%;background:#fef3c7;color:#b45309;font-size:34px;display:inline-flex;align-items:center;justify-content:center}</style>
</head>
<body>
<div class="box">
    <div class="ico mb-3"><i class="ri-lock-2-line"></i></div>
    <h4>You don't have access to this page</h4>
    <p class="text-muted">{{ $msg }} If you need it, ask a Super Admin to update your role under <b>Staff &amp; access → Roles</b>.</p>
    <a href="{{ $staff ? route('dashboard') : route('home') }}" class="btn btn-dark mt-2">{{ $staff ? 'Back to dashboard' : 'Back to the shop' }}</a>
</div>
</body>
</html>
