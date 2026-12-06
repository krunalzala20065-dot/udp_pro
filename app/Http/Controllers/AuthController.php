<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
            return back()->withErrors([
                'email' => 'Your account is deactivated. Please contact an administrator.',
            ])->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        Auth::user()->update(['last_login_at' => now()]);
        ActivityLog::record('auth', 'login', 'Signed in via Operations Login.');

        if (Auth::user()->isPortalUser()) {
            return redirect()->route('user.dashboard');
        }

        return redirect()->intended(route('dashboard'));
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

        // First registered user becomes admin if no users exist yet; subsequent registrations default to staff.
        $isFirstUser = User::count() === 0;
        $palette = ['#4F46E5', '#0D9488', '#0284C7', '#7C3AED', '#DB2777', '#D97706'];

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $isFirstUser ? 'admin' : 'staff',
            'status' => 'active',
            'job_title' => $isFirstUser ? 'Operations Owner' : 'Team Member',
            'avatar_color' => $palette[array_rand($palette)],
            'password' => Hash::make($data['password']),
            'last_login_at' => now(),
        ]);

        if (! BusinessProfile::exists()) {
            BusinessProfile::create([
                'user_id' => $user->id,
                'business_name' => $data['business_name'] ?: $data['name'].' Enterprises',
                'tagline' => 'AI-Powered Business Operations',
                'email' => $user->email,
                'phone' => $user->phone,
                'currency' => 'INR',
                'currency_symbol' => '₹',
                'default_tax_rate' => 10.00,
                'invoice_prefix' => 'INV-',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        ActivityLog::record('auth', 'register', "New workspace account registered ({$user->email}).");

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
            return back()->withErrors([
                'email' => 'Your user account is deactivated. Please contact support.',
            ])->onlyInput('email');
        }

        if ($user && ! $user->isPortalUser()) {
            return back()->withErrors([
                'email' => 'This email belongs to an Admin/Team account. Please sign in via Admin & Team Login.',
            ])->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Invalid email or password.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        Auth::user()->update(['last_login_at' => now()]);
        ActivityLog::record('user_portal', 'login', 'Customer user signed in to User Panel.');

        return redirect()->intended(route('user.dashboard'));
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

        $palette = ['#0D9488', '#0284C7', '#4F46E5', '#7C3AED', '#DB2777', '#D97706'];
        $allowedPresets = ['preset:rocket', 'preset:star', 'preset:gem', 'preset:fox', 'preset:owl', 'preset:spark'];
        $preset = in_array($data['avatar_preset'] ?? '', $allowedPresets, true)
            ? $data['avatar_preset']
            : 'preset:rocket';

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => 'user',
            'status' => 'active',
            'job_title' => 'Customer Member',
            'avatar_color' => $palette[array_rand($palette)],
            'avatar_path' => $preset,
            'password' => Hash::make($data['password']),
            'last_login_at' => now(),
        ]);

        if (! Customer::where('email', $user->email)->exists()) {
            Customer::create([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'segment' => 'regular',
                'status' => 'active',
                'created_by' => $user->id,
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        ActivityLog::record('user_portal', 'register', "New customer user registered ({$user->email}).");

        return redirect()->route('user.dashboard')->with('success', 'Welcome! Your personal User Panel is ready.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $isPortalUser = Auth::user()?->isPortalUser() ?? false;
        ActivityLog::record('auth', 'logout', 'User signed out.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($isPortalUser ? 'user.login' : 'login')
            ->with('success', 'You have been securely logged out.');
    }
}
