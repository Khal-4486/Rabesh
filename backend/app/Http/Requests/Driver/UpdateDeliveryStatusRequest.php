<?php

namespace App\Http\Requests\Driver;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for a driver advancing a delivery (UC-15, FR-15.4): picked_up,
 * out_for_delivery, or delivered — with an optional cod_collected flag captured
 * on delivery. authorize() enforces that the current driver owns the order.
 *
 * Note: "picked_up" is the driver-facing verb for the out_for_delivery hand-off
 * (the order status machine has no separate picked_up state); it is mapped to
 * the correct OrderStatus in the controller.
 */
class UpdateDeliveryStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Order|null $order */
        $order = $this->route('order');

        return $user !== null
            && $user->isDriver()
            && $user->isActive()
            && $order instanceof Order
            && $order->driver_id === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                'picked_up',
                OrderStatus::OutForDelivery->value,
                OrderStatus::Delivered->value,
            ])],
            'cod_collected' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Please provide the new delivery status.',
            'status.in' => 'The status must be picked_up, out_for_delivery, or delivered.',
            'cod_collected.boolean' => 'The COD collected flag must be true or false.',
        ];
    }
}
