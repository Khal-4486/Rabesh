<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\SendMessageRequest;
use App\Http\Requests\Consultation\StoreConversationRequest;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Consultation chat (UC-08, FR-8.*), shared across customer / merchant /
 * specialist. Participation is the authorization boundary: every read and write
 * checks Conversation::hasParticipant so only members of a thread can see or
 * post to it. New messages notify the recipient(s) via NotificationService.
 */
class ConsultationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * GET /conversations — the authenticated user's threads (as customer,
     * merchant, or specialist), most-recent activity first, with unread counts.
     */
    public function conversations(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));

        $conversations = Conversation::query()
            ->where(function ($q) use ($userId): void {
                $q->where('customer_id', $userId)
                    ->orWhere('merchant_id', $userId)
                    ->orWhere('specialist_id', $userId);
            })
            ->with([
                'customer',
                'merchant.merchantProfile',
                'specialist',
                'latestMessage.sender',
            ])
            ->withCount(['messages as unread_count' => function ($q) use ($userId): void {
                $q->whereNull('read_at')->where('sender_id', '!=', $userId);
            }])
            ->orderByDesc('last_message_at')
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return ConversationResource::collection($conversations)->response();
    }

    /**
     * POST /conversations — open a thread (FR-8.1). The authenticated user is
     * the customer side; they target a merchant and/or specialist. An existing
     * open thread with the same participants + part is reused (idempotent).
     */
    public function storeConversation(StoreConversationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $merchantId = $this->resolveRecipient($data['merchant_id'] ?? null, Role::Merchant);
        $specialistId = $this->resolveRecipient($data['specialist_id'] ?? null, Role::Admin);

        $conversation = Conversation::query()
            ->where('customer_id', $user->id)
            ->where('merchant_id', $merchantId)
            ->where('specialist_id', $specialistId)
            ->where('part_id', $data['part_id'] ?? null)
            ->first();

        if ($conversation === null) {
            $conversation = Conversation::create([
                'customer_id' => $user->id,
                'merchant_id' => $merchantId,
                'specialist_id' => $specialistId,
                'part_id' => $data['part_id'] ?? null,
                'subject' => $data['subject'],
                'is_flagged' => false,
                'last_message_at' => null,
            ]);
        }

        $conversation->load(['customer', 'merchant.merchantProfile', 'specialist', 'part', 'latestMessage.sender']);

        return response()->json([
            'data' => new ConversationResource($conversation),
        ], 201);
    }

    /**
     * GET /conversations/{conversation}/messages — full history (FR-8.3),
     * oldest first (paginated). Participation enforced.
     */
    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);

        $perPage = max(1, min((int) $request->integer('per_page', 30), 100));

        $messages = $conversation->messages()
            ->with('sender')
            ->paginate($perPage)
            ->withQueryString();

        return MessageResource::collection($messages)->response();
    }

    /**
     * POST /conversations/{conversation}/messages — send text and/or an image
     * (FR-8.1/8.2). Persists the message, bumps last_message_at, and notifies
     * the other participant(s) so they get an in-app + push alert (FR-8.4).
     * Participation enforced by the FormRequest.
     */
    public function sendMessage(SendMessageRequest $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('conversations', 'public');
        }

        /** @var Message $message */
        $message = DB::transaction(function () use ($conversation, $user, $data, $imagePath) {
            $now = now();

            $message = $conversation->messages()->create([
                'sender_id' => $user->id,
                'body' => $data['body'] ?? null,
                'image_path' => $imagePath,
                'read_at' => null,
                'created_at' => $now,
            ]);

            $conversation->forceFill(['last_message_at' => $now])->save();

            return $message;
        });

        $message->load('sender');

        $this->notifyRecipients($conversation, $message, $user->id);

        return response()->json([
            'data' => new MessageResource($message),
        ], 201);
    }

    /**
     * POST /conversations/{conversation}/read — mark every message from the
     * other participant(s) as read. Participation enforced.
     */
    public function markRead(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);

        $userId = $request->user()->id;

        $updated = $conversation->messages()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $userId)
            ->update(['read_at' => now()]);

        return response()->json([
            'data' => ['marked_read' => (int) $updated],
        ]);
    }

    /**
     * Notify the conversation participants other than the sender (FR-8.4).
     */
    private function notifyRecipients(Conversation $conversation, Message $message, int $senderId): void
    {
        $recipientIds = array_filter(
            [$conversation->customer_id, $conversation->merchant_id, $conversation->specialist_id],
            fn (?int $id) => $id !== null && $id !== $senderId,
        );

        if ($recipientIds === []) {
            return;
        }

        User::query()
            ->whereIn('id', array_values(array_unique($recipientIds)))
            ->get()
            ->each(function (User $recipient) use ($message): void {
                $this->notifications->send($recipient, new NewMessageNotification($message));
            });
    }

    /**
     * Validate a targeted recipient exists in the expected role (merchant or
     * specialist/admin). Returns the id or null when none supplied.
     *
     * @throws DomainException
     */
    private function resolveRecipient(?int $userId, Role $role): ?int
    {
        if ($userId === null) {
            return null;
        }

        $exists = User::query()
            ->whereKey($userId)
            ->where('role', $role->value)
            ->where('status', UserStatus::Active->value)
            ->exists();

        if (! $exists) {
            throw DomainException::make(__('messages.consultations.recipient_invalid'));
        }

        return $userId;
    }

    /**
     * Guard that the authenticated user participates in the conversation (403).
     */
    private function authorizeParticipant(Request $request, Conversation $conversation): void
    {
        abort_unless($conversation->hasParticipant($request->user()->id), 403);
    }
}
