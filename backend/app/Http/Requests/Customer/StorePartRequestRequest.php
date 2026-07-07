<?php

namespace App\Http\Requests\Customer;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Post a reverse-auction part request (UC-07, FR-7.1). A customer describes the
 * part they need; matching merchants are notified and may bid. The expiry is
 * derived from the part_request_expiry_hours setting in the controller.
 */
class StorePartRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole(Role::Customer);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'part_name' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'vehicle_id' => ['sometimes', 'nullable', 'integer', 'exists:vehicles,id'],
            'vin' => ['sometimes', 'nullable', 'string', 'size:17'],
            'photo' => ['sometimes', 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'part_name.required' => __('messages.part_requests.name_required'),
            'category_id.exists' => __('messages.part_requests.category_missing'),
            'vehicle_id.exists' => __('messages.part_requests.vehicle_missing'),
            'vin.size' => __('messages.part_requests.vin_length'),
            'photo.image' => __('messages.part_requests.photo_invalid'),
            'photo.max' => __('messages.part_requests.photo_too_large'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('vin')) {
            $this->merge(['vin' => strtoupper(trim((string) $this->input('vin')))]);
        }
    }
}
