<?php

namespace App\Http\Resources;

use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Vehicle
 */
class VehicleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'make_id' => $this->make_id,
            'make' => $this->whenLoaded('make', fn () => $this->make?->name),
            'model_id' => $this->model_id,
            'model' => $this->whenLoaded('model', fn () => $this->model?->name),
            'year' => $this->year,
            'engine' => $this->engine,
            'body_type' => $this->body_type,
            'label' => $this->label(),
        ];
    }
}
