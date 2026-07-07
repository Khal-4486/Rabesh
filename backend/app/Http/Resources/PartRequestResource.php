<?php

namespace App\Http\Resources;

use App\Models\PartRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin PartRequest
 */
class PartRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'part_name' => $this->part_name,
            'description' => $this->description,
            'vin' => $this->vin,
            'photo_url' => $this->photo_path ? Storage::url($this->photo_path) : null,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'is_expired' => $this->isExpired(),
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => $this->category ? new CategoryResource($this->category) : null),
            'vehicle_id' => $this->vehicle_id,
            'vehicle' => $this->whenLoaded('vehicle', fn () => $this->vehicle ? new VehicleResource($this->vehicle) : null),
            'customer' => $this->when(
                $this->relationLoaded('customer') && $this->customer !== null,
                fn () => [
                    'id' => $this->customer->id,
                    'name' => $this->customer->name,
                ],
            ),
            'bids' => BidResource::collection($this->whenLoaded('bids')),
            'bids_count' => $this->when(isset($this->bids_count), fn () => (int) $this->bids_count),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
