<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Services\BusinessContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public function index(): View
    {
        $businesses = BusinessContext::accessibleBusinesses();
        $activeBusiness = BusinessContext::activeBusiness();

        return view('businesses.index', compact('businesses', 'activeBusiness'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'industry' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'currency' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'invoice_prefix' => ['required', 'string', 'max:15'],
        ]);

        $user = auth()->user();
        $business = BusinessProfile::create([
            ...$data,
            'user_id' => $user->id,
            'status' => 'active',
            'fiscal_year_start' => 'April',
            'tagline' => 'Powered by BizPilot AI',
        ]);

        $business->members()->syncWithoutDetaching([$user->id => ['role' => $user->role]]);
        BusinessContext::setActiveBusinessId($business->id);

        ActivityLog::record('business', 'created', "Created and switched to business '{$business->business_name}'.");

        return redirect()->route('dashboard')->with('success', "Business '{$business->business_name}' created and activated.");
    }

    public function switch(BusinessProfile $business): RedirectResponse
    {
        $user = auth()->user();
        $accessibleIds = BusinessContext::accessibleBusinesses()->pluck('id')->all();

        if (! $user->isSuperAdmin() && ! $user->isAdmin() && ! in_array($business->id, $accessibleIds, true)) {
            abort(403, 'You do not have access to that business.');
        }

        if ($business->status !== 'active' && ! $user->isSuperAdmin()) {
            return back()->with('error', 'This business is currently suspended.');
        }

        $business->members()->syncWithoutDetaching([$user->id => ['role' => $user->role]]);
        BusinessContext::setActiveBusinessId($business->id);
        ActivityLog::record('business', 'switched', "Switched active business workspace to '{$business->business_name}'.");

        return redirect()->route('dashboard')->with('success', "Switched workspace to {$business->business_name}.");
    }
}
