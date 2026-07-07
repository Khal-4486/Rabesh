<?php

namespace App\Http\Requests\Merchant;

use App\Enums\PartCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for creating a merchant listing (UC-12, FR-12.*). At least one
 * photo is required (FR-12.3) and every uploaded file must be an image. Only an
 * authenticated, active merchant may reach this request (route middleware);
 * ownership is implicit — the new part is attached to the current merchant.
 */
class StorePartRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isMerchant() && $user->isActive();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:5000'],
            'condition' => ['required', Rule::in(PartCondition::values())],
            'oem_number' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'currency' => ['sometimes', 'nullable', 'string', 'size:3'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'city' => ['required', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],

            'vehicle_ids' => ['sometimes', 'array'],
            'vehicle_ids.*' => ['integer', 'distinct', 'exists:vehicles,id'],

            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Please enter a listing title.',
            'category_id.required' => 'Please choose a category.',
            'category_id.exists' => 'The selected category does not exist.',
            'description.required' => 'Please describe the part.',
            'condition.required' => 'Please select the part condition.',
            'condition.in' => 'The selected condition is not valid.',
            'price.required' => 'Please enter a price.',
            'price.numeric' => 'The price must be a number.',
            'price.min' => 'The price cannot be negative.',
            'stock.required' => 'Please enter the available stock.',
            'stock.integer' => 'The stock must be a whole number.',
            'city.required' => 'Please enter the city.',
            'vehicle_ids.*.exists' => 'One or more selected vehicles do not exist.',
            'images.required' => 'At least one photo is required.',
            'images.min' => 'At least one photo is required.',
            'images.max' => 'You can upload at most 10 photos.',
            'images.*.image' => 'Each uploaded file must be an image.',
            'images.*.mimes' => 'Photos must be JPG, PNG, or WebP files.',
            'images.*.max' => 'Each photo must be 5 MB or smaller.',
        ];
    }
}
