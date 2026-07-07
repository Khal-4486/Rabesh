<?php

namespace App\Http\Requests\Merchant;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Ownership/RBAC guard for body-less merchant order transitions — accept and
 * ready (UC-14, FR-14.2/14.3). authorize() enforces that the current merchant
 * owns the route-bound order; the state-machine legality check lives in
 * OrderService::transition().
 */
class OrderTransitionRequest extends FormRequest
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
        return [];
    }
}
