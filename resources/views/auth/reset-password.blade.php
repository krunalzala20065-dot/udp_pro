@extends('layouts.guest')
@section('title', 'Reset Password')
@section('hero_badge', 'Account Recovery')
@section('hero_title', 'Set a New Secure Password')
@section('hero_subtitle', 'Choose a strong password for your BizPilot operations or customer account.')

@section('content')
    <div style="margin-bottom:20px;">
        <h1 style="margin:0;font-size:21px;font-weight:800;letter-spacing:-0.02em;">Reset Password</h1>
        <p style="margin:3px 0 0;font-size:13px;color:var(--bp-text-muted);">Create your new account password below</p>
    </div>

    @if($errors->any())
        <div class="bp-alert bp-alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" style="display:flex;flex-direction:column;gap:14px;">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="bp-field">
            <label class="bp-label" for="email">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="bp-input" required>
        </div>
        <div class="bp-field">
            <label class="bp-label" for="password">New Password</label>
            <input id="password" type="password" name="password" class="bp-input" required autofocus>
        </div>
        <div class="bp-field">
            <label class="bp-label" for="password_confirmation">Confirm Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="bp-input" required>
        </div>
        <button type="submit" class="bp-btn bp-btn-emerald" style="width:100%;padding:11px;">Update Password</button>
    </form>
@endsection
