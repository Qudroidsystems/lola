@extends('layouts.auth', ['isAdmin' => $isAdmin ?? false])
@section('title', 'Reset password')
@section('content')
    <div class="mb-3"><span class="d-inline-flex align-items-center justify-content-center rounded-4" style="width:56px;height:56px;background:color-mix(in srgb, var(--brand) 14%, #fff);color:var(--brand-dark);font-size:26px"><i class="ri-key-2-line"></i></span></div>
    <h2>Forgot your password?</h2>
    <p class="lead-sub">Enter the email on your account and we'll send you a secure link to choose a new one.</p>

    <form method="POST" action="{{ route('password.email') }}" data-once novalidate>
        @csrf
        <div class="mb-4">
            <label class="form-label" for="email">Email address</label>
            <div class="input-icon"><i class="ri-mail-line"></i>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="email">
            </div>
            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn-brand">Email me a reset link</button>
    </form>

    <p class="text-center mt-4 mb-0 small">
        Remembered it? <a href="{{ ($isAdmin ?? false) ? route('admin.login') : route('login') }}" class="auth-link">Back to sign in</a>
    </p>
@endsection
