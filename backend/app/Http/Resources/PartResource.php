<?php

namespace App\Http\Resources;

use App\Models\Part;
use App\Models\PartImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Full part listing shaped per docs/API_CONTRACT.md — includes images,
 * compatible vehicles, and the owning merchant's shop name + rating.
 *
 * @mixin Part
 */
class PartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'condition' => $this->condition->value,
            'condition_label' => $this->condition->label(),
            'oem_number' => $this->oem_number,
            'brand' => $this->brand,
            'price' => (string) $this->price,
            'currency' => $this->currency,
            'stock' => (int) $this->stock,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'city' => $this->city,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'views_count' => (int) $this->views_count,
            'rejected_reason' => $this->rejected_reason,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => new CategoryResource($this->category)),
            'primary_image_url' => $this->primaryImageUrl(),
            'images' => PartImageResource::collection($this->whenLoaded('images')),
            'compatible_vehicles' => VehicleResource::collection($this->whenLoaded('compatibleVehicles')),
            'merchant' => $this->when(
                $this->relationLoaded('merchant') && $this->merchant !== null,
                fn () => [
                    'id' => $this->merchant->id,
                    'name' => $this->merchantName(),
                    'rating' => $this->merchantRating(),
                    'ratings_count' => $this->merchantRatingsCount(),
                ],
            ),
            'is_favorite' => $this->when(isset($this->is_favorite), fn () => (bool) $this->is_favorite),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Resolve the primary image URL via Storage::url, falling back to the
     * first available image, then null.
     */
    protected function primaryImageUrl(): ?string
    {
        if (! $this->relationLoaded('images')) {
            return null;
        }

        /** @var PartImage|null $primary */
        $primary = $this->images->firstWhere('is_primary', true) ?? $this->images->first();

        return $primary && $primary->path ? Storage::url($primary->path) : null;
    }

    protected function merchantName(): ?string
    {
        $profile = $this->merchant->relationLoaded('merchantProfile')
            ? $this->merchant->merchantProfile
            : null;

        return $profile?->shop_name ?? $this->merchant->name;
    }

    protected function merchantRating(): float
    {
        $profile = $this->merchant->relationLoaded('merchantProfile')
            ? $this->merchant->merchantProfile
            : null;

        return $profile ? (float) $profile->avg_rating : 0.0;
    }

    protected function merchantRatingsCount(): int
    {
        $profile = $this->merchant->relationLoaded('merchantProfile')
            ? $this->merchant->merchantProfile
            : null;

        return $profile ? (int) $profile->ratings_count : 0;
    }
}
