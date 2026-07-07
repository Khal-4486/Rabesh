<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Consultation-chat oversight (UC-18 / FR-18.*).
 *
 * Lists flagged conversations, lets the administrator inspect the full message
 * history, and take an action: clear the flag, warn a participant, or ban a
 * participant. Actions are audit-logged.
 */
class ConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $onlyFlagged = $request->query('scope', 'flagged') !== 'all';

        $query = Conversation::query()
            ->with(['customer', 'merchant', 'specialist', 'part', 'latestMessage'])
            ->withCount('messages');

        if ($onlyFlagged) {
            $query->where('is_flagged', true);
        }

        $conversations = $query->latest('last_message_at')->paginate(10)->withQueryString();

        return view('admin.consultations.index', [
            'conversations' => $conversations,
            'onlyFlagged' => $onlyFlagged,
        ]);
    }

    public function show(Conversation $conversation): View
    {
        $conversation->load([
            'customer', 'merchant', 'specialist', 'part',
            'messages.sender',
        ]);

        return view('admin.consultations.show', compact('conversation'));
    }

    /**
     * FR-18.* — take a moderation action on a flagged conversation.
     * action: clear | warn | ban ; optional target_user_id for warn/ban.
     */
    public function action(Request $request, Conversation $conversation): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['clear', 'warn', 'ban'])],
            'target_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $participants = array_filter([
            $conversation->customer_id,
            $conversation->merchant_id,
            $conversation->specialist_id,
        ]);

        $message = match ($data['action']) {
            'clear' => $this->clearFlag($request, $conversation, $data['note'] ?? null),
            'warn' => $this->warnParticipant($request, $conversation, $participants, $data),
            'ban' => $this->banParticipant($request, $conversation, $participants, $data),
        };

        return redirect()
            ->route('admin.consultations.index')
            ->with('success', $message);
    }

    private function clearFlag(Request $request, Conversation $conversation, ?string $note): string
    {
        $conversation->is_flagged = false;
        $conversation->flagged_reason = null;
        $conversation->save();

        AuditLog::record(
            $request->user()->id,
            'conversation.flag_cleared',
            $conversation,
            array_filter(['note' => $note]),
            $request->ip(),
        );

        return __('Conversation flag cleared.');
    }

    private function warnParticipant(Request $request, Conversation $conversation, array $participants, array $data): string
    {
        $targetId = (int) ($data['target_user_id'] ?? 0);
        abort_unless(in_array($targetId, $participants, true), 422);

        $conversation->is_flagged = false;
        $conversation->flagged_reason = null;
        $conversation->save();

        AuditLog::record(
            $request->user()->id,
            'conversation.participant_warned',
            $conversation,
            array_filter(['target_user_id' => $targetId, 'note' => $data['note'] ?? null]),
            $request->ip(),
        );

        return __('Warning recorded for the participant.');
    }

    private function banParticipant(Request $request, Conversation $conversation, array $participants, array $data): string
    {
        $targetId = (int) ($data['target_user_id'] ?? 0);
        abort_unless(in_array($targetId, $participants, true), 422);

        DB::transaction(function () use ($request, $conversation, $targetId, $data) {
            /** @var User|null $target */
            $target = User::find($targetId);
            if ($target && ! $target->isAdmin()) {
                $target->status = \App\Enums\UserStatus::Banned;
                $target->save();
            }

            $conversation->is_flagged = false;
            $conversation->flagged_reason = null;
            $conversation->save();

            AuditLog::record(
                $request->user()->id,
                'conversation.participant_banned',
                $conversation,
                array_filter(['target_user_id' => $targetId, 'note' => $data['note'] ?? null]),
                $request->ip(),
            );
        });

        return __('Participant banned and conversation resolved.');
    }
}
