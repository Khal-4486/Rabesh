<?php

namespace App\Http\Requests\Merchant;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for a merchant rejecting an incoming order (UC-14, FR-14.2).
 * authorize() enforces that the current merchant owns the route-bound order.
 * The rejection reason is optional and recorded on the status-history note.
 */
class RejectOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Order|null $order */
        $order = $this->route('order');

        return $user !== null
            && $user->isMerchant()
            && $user->isActive()
            && $order instanceof Order
            && $order->merchant_id === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.max' => 'The reason may not be longer than 500 characters.',
        ];
    }
}
