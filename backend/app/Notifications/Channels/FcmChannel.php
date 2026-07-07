<?php

namespace App\Notifications\Channels;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Custom notification channel that mirrors an in-app notification to Firebase
 * Cloud Messaging (SRS §2.9.1.4 / ARCHITECTURE.md "Real-time & push").
 *
 * A notification opts in by implementing `toFcm($notifiable): array` returning
 * `['title' => ..., 'body' => ..., 'data' => [...]]`. The channel no-ops
 * gracefully when FCM is unconfigured or the user has no device token, so it is
 * always safe to attach `FcmChannel::class` to the notification's `via()`.
 */
class FcmChannel
{
    /**
     * @param  object  $notifiable
     */
    public function send($notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toFcm')) {
            return;
        }

        $serverKey = config('services.fcm.server_key');
        if (empty($serverKey)) {
            return; // Push not configured — in-app notification still persisted.
        }

        $token = $this->resolveToken($notifiable);
        if (empty($token)) {
            return; // User has not registered a device.
        }

        /** @var array{title?: string, body?: string, data?: array<string, mixed>} $message */
        $message = $notification->toFcm($notifiable);
        $title = (string) ($message['title'] ?? config('app.name', 'Rabesh'));
        $body = (string) ($message['body'] ?? '');
        $data = $this->stringifyData($message['data'] ?? []);

        try {
            $response = Http::withToken($serverKey)
                ->acceptJson()
                ->post(config('services.fcm.endpoint', 'https://fcm.googleapis.com/fcm/send'), [
                    'to' => $token,
                    'priority' => 'high',
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                        'sound' => 'default',
                    ],
                    'data' => $data,
                ]);

            if ($response->failed()) {
                Log::warning('FCM push failed', [
                    'notifiable_id' => $this->notifiableId($notifiable),
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            // Never let a push failure break the request that triggered it.
            Log::warning('FCM push exception: '.$e->getMessage(), [
                'notifiable_id' => $this->notifiableId($notifiable),
            ]);
        }
    }

    /**
     * @param  object  $notifiable
     */
    protected function resolveToken($notifiable): ?string
    {
        if (method_exists($notifiable, 'routeNotificationFor')) {
            $routed = $notifiable->routeNotificationFor('fcm');
            if (! empty($routed)) {
                return is_array($routed) ? ($routed[0] ?? null) : $routed;
            }
        }

        return $notifiable->fcm_token ?? null;
    }

    /**
     * FCM data payloads must be flat string→string maps.
     *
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

    /**
     * @param  object  $notifiable
     */
    protected function notifiableId($notifiable): mixed
    {
        return $notifiable instanceof User ? $notifiable->id : null;
    }
}
