<?php

namespace App\Http\Resources;

use App\Models\OrderStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderStatusHistory
 */
class OrderStatusHistoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'note' => $this->note,
            'changed_by' => $this->when(
                $this->relationLoaded('changedBy') && $this->changedBy !== null,
                fn () => [
                    'id' => $this->changedBy->id,
                    'name' => $this->changedBy->name,
                ],
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
