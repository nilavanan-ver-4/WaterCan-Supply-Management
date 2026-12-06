<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Restrict API access by role.
     * Usage: ->middleware('role:admin') or ->middleware('role:admin,staff')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $map = [
            'admin' => 1,
            'staff' => 2,
            'customer' => 0,
            'user' => 0,
        ];

        $allowed = array_map(fn ($r) => $map[strtolower($r)] ?? null, $roles);

        if (! in_array((int) $user->role_as, $allowed, true)) {
            return response()->json(['message' => 'Forbidden. Insufficient permissions.'], 403);
        }

        return $next($request);
    }
}
