@extends('layouts.guest')
@section('title', 'Forgot Password')
@section('hero_badge', 'Account Recovery')
@section('hero_title', 'Recover Access to Your BizPilot Workspace')
@section('hero_subtitle', 'Enter your registered email address and we will generate a secure time-limited password reset link.')

@section('content')
    <div style="margin-bottom:20px;">
        <h1 style="margin:0;font-size:21px;font-weight:800;letter-spacing:-0.02em;">Forgot Password</h1>
        <p style="margin:3px 0 0;font-size:13px;color:var(--bp-text-muted);">Receive a secure reset token for your account</p>
    </div>

    @if(session('success'))
        <div class="bp-alert bp-alert-success">
            <div>
                {{ session('success') }}
                @if(session('reset_preview_url'))
                    <div style="margin-top:8px;">
                        <a href="{{ session('reset_preview_url') }}" class="bp-btn bp-btn-sm bp-btn-primary">Open Reset Password Link →</a>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="bp-alert bp-alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" style="display:flex;flex-direction:column;gap:14px;">
        @csrf
        <div class="bp-field">
            <label class="bp-label" for="email">Registered Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@company.com" class="bp-input" required autofocus>
        </div>
        <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;padding:11px;">Send Reset Link</button>
    </form>

    <div style="margin-top:18px;display:flex;justify-content:space-between;font-size:13px;">
        <a href="{{ route('login') }}">← Admin & Team Login</a>
        <a href="{{ route('user.login') }}">Customer Login →</a>
    </div>
@endsection
