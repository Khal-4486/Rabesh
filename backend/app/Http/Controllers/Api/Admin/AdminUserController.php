<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectUserRequest;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\AccountApprovedNotification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Administrator user management API (UC-16 / FR-16.1/16.2/16.5).
 *
 * Mirrors the Blade admin panel: list/filter accounts and approve, reject, or
 * ban merchant & driver registrations. Approving a pending merchant/driver
 * flips the account to `active` and fires an AccountApprovedNotification so the
 * user learns they can now sign in. Every state change writes an audit_logs row
 * (SRS §2.14.3).
 */
class AdminUserController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * Paginated, filterable directory of accounts (FR-16.1/16.5).
     * Filters: `role`, `status`, `q` (name/email/phone). Sort: `sort`+`dir`.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->with('merchantProfile');

        $role = (string) $request->query('role', '');
        if ($role !== '' && in_array($role, array_column(Role::cases(), 'value'), true)) {
            $query->where('role', $role);
        }

        $status = (string) $request->query('status', '');
        if ($status !== '' && in_array($status, array_column(UserStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }

        if ($term = trim((string) $request->query('q', $request->query('search', '')))) {
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        $sortable = ['name', 'role', 'status', 'created_at'];
        $sort = in_array($request->query('sort'), $sortable, true) ? (string) $request->query('sort') : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        $users = $query->orderBy($sort, $dir)->paginate($perPage)->withQueryString();

        return UserResource::collection($users)->response();
    }

    /**
     * Approve a pending account (FR-16.2). Merchant/driver accounts become
     * `active` and are notified via AccountApprovedNotification.
     */
    public function approve(Request $request, User $user): JsonResponse
    {
        if ($user->status === UserStatus::Active) {
            return response()->json([
                'data' => new UserResource($user->load('merchantProfile')),
                'message' => __('This account is already active.'),
            ]);
        }

        $previous = $user->status->value;
        $user->status = UserStatus::Active;
        $user->save();

        $this->log($request, 'user.approved', $user, ['from' => $previous, 'to' => UserStatus::Active->value]);

        // Only merchant/driver registrations gate on approval; notify them.
        if ($user->role->requiresApproval()) {
            $this->notifications->send($user, new AccountApprovedNotification($user));
        }

        return response()->json([
            'data' => new UserResource($user->load('merchantProfile')),
            'message' => __('Account for :name approved.', ['name' => $user->name]),
        ]);
    }

    /**
     * Reject an account registration (FR-16.2).
     */
    public function reject(RejectUserRequest $request, User $user): JsonResponse
    {
        $note = trim((string) $request->validated('note')) ?: null;
        $previous = $user->status->value;

        $user->status = UserStatus::Rejected;
        $user->save();

        $this->log($request, 'user.rejected', $user, array_filter([
            'from' => $previous,
            'to' => UserStatus::Rejected->value,
            'note' => $note,
        ], fn ($v) => $v !== null));

        return response()->json([
            'data' => new UserResource($user->load('merchantProfile')),
            'message' => __('Account for :name rejected.', ['name' => $user->name]),
        ]);
    }

    /**
     * Ban an account (FR-16.2). Administrator accounts are protected by the
     * RejectUserRequest authorization gate.
     */
    public function ban(RejectUserRequest $request, User $user): JsonResponse
    {
        $note = trim((string) $request->validated('note')) ?: null;
        $previous = $user->status->value;

        $user->status = UserStatus::Banned;
        $user->save();

        $this->log($request, 'user.banned', $user, array_filter([
            'from' => $previous,
            'to' => UserStatus::Banned->value,
            'note' => $note,
        ], fn ($v) => $v !== null));

        return response()->json([
            'data' => new UserResource($user->load('merchantProfile')),
            'message' => __('Account for :name banned.', ['name' => $user->name]),
        ]);
    }

    /**
     * Write an accountability audit_logs entry for the acting administrator.
     *
     * @param  array<string, mixed>  $meta
     */
    private function log(Request $request, string $action, User $subject, array $meta): void
    {
        AuditLog::record($request->user()->id, $action, $subject, $meta, $request->ip());
    }
}
