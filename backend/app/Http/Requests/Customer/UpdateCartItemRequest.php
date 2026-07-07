<?php

namespace App\Http\Requests\Customer;

use App\Enums\Role;
use App\Models\CartItem;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Update the quantity of an existing cart line. Ownership is enforced here so
 * a customer can only mutate their own cart (UC-06, FR-6.1).
 */
class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! $user->hasRole(Role::Customer)) {
            return false;
        }

        /** @var CartItem|null $item */
        $item = $this->route('item');

        return $item instanceof CartItem && $item->customer_id === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.required' => __('messages.cart.quantity_required'),
            'quantity.min' => __('messages.cart.quantity_min'),
        ];
    }
}
