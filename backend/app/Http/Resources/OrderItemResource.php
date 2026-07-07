<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'part_id' => $this->part_id,
            'title' => $this->title_snapshot,
            'price' => (string) $this->price_snapshot,
            'quantity' => (int) $this->quantity,
            'line_total' => number_format($this->lineTotal(), 2, '.', ''),
            'part' => $this->whenLoaded('part', fn () => $this->part ? new PartResource($this->part) : null),
        ];
    }
}
