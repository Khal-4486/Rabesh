<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirect-based Role-Based Access Control for the server-rendered Blade portal
 * (SRS §2.13). Only Merchant and Administrator accounts may use the web portal,
 * and only while their account status is "active".
 *
 * Usage:
 *   ->middleware('portal:merchant')
 *   ->middleware('portal:admin')
 *   ->middleware('portal:merchant,admin')
 *
 * When the session user's role is not in the allowed list — or the account is not
 * active (pending / rejected / banned) — the request is bounced to /login with a
 * flash error, the session guard is logged out, and the session is invalidated.
 */
class EnsurePortalRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect('/login')->with('error', __('portal.please_sign_in'));
        }

        // Account must be active to use the portal (blocks pending/rejected/banned).
        if ($user->status !== UserStatus::Active) {
            $message = match ($user->status) {
                UserStatus::Pending => __('portal.account_pending'),
                UserStatus::Banned => __('portal.account_banned'),
                UserStatus::Rejected => __('portal.account_rejected'),
                default => __('portal.account_inactive'),
            };

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->with('error', $message);
        }

        // Role gate. Empty $roles means "any authenticated portal user".
        if (! empty($roles) && ! in_array($user->role->value, $roles, true)) {
            return redirect('/login')->with('error', __('portal.role_not_permitted'));
        }

        return $next($request);
    }
}
