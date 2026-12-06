<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\BusinessProfile;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserPanelController extends Controller
{
    public function dashboard(): View
    {
        $user = auth()->user();
        $profile = BusinessProfile::current();
        $customer = Customer::where('email', $user->email)->first();

        $ordersCount = $customer ? Sale::where('customer_id', $customer->id)->where('status', '!=', 'cancelled')->count() : 0;
        $totalSpent = $customer ? (float) Sale::where('customer_id', $customer->id)->where('status', '!=', 'cancelled')->sum('total_amount') : 0.0;
        $pendingDue = $customer
            ? (float) Invoice::where('customer_id', $customer->id)->whereIn('status', ['unpaid', 'partial', 'overdue'])->sum(DB::raw('total_amount - paid_amount'))
            : 0.0;

        $recentInvoices = $customer
            ? Invoice::with('sale')->where('customer_id', $customer->id)->latest('issue_date')->latest('id')->limit(5)->get()
            : collect();

        $tickets = Schema::hasTable('support_tickets')
            ? SupportTicket::where('customer_email', $user->email)->latest()->limit(5)->get()
            : collect();

        $openTicketsCount = Schema::hasTable('support_tickets')
            ? SupportTicket::where('customer_email', $user->email)->whereIn('status', ['open', 'in_progress'])->count()
            : 0;

        $announcements = Schema::hasTable('announcements')
            ? Announcement::where('is_active', true)->whereIn('target', ['portal', 'both'])->latest()->limit(3)->get()
            : collect();

        $activeCoupons = Schema::hasTable('coupons')
            ? Coupon::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()->toDateString()))
                ->latest()->limit(4)->get()
            : collect();

        return view('user_panel.dashboard', compact(
            'user',
            'profile',
            'customer',
            'ordersCount',
            'totalSpent',
            'pendingDue',
            'recentInvoices',
            'tickets',
            'openTicketsCount',
            'announcements',
            'activeCoupons'
        ));
    }

    public function shop(Request $request): View
    {
        $user = auth()->user();
        $profile = BusinessProfile::current();
        $customer = Customer::where('email', $user->email)->first();

        $query = Product::where('status', 'active')->where('stock_quantity', '>', 0);
        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }
        if ($cat = $request->query('category')) {
            $query->where('category', $cat);
        }

        $products = $query->orderBy('name')->get();
        $categories = Product::where('status', 'active')->select('category')->distinct()->orderBy('category')->pluck('category');

        $activeCoupons = Schema::hasTable('coupons')
            ? Coupon::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()->toDateString()))
                ->latest()->limit(4)->get()
            : collect();

        return view('user_panel.shop', compact('user', 'profile', 'customer', 'products', 'categories', 'activeCoupons'));
    }

    public function orders(): View
    {
        $user = auth()->user();
        $profile = BusinessProfile::current();
        $customer = Customer::where('email', $user->email)->first();

        $invoices = $customer
            ? Invoice::with(['sale', 'items'])->where('customer_id', $customer->id)->latest('issue_date')->latest('id')->paginate(10)
            : collect();

        return view('user_panel.orders', compact('user', 'profile', 'customer', 'invoices'));
    }

    public function tickets(): View
    {
        $user = auth()->user();
        $tickets = SupportTicket::where('customer_email', $user->email)->latest()->paginate(10);

        return view('user_panel.tickets', compact('user', 'tickets'));
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(SupportTicket::CATEGORIES)],
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'message' => ['required', 'string', 'max:2500'],
        ]);

        $customer = Customer::where('email', $user->email)->first();

        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-'.date('Y').'-'.strtoupper(Str::random(5)),
            'customer_id' => $customer?->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'subject' => $data['subject'],
            'category' => $data['category'],
            'priority' => $data['priority'],
            'status' => 'open',
            'message' => $data['message'],
        ]);

        ActivityLog::record('user_portal', 'ticket_created', "User {$user->email} opened ticket {$ticket->ticket_number}.");

        return back()->with('success', "Support ticket {$ticket->ticket_number} submitted!");
    }

    public function profile(): View
    {
        $user = auth()->user();
        $customer = Customer::where('email', $user->email)->first();

        return view('user_panel.profile', compact('user', 'customer'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'avatar_color' => ['required', 'string', 'max:20'],
            'avatar_preset' => ['nullable', 'string', 'max:40'],
            'avatar_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $avatarPath = $user->avatar_path;

        if ($request->hasFile('avatar_file')) {
            $dir = public_path('uploads/avatars');
            File::ensureDirectoryExists($dir);
            if ($avatarPath && ! str_starts_with($avatarPath, 'preset:') && File::exists(public_path($avatarPath))) {
                File::delete(public_path($avatarPath));
            }
            $file = $request->file('avatar_file');
            $filename = 'avatar_'.$user->id.'_'.time().'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $avatarPath = 'uploads/avatars/'.$filename;
        } elseif (! empty($data['avatar_preset'])) {
            $allowed = ['preset:rocket', 'preset:briefcase', 'preset:crown', 'preset:fox', 'preset:owl', 'preset:star', 'preset:gem', 'preset:spark'];
            if (in_array($data['avatar_preset'], $allowed, true)) {
                $avatarPath = $data['avatar_preset'];
            } elseif ($data['avatar_preset'] === 'initials') {
                $avatarPath = null;
            }
        }

        $user->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'avatar_color' => $data['avatar_color'],
            'avatar_path' => $avatarPath,
        ]);

        if ($customer = Customer::where('email', $user->email)->first()) {
            $customer->update([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? $customer->phone,
                'city' => $data['city'] ?? $customer->city,
                'address' => $data['address'] ?? $customer->address,
            ]);
        }

        ActivityLog::record('user_portal', 'profile_updated', 'User updated personal profile & avatar.');

        return back()->with('success', 'Your profile & avatar have been updated!');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ]);

        $oldEmail = $user->email;
        $newEmail = trim($data['email']);

        DB::transaction(function () use ($user, $oldEmail, $newEmail) {
            $user->update(['email' => $newEmail]);

            if ($oldEmail !== $newEmail) {
                $conflictCustomer = Customer::where('email', $newEmail)->exists();
                if (! $conflictCustomer) {
                    Customer::where('email', $oldEmail)->update(['email' => $newEmail]);
                }
                if (Schema::hasTable('support_tickets')) {
                    SupportTicket::where('customer_email', $oldEmail)->update(['customer_email' => $newEmail]);
                }
            }
        });

        ActivityLog::record('user_portal', 'email_changed', "User changed email from {$oldEmail} to {$newEmail}.");

        return back()->with('success', "Your login email has been updated to {$newEmail}.");
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        auth()->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        ActivityLog::record('user_portal', 'password_changed', 'User changed account password.');

        return back()->with('success', 'Your password has been updated securely.');
    }
}
