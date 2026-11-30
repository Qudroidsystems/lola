@extends('layouts.auth', ['isAdmin' => true])
@section('title', 'Admin sign in')
@section('content')
    <span class="badge rounded-pill text-bg-light border mb-3"><i class="ri-shield-keyhole-line me-1"></i> Staff only</span>
    <h2>Admin sign in</h2>
    <p class="lead-sub">Use your staff account to manage the store.</p>

    <form method="POST" action="{{ route('admin.login.submit') }}" data-once novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Work email</label>
            <div class="input-icon"><i class="ri-mail-line"></i>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
            </div>
            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label class="form-label" for="password">Password</label>
                <a href="{{ route('admin.password.request') }}" class="auth-link small">Forgot password?</a>
            </div>
            <div class="input-icon"><i class="ri-lock-2-line"></i>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                <button type="button" class="toggle-pass" aria-label="Show password"><i class="ri-eye-line"></i></button>
            </div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Remember this device</label>
        </div>
        <button type="submit" class="btn-brand"><i class="ri-login-box-line me-1"></i> Sign in to admin</button>
    </form>

    <div class="switch-note text-center">Shopping with us? <a href="{{ route('login') }}" class="auth-link">Go to the customer sign in</a></div>
@endsection
