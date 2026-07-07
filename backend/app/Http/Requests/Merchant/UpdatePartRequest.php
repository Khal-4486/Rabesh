<?php

namespace App\Http\Requests\Merchant;

use App\Enums\PartCondition;
use App\Models\Part;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for editing an existing listing (UC-12, FR-12.*). All fields are
 * optional (partial update) but validated when present. authorize() enforces
 * that the current merchant owns the route-bound part.
 */
class UpdatePartRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Part|null $part */
        $part = $this->route('part');

        return $user !== null
            && $user->isMerchant()
            && $user->isActive()
            && $part instanceof Part
            && $part->merchant_id === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'condition' => ['sometimes', 'required', Rule::in(PartCondition::values())],
            'oem_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:100'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'currency' => ['sometimes', 'nullable', 'string', 'size:3'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000000'],
            'city' => ['sometimes', 'required', 'string', 'max:120'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],

            'vehicle_ids' => ['sometimes', 'array'],
            'vehicle_ids.*' => ['integer', 'distinct', 'exists:vehicles,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Please enter a listing title.',
            'category_id.exists' => 'The selected category does not exist.',
            'condition.in' => 'The selected condition is not valid.',
            'price.numeric' => 'The price must be a number.',
            'price.min' => 'The price cannot be negative.',
            'stock.integer' => 'The stock must be a whole number.',
            'vehicle_ids.*.exists' => 'One or more selected vehicles do not exist.',
        ];
    }
}
