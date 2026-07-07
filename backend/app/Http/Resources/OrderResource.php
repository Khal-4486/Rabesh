<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Order shaped per docs/API_CONTRACT.md — items, status, buyer-protection
 * window, and the latest driver location while out for delivery (FR-9.3).
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_method' => $this->payment_method,
            'subtotal' => (string) $this->subtotal,
            'delivery_fee' => (string) $this->delivery_fee,
            'total' => (string) $this->total,
            'delivery_address' => $this->delivery_address,
            'delivery_city' => $this->delivery_city,
            'delivery_latitude' => $this->delivery_latitude !== null ? (float) $this->delivery_latitude : null,
            'delivery_longitude' => $this->delivery_longitude !== null ? (float) $this->delivery_longitude : null,
            'buyer_protection_until' => $this->buyer_protection_until?->toIso8601String(),
            'within_buyer_protection' => $this->withinBuyerProtection(),
            'cod_collected' => (bool) $this->cod_collected,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'customer' => $this->when(
                $this->relationLoaded('customer') && $this->customer !== null,
                fn () => [
                    'id' => $this->customer->id,
                    'name' => $this->customer->name,
                    'phone' => $this->customer->phone,
                ],
            ),
            'merchant' => $this->when(
                $this->relationLoaded('merchant') && $this->merchant !== null,
                fn () => [
                    'id' => $this->merchant->id,
                    'name' => $this->merchant->merchantProfile?->shop_name ?? $this->merchant->name,
                    'rating' => (float) ($this->merchant->merchantProfile?->avg_rating ?? 0),
                ],
            ),
            'driver' => $this->when(
                $this->relationLoaded('driver') && $this->driver !== null,
                fn () => [
                    'id' => $this->driver->id,
                    'name' => $this->driver->name,
                    'phone' => $this->driver->phone,
                ],
            ),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'items_count' => $this->when(isset($this->items_count), fn () => (int) $this->items_count),
            'status_history' => OrderStatusHistoryResource::collection($this->whenLoaded('statusHistory')),
            'driver_location' => $this->when(
                $this->status === OrderStatus::OutForDelivery
                    && $this->relationLoaded('latestDriverLocation')
                    && $this->latestDriverLocation !== null,
                fn () => new DriverLocationResource($this->latestDriverLocation),
            ),
            'has_review' => $this->when(
                $this->relationLoaded('review'),
                fn () => $this->review !== null,
            ),
            'has_return' => $this->when(
                $this->relationLoaded('returnRequest'),
                fn () => $this->returnRequest !== null,
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
