<?php

namespace App\Http\Resources;

use App\Models\Bid;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Bid
 */
class BidResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'part_request_id' => $this->part_request_id,
            'price' => (string) $this->price,
            'condition' => $this->condition->value,
            'condition_label' => $this->condition->label(),
            'availability' => $this->availability,
            'photo_url' => $this->photo_path ? Storage::url($this->photo_path) : null,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'merchant' => $this->when(
                $this->relationLoaded('merchant') && $this->merchant !== null,
                fn () => [
                    'id' => $this->merchant->id,
                    'name' => $this->merchant->merchantProfile?->shop_name ?? $this->merchant->name,
                    'rating' => (float) ($this->merchant->merchantProfile?->avg_rating ?? 0),
                ],
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
