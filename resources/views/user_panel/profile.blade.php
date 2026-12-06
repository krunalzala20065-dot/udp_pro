@extends('layouts.user')
@section('title', 'Profile, Avatar & Security')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">My Profile, Avatar & Account Security</h1>
        <p class="bp-page-sub">Customize your user avatar, update contact info, or change your login email & password</p>
    </div>
</div>

<div class="bp-grid bp-grid-2" style="margin-bottom:20px;">
    <!-- Avatar & Personal Profile -->
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Avatar & Personal Information</h2>
            <span class="bp-badge bp-badge-emerald">USER ACCOUNT</span>
        </div>
        <div class="bp-card-body">
            <form method="POST" action="{{ route('user.profile.update') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px;">
                @csrf @method('PUT')

                <div style="display:flex;align-items:center;gap:16px;padding:12px;border-radius:12px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);">
                    <x-user-avatar :user="$user" :size="62" :font-size="22" />
                    <div>
                        <div style="font-weight:700;font-size:15px;">{{ $user->name }}</div>
                        <div style="font-size:12.5px;color:var(--bp-text-muted);">Upload a custom photo or choose a preset avatar below</div>
                    </div>
                </div>

                <div class="bp-field">
                    <label class="bp-label">Upload Custom Avatar Image (JPG, PNG, WEBP · Max 2MB)</label>
                    <input type="file" name="avatar_file" accept="image/png,image/jpeg,image/webp" class="bp-input">
                </div>

                <div class="bp-field">
                    <label class="bp-label">Or Choose a Preset Avatar</label>
                    <div class="bp-avatar-picker">
                        @foreach(['preset:rocket' => '🚀', 'preset:star' => '⭐', 'preset:gem' => '💎', 'preset:fox' => '🦊', 'preset:owl' => '🦉', 'preset:spark' => '⚡', 'preset:crown' => '👑', 'initials' => $user->initials()] as $val => $label)
                            <label class="bp-avatar-option">
                                <input type="radio" name="avatar_preset" value="{{ $val }}" @checked(($user->avatar_path ?? 'initials') === $val)>
                                <span class="bp-avatar-tile" style="{{ $val === 'initials' ? 'font-size:14px;font-weight:800;' : '' }}">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="bp-form-grid">
                    <div class="bp-field">
                        <label class="bp-label">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="bp-input">
                    </div>
                </div>

                <div class="bp-form-grid">
                    <div class="bp-field">
                        <label class="bp-label">City</label>
                        <input type="text" name="city" value="{{ old('city', $customer?->city) }}" class="bp-input">
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Avatar Theme Color</label>
                        <select name="avatar_color" class="bp-select">
                            @foreach(['#0D9488' => 'Emerald Teal', '#0284C7' => 'Sky Blue', '#4F46E5' => 'Indigo', '#7C3AED' => 'Violet', '#DB2777' => 'Rose', '#D97706' => 'Amber'] as $hex => $label)
                                <option value="{{ $hex }}" @selected(old('avatar_color', $user->avatar_color) === $hex)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="bp-field">
                    <label class="bp-label">Delivery Address</label>
                    <input type="text" name="address" value="{{ old('address', $customer?->address) }}" class="bp-input">
                </div>

                <div style="display:flex;justify-content:flex-end;">
                    <button type="submit" class="bp-btn bp-btn-emerald">Save Avatar & Profile</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Change Email & Password -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Change Login Email Address</h2></div>
            <div class="bp-card-body">
                <form method="POST" action="{{ route('user.profile.email') }}" style="display:flex;flex-direction:column;gap:12px;">
                    @csrf @method('PUT')
                    <div class="bp-field">
                        <label class="bp-label">Email Address *</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Current Password (for verification) *</label>
                        <input type="password" name="current_password" class="bp-input" required>
                    </div>
                    <div style="display:flex;justify-content:flex-end;">
                        <button type="submit" class="bp-btn bp-btn-primary">Update Email</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Change Account Password</h2></div>
            <div class="bp-card-body">
                <form method="POST" action="{{ route('user.profile.password') }}" style="display:flex;flex-direction:column;gap:12px;">
                    @csrf @method('PUT')
                    <div class="bp-field">
                        <label class="bp-label">Current Password *</label>
                        <input type="password" name="current_password" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">New Password *</label>
                        <input type="password" name="password" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Confirm New Password *</label>
                        <input type="password" name="password_confirmation" class="bp-input" required>
                    </div>
                    <div style="display:flex;justify-content:flex-end;">
                        <button type="submit" class="bp-btn bp-btn-emerald">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
