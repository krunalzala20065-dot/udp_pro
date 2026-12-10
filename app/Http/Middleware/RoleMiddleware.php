<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route(($request->is('user') || $request->is('user/*')) ? 'user.login' : 'login');
        }

        if (! $user->isActive()) {
            $isPortal = $user->isPortalUser();
            $reason = $user->suspended_at
                ? 'Your account has been suspended. Please contact an administrator.'
                : 'Your account is deactivated. Please contact support or an administrator.';

            Auth::logout();
            $request->session()->flush();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($isPortal ? 'user.login' : 'login')->withErrors([
                'email' => $reason,
            ]);
        }

        // Strict isolation: portal customers can NEVER access team routes unless explicitly allowed via role:user
        if ($user->isPortalUser() && ! in_array('user', $roles, true)) {
            abort(403, 'You do not have permission to access this module.');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if ($roles !== []) {
            $isAllowed = $user->hasRole(...$roles)
                || (in_array('staff', $roles, true) && ! $user->isPortalUser());

            if (! $isAllowed) {
                abort(403, 'You do not have permission to access this module.');
            }
        }

        return $next($request);
    }
}
