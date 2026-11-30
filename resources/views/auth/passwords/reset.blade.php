@extends('layouts.auth', ['isAdmin' => $isAdmin ?? false])
@section('title', 'Choose a new password')
@section('content')
    <h2>Choose a new password</h2>
    <p class="lead-sub">Make it something you haven't used here before.</p>

    <form method="POST" action="{{ route('password.update') }}" data-once novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <div class="input-icon"><i class="ri-mail-line"></i>
                <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
            </div>
            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">New password</label>
            <div class="input-icon"><i class="ri-lock-2-line"></i>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autofocus autocomplete="new-password">
                <button type="button" class="toggle-pass" aria-label="Show password"><i class="ri-eye-line"></i></button>
            </div>
            <div class="form-text">At least 8 characters, with letters and numbers.</div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
            <label class="form-label" for="password-confirm">Confirm new password</label>
            <div class="input-icon"><i class="ri-lock-2-line"></i>
                <input id="password-confirm" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
            </div>
        </div>
        <button type="submit" class="btn-brand">Reset password</button>
    </form>
@endsection
