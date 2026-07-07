<?php

namespace App\Http\Controllers\Web\Auth;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Session-based authentication for the Blade portal (SRS FR-2.*).
 *
 * Only Merchant and Administrator accounts may sign in here — Customers and
 * Drivers are served by the mobile app and are rejected with a message pointing
 * them to the app. Pending / rejected / banned accounts are refused with an
 * explanatory message.
 */
class LoginController extends Controller
{
    /** Roles allowed to use the web portal. */
    private const PORTAL_ROLES = [Role::Merchant, Role::Admin];

    public function showLogin(Request $request): View|RedirectResponse
    {
        // Already-authenticated portal users go straight to their dashboard.
        if ($user = Auth::guard('web')->user()) {
            if ($user->isActive() && in_array($user->role, self::PORTAL_ROLES, true)) {
                return redirect($this->dashboardFor($user));
            }

            // Stale/invalid session — clear it.
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $identifier = trim($data['login']);
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        /** @var User|null $user */
        $user = User::where($field, $identifier)->first();

        // Verify the password against the located account (constant-ish work either way).
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => __('portal.invalid_credentials'),
            ]);
        }

        // Portal is restricted to merchants and administrators.
        if (! in_array($user->role, self::PORTAL_ROLES, true)) {
            throw ValidationException::withMessages([
                'login' => __('portal.portal_only_roles'),
            ]);
        }

        // Only active accounts may sign in (reject pending / rejected / banned).
        if ($user->status !== UserStatus::Active) {
            $message = match ($user->status) {
                UserStatus::Pending => __('portal.account_pending'),
                UserStatus::Banned => __('portal.account_banned'),
                UserStatus::Rejected => __('portal.account_rejected'),
                default => __('portal.account_inactive'),
            };

            throw ValidationException::withMessages(['login' => $message]);
        }

        Auth::guard('web')->login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        // Honour the user's stored locale for the portal UI.
        session(['locale' => $user->locale ?: 'ar']);

        return redirect()->intended($this->dashboardFor($user));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', __('portal.logged_out'));
    }

    private function dashboardFor(User $user): string
    {
        return $user->isAdmin() ? route('admin.dashboard') : route('merchant.dashboard');
    }
}
