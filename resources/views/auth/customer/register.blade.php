@extends('layouts.auth')
@section('title', 'Create account')
@section('content')
    <h2>Create your account</h2>
    <p class="lead-sub">It takes less than a minute — your cart comes with you.</p>

    @include('auth.partials-google', ['label' => 'Sign up with Google'])

    <form method="POST" action="{{ route('register') }}" data-once novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="name">Full name</label>
            <div class="input-icon"><i class="ri-user-3-line"></i>
                <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus autocomplete="name">
            </div>
            @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="row g-3 mb-3">
            <div class="col-sm-7">
                <label class="form-label" for="email">Email</label>
                <div class="input-icon"><i class="ri-mail-line"></i>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
                </div>
                @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-5">
                <label class="form-label" for="phone">Phone <span class="text-muted fw-normal">(optional)</span></label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" autocomplete="tel">
                @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <div class="input-icon"><i class="ri-lock-2-line"></i>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                <button type="button" class="toggle-pass" aria-label="Show password"><i class="ri-eye-line"></i></button>
            </div>
            <div class="form-text">At least 8 characters, with letters and numbers.</div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Confirm password</label>
            <div class="input-icon"><i class="ri-lock-2-line"></i>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
            </div>
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" name="terms" id="terms" value="1" {{ old('terms') ? 'checked' : '' }}>
            <label class="form-check-label small" for="terms">I agree to the store's terms and privacy policy</label>
            @error('terms')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn-brand">Create account</button>
    </form>

    <p class="text-center mt-4 mb-0 small">Already have an account? <a href="{{ route('login') }}" class="auth-link">Sign in</a></p>
@endsection
