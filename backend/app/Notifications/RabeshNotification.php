<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Base class for every Rabesh notification. Delivers to the `database` channel
 * (in-app feed) and mirrors to FCM via the custom {@see FcmChannel}. Subclasses
 * implement:
 *   - toArray($notifiable): the persisted in-app payload
 *   - toFcm($notifiable):   ['title' => .., 'body' => .., 'data' => [..]]
 *
 * The stored payload always carries `type`, `title`, and `body` so the mobile
 * client can render a consistent feed regardless of the concrete notification.
 */
abstract class RabeshNotification extends Notification
{
    use Queueable;

    /**
     * Machine-readable notification type used by the client to route/deep-link.
     */
    abstract public function type(): string;

    /**
     * Short push/notification title.
     */
    abstract public function title(object $notifiable): string;

    /**
     * Notification body text.
     */
    abstract public function body(object $notifiable): string;

    /**
     * Extra structured data (ids the client needs to deep-link).
     *
     * @return array<string, mixed>
     */
    abstract public function payload(object $notifiable): array;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    /**
     * In-app (database) representation.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type(),
            'title' => $this->title($notifiable),
            'body' => $this->body($notifiable),
            'data' => $this->payload($notifiable),
        ];
    }

    /**
     * FCM push representation.
     *
     * @return array{title: string, body: string, data: array<string, mixed>}
     */
    public function toFcm(object $notifiable): array
    {
        return [
            'title' => $this->title($notifiable),
            'body' => $this->body($notifiable),
            'data' => array_merge(['type' => $this->type()], $this->payload($notifiable)),
        ];
    }
}
