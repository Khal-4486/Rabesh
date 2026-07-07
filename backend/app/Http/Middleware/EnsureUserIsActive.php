<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks Merchant/Driver accounts that are still "pending" (FR-2.4) or banned.
 * Usage: ->middleware('active')
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== UserStatus::Active) {
            $message = match ($user->status) {
                UserStatus::Pending => 'Your account is pending administrator approval.',
                UserStatus::Banned => 'Your account has been suspended.',
                UserStatus::Rejected => 'Your account registration was rejected.',
                default => 'Your account is not active.',
            };

            return response()->json(['message' => $message], 403);
        }

        return $next($request);
    }
}
