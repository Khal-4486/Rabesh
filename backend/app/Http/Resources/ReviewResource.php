<?php

namespace App\Http\Resources;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'rating' => (int) $this->rating,
            'comment' => $this->comment,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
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
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
