<?php

namespace App\Http\Requests\Merchant;

use App\Enums\PartStatus;
use App\Models\Part;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for the stock/availability toggle (FR-12.5). A merchant marks a
 * listing sold or out_of_stock (optionally providing a new stock count).
 * authorize() enforces ownership of the route-bound part.
 */
class SetStockRequest extends FormRequest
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
            'status' => ['required', Rule::in([
                PartStatus::Active->value,
                PartStatus::Sold->value,
                PartStatus::OutOfStock->value,
            ])],
            'stock' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Please choose a status.',
            'status.in' => 'The status must be active, sold, or out of stock.',
            'stock.integer' => 'The stock must be a whole number.',
            'stock.min' => 'The stock cannot be negative.',
        ];
    }
}
