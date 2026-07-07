<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'status' => $this->status->value,
            'locale' => $this->locale,
            'avatar_url' => $this->avatar_path ? Storage::url($this->avatar_path) : null,
            'has_fcm_token' => $this->fcm_token !== null,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'merchant_profile' => $this->when(
                $this->relationLoaded('merchantProfile') && $this->merchantProfile !== null,
                fn () => new MerchantProfileResource($this->merchantProfile),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
