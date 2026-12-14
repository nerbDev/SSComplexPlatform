<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
        public function handle(Request $request, Closure $next, string ...$roles): Response
        {
            $user = $request->user();

            if (! $user) {
                return redirect()->route('account.show');
            }

            if (! in_array($user->role, $roles, true)) {
                return redirect()
                    ->route($user->homeRoute())
                    ->with('toast', 'That page is not available for your account.');
            }

            return $next($request);
        }
}
