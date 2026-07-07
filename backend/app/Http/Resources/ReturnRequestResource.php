<?php

namespace App\Http\Resources;

use App\Models\ReturnRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin ReturnRequest
 */
class ReturnRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'reason' => $this->reason,
            'description' => $this->description,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'resolution_note' => $this->resolution_note,
            'customer' => $this->when(
                $this->relationLoaded('customer') && $this->customer !== null,
                fn () => ['id' => $this->customer->id, 'name' => $this->customer->name],
            ),
            'resolver' => $this->when(
                $this->relationLoaded('resolver') && $this->resolver !== null,
                fn () => ['id' => $this->resolver->id, 'name' => $this->resolver->name],
            ),
            'order' => $this->whenLoaded('order', fn () => $this->order ? new OrderResource($this->order) : null),
            'images' => $this->when(
                $this->relationLoaded('images'),
                fn () => $this->images
                    ->map(fn ($image) => [
                        'id' => $image->id,
                        'url' => $image->path ? Storage::url($image->path) : null,
                    ])
                    ->all(),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
