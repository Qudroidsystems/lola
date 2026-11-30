@extends('layouts.auth')
@section('title', 'Sign in')
@section('content')
    <h2>Welcome back</h2>
    <p class="lead-sub">Sign in to your account to continue shopping.</p>

    @include('auth.partials-google', ['label' => 'Sign in with Google'])

    <form method="POST" action="{{ route('login') }}" data-once novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <div class="input-icon">
                <i class="ri-mail-line"></i>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com" required autofocus autocomplete="email">
            </div>
            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label class="form-label" for="password">Password</label>
                <a href="{{ route('password.request') }}" class="auth-link small">Forgot password?</a>
            </div>
            <div class="input-icon">
                <i class="ri-lock-2-line"></i>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Your password" required autocomplete="current-password">
                <button type="button" class="toggle-pass" aria-label="Show password"><i class="ri-eye-line"></i></button>
            </div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label small" for="remember">Keep me signed in</label>
        </div>
        <button type="submit" class="btn-brand">Sign in</button>
    </form>

    <p class="text-center mt-4 mb-0 small">New here? <a href="{{ route('register') }}" class="auth-link">Create an account</a></p>
    <p class="text-center mt-2 mb-0 small"><a href="{{ route('shop') }}" class="text-muted text-decoration-none"><i class="ri-arrow-left-line"></i> Continue shopping</a></p>
    <p class="text-center mt-3 mb-0 small text-muted">Store staff? <a href="{{ route('admin.login') }}" class="text-muted">Sign in to the admin</a></p>
@endsection
