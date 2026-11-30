<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * `role` alone      -> any signed-in, ACTIVE user (disabled accounts lose access at once).
 * `role:a,b`        -> active user whose role is one of a, b.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Account disabled or not signed in.');
        }
        if ($roles && ! in_array($user->role, $roles, true)) {
            abort(403, 'Your role cannot do this.');
        }

        return $next($request);
    }
}
