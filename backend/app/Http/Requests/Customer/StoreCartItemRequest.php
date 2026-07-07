<?php

namespace App\Http\Requests\Customer;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Add a part to the authenticated customer's cart (UC-06, FR-6.1). Purchasable
 * / stock guarding is enforced in the controller against the resolved Part.
 */
class StoreCartItemRequest extends FormRequest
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
            'part_id' => ['required', 'integer', 'exists:parts,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'part_id.required' => __('messages.cart.part_required'),
            'part_id.exists' => __('messages.cart.part_missing'),
            'quantity.required' => __('messages.cart.quantity_required'),
            'quantity.min' => __('messages.cart.quantity_min'),
        ];
    }
}
