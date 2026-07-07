<?php

namespace App\Http\Resources;

use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Conversation
 */
class ConversationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'is_flagged' => (bool) $this->is_flagged,
            'flagged_reason' => $this->flagged_reason,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'part_id' => $this->part_id,
            'customer' => $this->when(
                $this->relationLoaded('customer') && $this->customer !== null,
                fn () => ['id' => $this->customer->id, 'name' => $this->customer->name],
            ),
            'merchant' => $this->when(
                $this->relationLoaded('merchant') && $this->merchant !== null,
                fn () => [
                    'id' => $this->merchant->id,
                    'name' => $this->merchant->merchantProfile?->shop_name ?? $this->merchant->name,
                ],
            ),
            'specialist' => $this->when(
                $this->relationLoaded('specialist') && $this->specialist !== null,
                fn () => ['id' => $this->specialist->id, 'name' => $this->specialist->name],
            ),
            'part' => $this->whenLoaded('part', fn () => $this->part ? new PartResource($this->part) : null),
            'latest_message' => $this->when(
                $this->relationLoaded('latestMessage') && $this->latestMessage !== null,
                fn () => new MessageResource($this->latestMessage),
            ),
            'unread_count' => $this->when(isset($this->unread_count), fn () => (int) $this->unread_count),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
