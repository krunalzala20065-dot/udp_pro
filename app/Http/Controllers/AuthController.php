<?php

namespace App\Http\Controllers;

use App\Mail\CustomerUpdateMail;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\LoginHistory;
use App\Models\User;
use App\Services\BusinessContext;
use App\Services\MessagingService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if ($user && ! $user->isActive()) {
            LoginHistory::record($user, $credentials['email'], 'failed_login', false, $request);
            $msg = $user->suspended_at
                ? 'Your account has been suspended. Please contact an administrator.'
                : 'Your account is deactivated. Please contact an administrator.';

            return back()->withErrors(['email' => $msg])->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            LoginHistory::record($user, $credentials['email'], 'failed_login', false, $request);

            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        $authed = Auth::user();
        $intended = $request->session()->pull('url.intended');
        $request->session()->forget('active_business_id');
        $request->session()->regenerate();
        $request->attributes->remove('bp_shared_view_data');

        $this->bindCleanContextAfterLogin($authed, $request, 'login', 'Signed in via Operations Login.');

        return $this->redirectStrictlyForRole($authed, $intended);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $isFirstUser = User::count() === 0;
        $palette = ['#059669', '#0D9488', '#0284C7', '#4F46E5', '#D97706'];

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $isFirstUser ? 'admin' : 'staff',
            'is_super_admin' => $isFirstUser,
            'status' => 'active',
            'is_verified' => $isFirstUser,
            'job_title' => $isFirstUser ? 'Operations Owner' : 'Team Member',
            'avatar_color' => $palette[array_rand($palette)],
            'password' => Hash::make($data['password']),
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'last_login_user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        if (! BusinessProfile::exists()) {
            $biz = BusinessProfile::create([
                'user_id' => $user->id,
                'business_name' => $data['business_name'] ?: $data['name'].' Enterprises',
                'tagline' => 'AI-Powered Business Operations',
                'email' => $user->email,
                'phone' => $user->phone,
                'currency' => 'INR',
                'currency_symbol' => '₹',
                'default_tax_rate' => 18.00,
                'invoice_prefix' => 'INV-',
                'status' => 'active',
            ]);
            $biz->members()->syncWithoutDetaching([$user->id => ['role' => $user->role]]);
            $user->update(['current_business_id' => $biz->id]);
            BusinessContext::setActiveBusinessId($biz->id);
        } else {
            $firstBiz = BusinessProfile::first();
            if ($firstBiz) {
                $firstBiz->members()->syncWithoutDetaching([$user->id => ['role' => $user->role]]);
                $user->update(['current_business_id' => $firstBiz->id]);
                BusinessContext::setActiveBusinessId($firstBiz->id);
            }
        }

        Auth::login($user);
        $request->session()->regenerate();
        LoginHistory::record($user, $user->email, 'login', true, $request);
        ActivityLog::record('auth', 'register', "New workspace account registered ({$user->email}).");

        $biz = BusinessProfile::current();
        MessagingService::dispatchEmailEvent(
            'welcome',
            $user->email,
            new CustomerUpdateMail(
                "Welcome to {$biz->business_name}",
                'Your Workspace Account Is Ready',
                $user->name,
                "Your team account ({$user->email}) on {$biz->business_name} is now active.\nRole: ".ucfirst($user->role),
                'Open Dashboard',
                route('dashboard'),
                $biz
            ),
            "Welcome email ({$user->email})",
            $biz
        );
        if ($user->phone) {
            MessagingService::dispatchWhatsAppEvent(
                'welcome',
                $user->phone,
                "Welcome to {$biz->business_name}, {$user->name}! Your workspace account ({$user->email}) is active.",
                $user->email,
                null,
                $biz
            );
        }

        return redirect()->route('dashboard')->with('success', 'Welcome to BizPilot! Your workspace is ready.');
    }

    // --- Separate Customer / End-User Portal Authentication ---

    public function showUserLogin(): View
    {
        return view('auth.user-login');
    }

    public function userLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if ($user && ! $user->isActive()) {
            LoginHistory::record($user, $credentials['email'], 'failed_login', false, $request);
            $msg = $user->suspended_at
                ? 'Your account has been suspended. Please contact support.'
                : 'Your user account is deactivated. Please contact support.';

            return back()->withErrors(['email' => $msg])->onlyInput('email');
        }

        if ($user && ! $user->isPortalUser()) {
            LoginHistory::record($user, $credentials['email'], 'failed_login', false, $request);

            return back()->withErrors([
                'email' => 'This email belongs to an Admin/Team account. Please sign in via Admin & Team Login.',
            ])->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            LoginHistory::record($user, $credentials['email'], 'failed_login', false, $request);

            return back()->withErrors([
                'email' => 'Invalid email or password.',
            ])->onlyInput('email');
        }

        $authed = Auth::user();
        $intended = $request->session()->pull('url.intended');
        $request->session()->forget('active_business_id');
        $request->session()->regenerate();
        $request->attributes->remove('bp_shared_view_data');

        $this->bindCleanContextAfterLogin($authed, $request, 'user_portal', 'Customer user signed in to User Panel.');

        return $this->redirectStrictlyForRole($authed, $intended);
    }

    public function showUserRegister(): View
    {
        return view('auth.user-register');
    }

    public function userRegister(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'avatar_preset' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $palette = ['#059669', '#0D9488', '#0284C7', '#4F46E5', '#D97706'];
        $allowedPresets = ['preset:rocket', 'preset:star', 'preset:gem', 'preset:fox', 'preset:owl', 'preset:spark'];
        $preset = in_array($data['avatar_preset'] ?? '', $allowedPresets, true)
            ? $data['avatar_preset']
            : 'preset:rocket';

        $defaultBiz = BusinessProfile::where('status', 'active')->orderBy('id')->first();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => 'user',
            'current_business_id' => $defaultBiz?->id,
            'status' => 'active',
            'job_title' => 'Customer Member',
            'avatar_color' => $palette[array_rand($palette)],
            'avatar_path' => $preset,
            'password' => Hash::make($data['password']),
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'last_login_user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        if (! Customer::where('email', $user->email)->exists()) {
            Customer::create([
                'business_id' => $defaultBiz?->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'segment' => 'regular',
                'status' => 'active',
                'created_by' => $user->id,
            ]);
        }

        NotificationService::notify(
            'welcome',
            'Welcome to BizPilot Customer Portal',
            'Your account is active. You can browse products, pay GST invoices via UPI QR, and submit support tickets anytime.',
            route('user.dashboard'),
            $user->id,
            $defaultBiz?->id
        );

        $profile = $defaultBiz ?? BusinessProfile::current();
        MessagingService::dispatchEmailEvent(
            'welcome',
            $user->email,
            new CustomerUpdateMail(
                "Welcome to {$profile->business_name}",
                'Welcome to Your Customer Portal',
                $user->name,
                "Hi {$user->name}, thank you for registering with {$profile->business_name}.\nYour User Panel ({$user->email}) is active — you can place orders, download GST invoices, pay via UPI QR, and submit support tickets anytime.",
                'Open User Panel',
                route('user.dashboard'),
                $profile
            ),
            "Customer welcome email ({$user->email})",
            $profile
        );
        if ($user->phone) {
            MessagingService::dispatchWhatsAppEvent(
                'welcome',
                $user->phone,
                "Welcome to {$profile->business_name}, {$user->name}! Your User Portal account ({$user->email}) is active. Sign in anytime at ".route('user.login'),
                $user->email,
                null,
                $profile
            );
        }

        Auth::login($user);
        $request->session()->forget('active_business_id');
        $request->session()->regenerate();
        LoginHistory::record($user, $user->email, 'login', true, $request);
        ActivityLog::record('user_portal', 'register', "New customer user registered ({$user->email}).");

        return redirect()->route('user.dashboard')->with('success', 'Welcome! Your personal User Panel is ready.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isPortalUser = $user?->isPortalUser() ?? false;
        $forceAdminLogin = $request->input('redirect_to') === 'admin';

        if ($user) {
            LoginHistory::record($user, $user->email, 'logout', true, $request);
            ActivityLog::record('auth', 'logout', 'User signed out.');
        }

        Auth::logout();
        $request->session()->forget(['active_business_id', 'url.intended', 'bp_locale']);
        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->attributes->remove('bp_shared_view_data');

        return redirect()->route(($isPortalUser && ! $forceAdminLogin) ? 'user.login' : 'login')
            ->with('success', 'You have been securely logged out.');
    }

    // --- Forgot & Reset Password ---

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return back()->with('success', 'If an account matches that email, a password reset link has been generated.');
        }

        $plainToken = Str::random(64);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($plainToken), 'created_at' => now()]
        );

        $resetUrl = route('password.reset', ['token' => $plainToken, 'email' => $user->email]);

        try {
            Mail::raw("Reset your BizPilot password using this link:\n{$resetUrl}\n\nThis link expires in 60 minutes.", function ($msg) use ($user) {
                $msg->to($user->email)->subject('BizPilot Password Reset Request');
            });
        } catch (\Throwable) {
            // Fall through cleanly if mail transport isn't configured in local env.
        }

        ActivityLog::record('auth', 'password_reset_requested', "Password reset requested for {$user->email}.");

        $redirect = back()->with('success', 'Password reset link generated. Check your email or local mail log.');
        if (config('mail.default') === 'log' || app()->environment('local', 'testing')) {
            $redirect->with('reset_preview_url', $resetUrl);
        }

        return $redirect;
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        if (! $record || ! Hash::check($data['token'], $record->token)) {
            return back()->withErrors(['email' => 'Invalid or expired password reset token.']);
        }

        if ($record->created_at && Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

            return back()->withErrors(['email' => 'This password reset link has expired. Please request a new one.']);
        }

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return back()->withErrors(['email' => 'User account not found.']);
        }

        $user->update(['password' => Hash::make($data['password'])]);
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
        LoginHistory::record($user, $user->email, 'password_changed', true, $request);
        ActivityLog::record('auth', 'password_reset_completed', "Password successfully reset for {$user->email}.");

        return redirect()->route($user->isPortalUser() ? 'user.login' : 'login')
            ->with('success', 'Your password has been reset. You can now sign in.');
    }

    private function bindCleanContextAfterLogin(User $user, Request $request, string $module, string $logDesc): void
    {
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'last_login_user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        if (! $user->isPortalUser()) {
            $bizId = $user->current_business_id
                ?? $user->businesses()->orderBy('business_profiles.id')->value('business_profiles.id')
                ?? BusinessProfile::where('status', 'active')->orderBy('id')->value('id');
            if ($bizId) {
                BusinessContext::setActiveBusinessId((int) $bizId);
            }
        }

        if ($request->hasSession()) {
            $request->session()->put('bp_locale', $user->preferred_language ?: 'en');
        }

        LoginHistory::record($user, $user->email, 'login', true, $request);
        ActivityLog::record($module, 'login', $logDesc);
    }

    private function redirectStrictlyForRole(User $user, ?string $intended): RedirectResponse
    {
        if ($user->isPortalUser()) {
            if ($intended && str_contains(parse_url($intended, PHP_URL_PATH) ?? '', '/user')) {
                return redirect()->to($intended);
            }

            return redirect()->route('user.dashboard');
        }

        if ($intended) {
            $path = trim((string) parse_url($intended, PHP_URL_PATH), '/');
            $blockedForStaff = str_starts_with($path, 'user')
                || (str_starts_with($path, 'super-admin') && ! $user->isSuperAdmin())
                || (str_starts_with($path, 'admin') && ! $user->isAdmin());
            if ($path !== '' && ! $blockedForStaff && ! str_starts_with($path, 'login') && ! str_starts_with($path, 'logout')) {
                return redirect()->to($intended);
            }
        }

        return redirect()->route('dashboard');
    }
}
