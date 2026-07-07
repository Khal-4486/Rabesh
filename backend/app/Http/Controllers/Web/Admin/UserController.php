<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administrator user management — approve / reject / ban merchant & driver
 * accounts (UC-16 / FR-16.1/16.2). Every action is written to audit_logs
 * (SRS §2.14.3).
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->with('merchantProfile');

        if ($role = $request->query('role')) {
            if (in_array($role, array_column(Role::cases(), 'value'), true)) {
                $query->where('role', $role);
            }
        }

        if ($status = $request->query('status')) {
            if (in_array($status, array_column(UserStatus::cases(), 'value'), true)) {
                $query->where('status', $status);
            }
        }

        if ($term = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        $sortable = ['name', 'role', 'status', 'created_at'];
        $sort = in_array($request->query('sort'), $sortable, true) ? $request->query('sort') : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $users = $query->orderBy($sort, $dir)->paginate(15)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'sort' => $sort,
            'dir' => $dir,
            'roles' => Role::cases(),
            'statuses' => UserStatus::cases(),
        ]);
    }

    public function show(User $user): View
    {
        $user->load('merchantProfile');

        return view('admin.users.show', compact('user'));
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        if ($user->status === UserStatus::Active) {
            return back()->with('info', __('This account is already active.'));
        }

        $this->setStatus($request, $user, UserStatus::Active, 'user.approved');

        return back()->with('success', __('Account for :name approved.', ['name' => $user->name]));
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        $note = trim((string) $request->input('note')) ?: null;

        $this->setStatus($request, $user, UserStatus::Rejected, 'user.rejected', $note);

        return back()->with('success', __('Account for :name rejected.', ['name' => $user->name]));
    }

    public function ban(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', __('Administrator accounts cannot be banned.'));
        }

        $note = trim((string) $request->input('note')) ?: null;

        $this->setStatus($request, $user, UserStatus::Banned, 'user.banned', $note);

        return back()->with('success', __('Account for :name banned.', ['name' => $user->name]));
    }

    private function setStatus(
        Request $request,
        User $user,
        UserStatus $status,
        string $action,
        ?string $note = null,
    ): void {
        $previous = $user->status->value;
        $user->status = $status;
        $user->save();

        AuditLog::record(
            $request->user()->id,
            $action,
            $user,
            array_filter([
                'from' => $previous,
                'to' => $status->value,
                'note' => $note,
            ], fn ($v) => $v !== null),
            $request->ip(),
        );
    }
}
