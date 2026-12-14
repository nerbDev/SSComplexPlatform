<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminType
{
    /**
     * Usage in routes: ->middleware(['role:admin', 'admin_type:operation_building'])
     * Always pair with RoleMiddleware (role:admin) first. This only checks the
     * specialization, not whether the user is an admin at all.
     */
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();

        // Not logged in
        if (! $user) {
            return redirect()->route('account.show');
        }

        // Not an admin at all (client/staff): send them to their own dashboard
        if ($user->role !== 'admin') {
            return redirect()
                ->route($user->homeRoute())
                ->with('toast', 'That page is not available for your account.');
        }

        // Admin, but the wrong focus area: send them to the admin dashboard
        if (! in_array($user->admin_type, $types, true)) {
            return redirect()
                ->route('admin.dashboard')
                ->with('toast', 'This section isn\'t part of your admin focus area.');
        }

        return $next($request);
    }
}