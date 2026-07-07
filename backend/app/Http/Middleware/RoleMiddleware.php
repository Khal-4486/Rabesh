<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-Based Access Control (SRS §2.13). Usage: ->middleware('role:merchant')
 * or ->middleware('role:merchant,admin') for multiple allowed roles.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! empty($roles) && ! in_array($user->role->value, $roles, true)) {
            return response()->json([
                'message' => 'This action is not permitted for your role.',
            ], 403);
        }

        return $next($request);
    }
}
