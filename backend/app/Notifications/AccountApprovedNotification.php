<?php

namespace App\Notifications;

use App\Models\User;

/**
 * Fired when an administrator approves a pending merchant/driver account
 * (FR-16.1). The account can now log in and use its role features.
 */
class AccountApprovedNotification extends RabeshNotification
{
    public function __construct(
        public readonly User $account,
    ) {
    }

    public function type(): string
    {
        return 'account_approved';
    }

    public function title(object $notifiable): string
    {
        return __('messages.notifications.account_approved.title');
    }

    public function body(object $notifiable): string
    {
        return __('messages.notifications.account_approved.body', [
            'role' => $this->account->role->label(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(object $notifiable): array
    {
        return [
            'user_id' => $this->account->id,
            'role' => $this->account->role->value,
            'status' => $this->account->status->value,
        ];
    }
}
