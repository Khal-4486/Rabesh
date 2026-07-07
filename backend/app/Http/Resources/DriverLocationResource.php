<?php

namespace App\Http\Resources;

use App\Models\DriverLocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DriverLocation
 */
class DriverLocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'driver_id' => $this->driver_id,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'recorded_at' => $this->recorded_at?->toIso8601String(),
        ];
    }
}
