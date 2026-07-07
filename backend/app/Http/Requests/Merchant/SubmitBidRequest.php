<?php

namespace App\Http\Requests\Merchant;

use App\Enums\PartCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for a merchant bid on an open part request (UC-13, FR-13.2).
 * Only an active merchant reaches this request (route middleware); the open /
 * expired guard is enforced by BidService::submit(). An optional reference
 * photo may accompany the bid.
 */
class SubmitBidRequest extends FormRequest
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
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'condition' => ['required', Rule::in(PartCondition::values())],
            'availability' => ['required', 'string', 'max:255'],
            'photo' => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'price.required' => 'Please enter your bid price.',
            'price.numeric' => 'The price must be a number.',
            'price.min' => 'The price cannot be negative.',
            'condition.required' => 'Please select the part condition.',
            'condition.in' => 'The selected condition is not valid.',
            'availability.required' => 'Please describe availability (e.g. in stock, 2 days).',
            'photo.image' => 'The photo must be an image file.',
            'photo.mimes' => 'The photo must be a JPG, PNG, or WebP file.',
            'photo.max' => 'The photo must be 5 MB or smaller.',
        ];
    }
}
