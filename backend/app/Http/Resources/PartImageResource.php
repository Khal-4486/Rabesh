<?php

namespace App\Http\Resources;

use App\Models\PartImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin PartImage
 */
class PartImageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->path ? Storage::url($this->path) : null,
            'is_primary' => (bool) $this->is_primary,
        ];
    }
}
