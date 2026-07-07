<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\RabeshNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Central push/in-app notification helper (ARCHITECTURE.md "Real-time & push").
 *
 * Two entry points:
 *   - send(User, RabeshNotification): route a fully-typed notification through
 *     Laravel's notification system (database + FcmChannel). Preferred.
 *   - notifyUser(User, string $type, array $data): a lightweight helper that
 *     persists a raw database notification and, if FCM is configured and the
 *     user has a token, POSTs the push directly. No-ops gracefully otherwise.
 */
class NotificationService
{
    /**
     * Dispatch a typed Rabesh notification (database + FCM channels).
     */
    public function send(User $user, RabeshNotification $notification): void
    {
        $user->notify($notification);
    }

    /**
     * Persist a raw in-app notification and mirror it to FCM when possible.
     *
     * @param  array<string, mixed>  $data  Expects optional `title`, `body`, and
     *                                       arbitrary structured payload keys.
     */
    public function notifyUser(User $user, string $type, array $data): void
    {
        $title = (string) ($data['title'] ?? config('app.name', 'Rabesh'));
        $body = (string) ($data['body'] ?? '');
        $payload = $data['data'] ?? array_diff_key($data, array_flip(['title', 'body']));

        // Persist to the notifications table so it appears in the in-app feed.
        $user->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => $type,
            'data' => [
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => $payload,
            ],
            'read_at' => null,
        ]);

        // Broadcast-ready hook: a WebSocket driver can subscribe here without
        // changing callers (kept side-effect free until a broadcaster exists).
        $this->broadcast($user, $type, $title, $body, $payload);

        $this->pushToFcm($user, $type, $title, $body, $payload);
    }

    /**
     * Directly POST a push to FCM. Safe no-op when unconfigured or tokenless.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function pushToFcm(User $user, string $type, string $title, string $body, array $payload): void
    {
        $serverKey = config('services.fcm.server_key');
        if (empty($serverKey) || empty($user->fcm_token)) {
            return;
        }

        try {
            $response = Http::withToken($serverKey)
                ->acceptJson()
                ->post(config('services.fcm.endpoint', 'https://fcm.googleapis.com/fcm/send'), [
                    'to' => $user->fcm_token,
                    'priority' => 'high',
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                        'sound' => 'default',
                    ],
                    'data' => $this->stringifyData(array_merge(['type' => $type], $payload)),
                ]);

            if ($response->failed()) {
                Log::warning('FCM push failed (NotificationService)', [
                    'user_id' => $user->id,
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('FCM push exception (NotificationService): '.$e->getMessage(), [
                'user_id' => $user->id,
            ]);
        }
    }

    /**
     * Broadcast hook — intentionally a no-op until a WebSocket driver is wired.
     * Kept so callers need not change when real-time broadcasting is enabled.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function broadcast(User $user, string $type, string $title, string $body, array $payload): void
    {
        // Placeholder for a future ShouldBroadcast event (ARCHITECTURE.md).
        // Deliberately empty: broadcasting-ready without introducing a hard
        // dependency on a running WebSocket server for the prototype.
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    protected function stringifyData(array $data): array
    {
        $flat = [];
        foreach ($data as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $flat[$key] = (string) $value;
            } else {
                $flat[$key] = json_encode($value, JSON_UNESCAPED_UNICODE) ?: '';
            }
        }

        return $flat;
    }
}
