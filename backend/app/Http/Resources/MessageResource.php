<?php

namespace App\Http\Resources;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Message
 */
class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'sender_id' => $this->sender_id,
            'body' => $this->body,
            'image_url' => $this->image_path ? Storage::url($this->image_path) : null,
            'read_at' => $this->read_at?->toIso8601String(),
            'is_mine' => $request->user() !== null && $this->sender_id === $request->user()->id,
            'sender' => $this->when(
                $this->relationLoaded('sender') && $this->sender !== null,
                fn () => [
                    'id' => $this->sender->id,
                    'name' => $this->sender->name,
                ],
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
