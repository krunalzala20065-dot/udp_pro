<?php

namespace App\Http\Middleware;

use App\Models\BusinessProfile;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class PreventStaleAuthCache
{
    public function handle(Request $request, Closure $next): Response
    {
        // Enforce Maintenance Mode gracefully for non-admin users when enabled on platform profile
        if (! $request->is('login', 'admin/login', 'logout', 'up')) {
            try {
                if (Schema::hasTable('business_profiles')) {
                    $biz = BusinessProfile::current();
                    if ($biz && ($biz->maintenance_mode ?? false)) {
                        $user = $request->user();
                        if (! $user || (! $user->isAdmin() && ! $user->isSuperAdmin())) {
                            return response()->view('errors.maintenance', ['profile' => $biz], 503);
                        }
                    }
                }
            } catch (\Throwable) {
                // Ignore if DB not ready
            }
        }

        $response = $next($request);

        // Always prevent browser/proxy caching of authenticated or auth views so switching roles never serves stale dashboards
        if ($request->user() || $request->is('login', 'admin/login', 'user/login', 'register', 'user/register')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }
}
