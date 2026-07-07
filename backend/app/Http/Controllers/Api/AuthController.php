<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Authentication endpoints (UC-01/02, FR-1.*, FR-2.*). Issues Sanctum personal
 * access tokens for the mobile clients and returns the shaped user resource.
 */
class AuthController extends Controller
{
    /**
     * Register a new account. Customers are active immediately; merchant and
     * driver accounts are created pending administrator approval (FR-1.4).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $role = Role::from($data['role']);

        $status = $role->requiresApproval() ? UserStatus::Pending : UserStatus::Active;

        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $role,
            'status' => $status,
            'locale' => $data['locale'] ?? 'ar',
        ]);

        // Pending accounts cannot obtain a token — they must wait for approval.
        if ($status === UserStatus::Pending) {
            return response()->json([
                'data' => [
                    'user' => new UserResource($user),
                    'token' => null,
                    'message' => __('messages.auth.registered_pending'),
                ],
            ], 201);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'data' => [
                'user' => new UserResource($user->load('merchantProfile')),
                'token' => $token,
            ],
        ], 201);
    }

    /**
     * Log in with email or phone. Rejects pending/banned/rejected accounts with
     * a clear, status-specific message (FR-2.3/2.4).
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $login = $credentials['login'];

        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        /** @var User|null $user */
        $user = User::where($field, $field === 'email' ? strtolower($login) : $login)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => [__('messages.auth.invalid_credentials')],
            ]);
        }

        if ($user->status !== UserStatus::Active) {
            $message = match ($user->status) {
                UserStatus::Pending => __('messages.auth.account_pending'),
                UserStatus::Banned => __('messages.auth.account_banned'),
                UserStatus::Rejected => __('messages.auth.account_rejected'),
                default => __('messages.auth.account_inactive'),
            };

            return response()->json(['message' => $message], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'data' => [
                'user' => new UserResource($user->load('merchantProfile')),
                'token' => $token,
            ],
        ]);
    }

    /**
     * Revoke the current access token (logout on this device).
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token !== null) {
            $token->delete();
        }

        return response()->json(['data' => ['message' => __('messages.auth.logged_out')]]);
    }

    /**
     * Current authenticated user with profile.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('merchantProfile');

        return response()->json(['data' => new UserResource($user)]);
    }

    /**
     * Send a password-reset link (FR-2.5). Responds identically whether or not
     * the email exists to prevent account enumeration.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink($request->only('email'));

        return response()->json([
            'data' => ['message' => __('messages.auth.reset_link_sent')],
        ]);
    }

    /**
     * Register / update the device FCM token for push notifications.
     */
    public function fcmToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string', 'max:512'],
        ]);

        $request->user()->forceFill(['fcm_token' => $validated['fcm_token']])->save();

        return response()->json([
            'data' => ['message' => __('messages.auth.fcm_registered')],
        ]);
    }
}
