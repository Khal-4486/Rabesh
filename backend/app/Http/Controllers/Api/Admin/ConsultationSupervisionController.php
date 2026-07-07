<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SupervisionActionRequest;
use App\Http\Resources\ConversationResource;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Consultation-chat oversight API (UC-18 / FR-18.*).
 *
 * Lists flagged conversations and lets the administrator act on a participant:
 * warn (records a warning, clears the flag) or suspend (bans the participant →
 * user status `banned`, clears the flag). Every action is audit-logged
 * (SRS §2.14.3).
 */
class ConsultationSupervisionController extends Controller
{
    /**
     * Flagged conversations queue (FR-18.1), most-recently-active first.
     */
    public function flagged(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        $conversations = Conversation::query()
            ->where('is_flagged', true)
            ->with(['customer', 'merchant.merchantProfile', 'specialist', 'part', 'latestMessage'])
            ->withCount('messages')
            ->latest('last_message_at')
            ->paginate($perPage)
            ->withQueryString();

        return ConversationResource::collection($conversations)->response();
    }

    /**
     * Take a moderation action on a flagged conversation (FR-18.2).
     * action: warn | suspend ; target_user_id must be a participant.
     */
    public function action(SupervisionActionRequest $request, Conversation $conversation): JsonResponse
    {
        $data = $request->validated();
        $targetId = (int) $data['target_user_id'];
        $note = $data['note'] ?? null;

        $message = DB::transaction(function () use ($request, $conversation, $data, $targetId, $note) {
            if ($data['action'] === 'suspend') {
                /** @var User|null $target */
                $target = User::find($targetId);
                if ($target && ! $target->isAdmin()) {
                    $target->status = UserStatus::Banned;
                    $target->save();
                }

                $this->clearFlag($conversation);

                AuditLog::record(
                    $request->user()->id,
                    'conversation.participant_suspended',
                    $conversation,
                    array_filter(['target_user_id' => $targetId, 'note' => $note], fn ($v) => $v !== null),
                    $request->ip(),
                );

                return __('Participant suspended and conversation resolved.');
            }

            // warn
            $this->clearFlag($conversation);

            AuditLog::record(
                $request->user()->id,
                'conversation.participant_warned',
                $conversation,
                array_filter(['target_user_id' => $targetId, 'note' => $note], fn ($v) => $v !== null),
                $request->ip(),
            );

            return __('Warning recorded for the participant.');
        });

        $conversation->load(['customer', 'merchant.merchantProfile', 'specialist', 'part', 'latestMessage']);

        return response()->json([
            'data' => new ConversationResource($conversation),
            'message' => $message,
        ]);
    }

    /**
     * Clear the flag on a conversation once an action has been taken.
     */
    private function clearFlag(Conversation $conversation): void
    {
        $conversation->is_flagged = false;
        $conversation->flagged_reason = null;
        $conversation->save();
    }
}
